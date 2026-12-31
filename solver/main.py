from __future__ import annotations

import os
import time
import unicodedata
from collections import defaultdict
from typing import Any

from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from ortools.sat.python import cp_model
from pydantic import BaseModel, Field


MAX_SOLVE_SECONDS = 120.0
CROSSABLE_BREAK_TYPES = {"break", "prayer", "rest", "istirahat", "duha", "dzuhur"}
DAY_ORDER = {
    "senin": 1,
    "selasa": 2,
    "rabu": 3,
    "kamis": 4,
    "jumat": 5,
    "sabtu": 6,
    "minggu": 7,
}


class Period(BaseModel):
    id: int
    day_of_week: str
    slot_order: int
    slot_type: str
    period_type: str
    is_active: bool


class ClassResource(BaseModel):
    id: int
    name: str


class Constraint(BaseModel):
    entity_type: str
    entity_id: int
    constraint_type: str
    period_ids: list[int] = Field(default_factory=list)


class Member(BaseModel):
    id: int
    teacher_id: int
    class_id: int
    subject_key: str


class Candidate(BaseModel):
    candidate_index: int
    day: str
    start_period_id: int
    period_ids: list[int]
    duration_jp: int
    room_group_id: int | None = None
    room_name: str | None = None
    avoid_count: int = 0
    cross_break_penalty: int = 0


class Block(BaseModel):
    block_index: int
    duration_jp: int
    candidates: list[Candidate] = Field(default_factory=list)


class Unit(BaseModel):
    unit_id: str
    members: list[Member]
    room_group_id: int | None = None
    blocks: list[Block] = Field(default_factory=list)


class SolverSnapshot(BaseModel):
    schema_version: int = 1
    max_seconds: float = Field(default=MAX_SOLVE_SECONDS, gt=0, le=3600)
    classes: list[ClassResource] = Field(default_factory=list)
    units: list[Unit] = Field(default_factory=list)
    periods: list[Period] = Field(default_factory=list)
    constraints: list[Constraint] = Field(default_factory=list)
    unplaced_cards: list[dict[str, Any]] = Field(default_factory=list)


class PrivateNetworkAccessMiddleware:
    def __init__(self, app: Any) -> None:
        self.app = app

    async def __call__(self, scope: dict[str, Any], receive: Any, send: Any) -> None:
        if scope["type"] != "http":
            await self.app(scope, receive, send)
            return

        async def send_with_private_network_header(message: dict[str, Any]) -> None:
            if message["type"] == "http.response.start":
                headers = list(message.get("headers", []))
                if not any(
                    name.lower() == b"access-control-allow-private-network"
                    for name, _ in headers
                ):
                    headers.append((b"access-control-allow-private-network", b"true"))
                message = {**message, "headers": headers}
            await send(message)

        await self.app(scope, receive, send_with_private_network_header)


app = FastAPI(title="Yapesdai Local Timetable Solver")
app.add_middleware(
    CORSMiddleware,
    allow_origins=["https://yapesdai.online"],
    allow_origin_regex=r"^https?://(localhost|127\.0\.0\.1)(:\d+)?$",
    allow_methods=["POST", "OPTIONS"],
    allow_headers=["content-type", "access-control-request-private-network"],
    allow_private_network=True,
    max_age=600,
)
app.add_middleware(PrivateNetworkAccessMiddleware)


def _room_key(room_name: str | None) -> str | None:
    if room_name is None:
        return None
    normalized = unicodedata.normalize("NFKC", room_name).strip().casefold()
    return normalized or None


def _is_active_lesson(period: Period) -> bool:
    return (
        period.is_active
        and period.slot_type == "lesson"
        and period.period_type == "lesson"
    )


def _is_crossable_break(period: Period) -> bool:
    return (
        period.slot_type == "break"
        and period.period_type.lower() in CROSSABLE_BREAK_TYPES
    )


def _candidate_span_is_valid(
    candidate: Candidate,
    block: Block,
    periods_by_id: dict[int, Period],
    periods_by_day: dict[str, list[Period]],
) -> bool:
    if (
        candidate.duration_jp != block.duration_jp
        or candidate.duration_jp < 1
        or not candidate.period_ids
        or len(candidate.period_ids) != candidate.duration_jp
        or len(set(candidate.period_ids)) != len(candidate.period_ids)
        or candidate.period_ids[0] != candidate.start_period_id
    ):
        return False

    start = periods_by_id.get(candidate.start_period_id)
    if start is None or start.day_of_week != candidate.day or not _is_active_lesson(start):
        return False

    day_periods = periods_by_day.get(candidate.day, [])
    start_index = next(
        (index for index, period in enumerate(day_periods) if period.id == start.id),
        None,
    )
    if start_index is None:
        return False

    lesson_period_ids: list[int] = []
    previous_order: int | None = None
    for period in day_periods[start_index:]:
        if previous_order is not None and period.slot_order != previous_order + 1:
            return False

        if _is_active_lesson(period):
            lesson_period_ids.append(period.id)
        elif not _is_crossable_break(period):
            return False

        previous_order = period.slot_order
        if len(lesson_period_ids) == block.duration_jp:
            break

    return lesson_period_ids == candidate.period_ids


def _candidate_respects_constraints(
    unit: Unit,
    candidate: Candidate,
    constraints: dict[tuple[str, int], dict[str, set[int]]],
) -> bool:
    entities: set[tuple[str, int]] = {
        ("teacher", member.teacher_id) for member in unit.members
    }
    entities.update(("class", member.class_id) for member in unit.members)
    if unit.room_group_id is not None:
        entities.add(("room", unit.room_group_id))

    for entity in entities:
        entity_constraints = constraints.get(entity, {})
        available = entity_constraints.get("available", set())
        forbidden = entity_constraints.get("forbidden", set())
        for period_id in candidate.period_ids:
            if period_id in forbidden or (available and period_id not in available):
                return False
    return True


def _candidate_is_valid(
    unit: Unit,
    block: Block,
    candidate: Candidate,
    periods_by_id: dict[int, Period],
    periods_by_day: dict[str, list[Period]],
    constraints: dict[tuple[str, int], dict[str, set[int]]],
) -> bool:
    if candidate.room_group_id != unit.room_group_id:
        return False
    if unit.room_group_id is not None and _room_key(candidate.room_name) is None:
        return False
    return (
        _candidate_span_is_valid(candidate, block, periods_by_id, periods_by_day)
        and _candidate_respects_constraints(unit, candidate, constraints)
    )


def _build_cp_sat_model(
    snapshot: SolverSnapshot,
    valid_candidates: dict[tuple[str, int], list[Candidate]],
    include_soft_constraints: bool,
) -> tuple[cp_model.CpModel, dict[tuple[str, int, int], Any]]:
    model = cp_model.CpModel()
    variables: dict[tuple[str, int, int], Any] = {}
    teacher_slots: dict[tuple[int, int], list[Any]] = defaultdict(list)
    class_slots: dict[tuple[int, int], list[Any]] = defaultdict(list)
    room_slots: dict[tuple[str, int], list[Any]] = defaultdict(list)
    unit_day_variables: dict[tuple[str, str], list[Any]] = defaultdict(list)
    daily_loads: dict[tuple[str, str, str], list[tuple[Any, int]]] = defaultdict(list)
    weekly_loads: dict[tuple[str, str], int] = defaultdict(int)
    objective_terms: list[Any] = []
    variable_number = 0

    for unit in snapshot.units:
        for block in unit.blocks:
            block_key = (unit.unit_id, block.block_index)
            current_block_vars: list[Any] = []
            for candidate in valid_candidates[block_key]:
                variable_key = (unit.unit_id, block.block_index, candidate.candidate_index)
                variable = model.new_bool_var(f"placement_{variable_number}")
                variable_number += 1
                variables[variable_key] = variable
                current_block_vars.append(variable)

                resources: set[tuple[str, int]] = set()
                for member in unit.members:
                    resources.add(("teacher", member.teacher_id))
                    resources.add(("class", member.class_id))

                room = _room_key(candidate.room_name)
                if room is not None:
                    for period_id in candidate.period_ids:
                        room_slots[(room, period_id)].append(variable)

                for resource_type, resource_id in resources:
                    target = teacher_slots if resource_type == "teacher" else class_slots
                    for period_id in candidate.period_ids:
                        target[(resource_id, period_id)].append(variable)

                if include_soft_constraints:
                    unit_day_variables[(unit.unit_id, candidate.day)].append(variable)
                    subject_groups = {
                        f"{member.class_id}|{member.subject_key}" for member in unit.members
                    }
                    teacher_groups = {
                        f"{member.class_id}|{member.teacher_id}" for member in unit.members
                    }
                    for group_key in subject_groups:
                        daily_loads[("subject", group_key, candidate.day)].append(
                            (variable, block.duration_jp)
                        )
                    for group_key in teacher_groups:
                        daily_loads[("teacher", group_key, candidate.day)].append(
                            (variable, block.duration_jp)
                        )
                    objective_terms.append(5 * max(0, candidate.avoid_count) * variable)
                    objective_terms.append(2 * max(0, candidate.cross_break_penalty) * variable)

            model.add_exactly_one(current_block_vars)

            if include_soft_constraints:
                member_subject_groups = {
                    f"{member.class_id}|{member.subject_key}" for member in unit.members
                }
                member_teacher_groups = {
                    f"{member.class_id}|{member.teacher_id}" for member in unit.members
                }
                for group_key in member_subject_groups:
                    weekly_loads[("subject", group_key)] += block.duration_jp
                for group_key in member_teacher_groups:
                    weekly_loads[("teacher", group_key)] += block.duration_jp

    for variables_for_resource in (*teacher_slots.values(), *class_slots.values(), *room_slots.values()):
        if len(variables_for_resource) > 1:
            model.add_at_most_one(variables_for_resource)

    if not include_soft_constraints:
        return model, variables

    for day_variables in unit_day_variables.values():
        if len(day_variables) > 1:
            used = model.new_bool_var(f"unit_day_used_{variable_number}")
            repeated = model.new_int_var(
                0,
                len(day_variables) - 1,
                f"unit_day_repeat_{variable_number}",
            )
            model.add_max_equality(used, day_variables)
            model.add(repeated == sum(day_variables) - used)
            objective_terms.append(10_000 * repeated)
            variable_number += 1

    active_days = sorted(
        {
            period.day_of_week
            for period in snapshot.periods
            if _is_active_lesson(period)
        },
        key=lambda day: DAY_ORDER.get(day, 99),
    )
    daily_load_expressions: dict[tuple[str, str, str], Any] = {}
    for group_type, group_key in weekly_loads:
        weekly_total = weekly_loads[(group_type, group_key)]
        for day in active_days:
            contributions = daily_loads.get((group_type, group_key, day), [])
            maximum = max(weekly_total, sum(duration for _, duration in contributions))
            load = model.new_int_var(
                0,
                max(0, maximum),
                f"daily_load_{group_type}_{variable_number}",
            )
            model.add(load == sum(variable * duration for variable, duration in contributions))
            daily_load_expressions[(group_type, group_key, day)] = load
            variable_number += 1

            if maximum >= 5:
                overloaded = model.new_bool_var(f"daily_overload_{group_type}_{variable_number}")
                model.add(load >= 5).only_enforce_if(overloaded)
                model.add(load <= 4).only_enforce_if(overloaded.Not())
                weight = 5_000 if group_type == "subject" else 4_000
                objective_terms.append(weight * overloaded)

        if len(active_days) > 1 and weekly_total > 0:
            for day in active_days:
                load = daily_load_expressions[(group_type, group_key, day)]
                deviation = model.new_int_var(
                    0,
                    weekly_total * len(active_days),
                    f"day_spread_{group_type}_{variable_number}",
                )
                model.add_abs_equality(
                    deviation,
                    len(active_days) * load - weekly_total,
                )
                objective_terms.append(deviation)
                variable_number += 1

    model.minimize(sum(objective_terms))
    return model, variables


def _new_cp_sat_solver(max_seconds: float) -> cp_model.CpSolver:
    solver = cp_model.CpSolver()
    solver.parameters.max_time_in_seconds = max_seconds
    solver.parameters.num_search_workers = max(1, os.cpu_count() or 4)
    solver.parameters.log_search_progress = True
    return solver


def _status_name(status: int) -> str:
    if status == cp_model.OPTIMAL:
        return "OPTIMAL"
    if status == cp_model.FEASIBLE:
        return "FEASIBLE"
    if status == cp_model.INFEASIBLE:
        return "INFEASIBLE"
    return "UNKNOWN"


def _infeasible_result(
    reason: str,
    max_seconds: float,
    phase1: dict[str, Any],
    phase2: dict[str, Any] | None = None,
    status: str = "INFEASIBLE",
    cp_sat_variables: int = 0,
) -> dict[str, Any]:
    return {
        "status": status,
        "placements": [],
        "summary": {
            "wall_time_seconds": round(
                float(phase1.get("wall_time_seconds", 0))
                + float((phase2 or {}).get("wall_time_seconds", 0)),
                3,
            ),
            "max_seconds": max_seconds,
            "cp_sat_variables": cp_sat_variables,
            "objective_value": None,
            "best_bound": None,
            "total_blocks": 0,
            "placed_blocks": 0,
            "total_jp": 0,
            "placed_jp": 0,
            "penalties": {
                "same_lesson_card_day": 0,
                "class_subject_daily_jp": 0,
                "class_teacher_daily_jp": 0,
                "distribution_balance": 0,
                "avoid_slots": 0,
                "cross_breaks": 0,
            },
            "phases": {
                "phase1": phase1,
                "phase2": phase2 or {
                    "status": "SKIPPED",
                    "wall_time_seconds": 0,
                    "max_seconds": 0,
                    "cp_sat_variables": 0,
                },
            },
            "message": reason,
        },
    }


def _select_solution(
    snapshot: SolverSnapshot,
    valid_candidates: dict[tuple[str, int], list[Candidate]],
    variables: dict[tuple[str, int, int], Any],
    solver: cp_model.CpSolver,
) -> tuple[list[tuple[Unit, Block, Candidate]], set[tuple[str, int, int]]]:
    selected: list[tuple[Unit, Block, Candidate]] = []
    selected_keys: set[tuple[str, int, int]] = set()
    for unit in snapshot.units:
        for block in unit.blocks:
            for candidate in valid_candidates[(unit.unit_id, block.block_index)]:
                key = (unit.unit_id, block.block_index, candidate.candidate_index)
                if solver.value(variables[key]):
                    selected.append((unit, block, candidate))
                    selected_keys.add(key)
    selected.sort(key=lambda item: (item[0].unit_id, item[1].block_index))
    return selected, selected_keys


def _score_selected(
    snapshot: SolverSnapshot,
    selected: list[tuple[Unit, Block, Candidate]],
) -> tuple[dict[str, int], int]:
    selected_days: dict[tuple[str, str], int] = defaultdict(int)
    selected_daily_loads: dict[tuple[str, str, str], int] = defaultdict(int)
    weekly_loads: dict[tuple[str, str], int] = defaultdict(int)
    penalties = {
        "same_lesson_card_day": 0,
        "class_subject_daily_jp": 0,
        "class_teacher_daily_jp": 0,
        "distribution_balance": 0,
        "avoid_slots": 0,
        "cross_breaks": 0,
    }

    for unit in snapshot.units:
        for block in unit.blocks:
            for group_key in {
                f"{member.class_id}|{member.subject_key}" for member in unit.members
            }:
                weekly_loads[("subject", group_key)] += block.duration_jp
            for group_key in {
                f"{member.class_id}|{member.teacher_id}" for member in unit.members
            }:
                weekly_loads[("teacher", group_key)] += block.duration_jp

    for unit, block, candidate in selected:
        selected_days[(unit.unit_id, candidate.day)] += 1
        penalties["avoid_slots"] += max(0, candidate.avoid_count)
        penalties["cross_breaks"] += max(0, candidate.cross_break_penalty)
        for group_key in {
            f"{member.class_id}|{member.subject_key}" for member in unit.members
        }:
            selected_daily_loads[("subject", group_key, candidate.day)] += block.duration_jp
        for group_key in {
            f"{member.class_id}|{member.teacher_id}" for member in unit.members
        }:
            selected_daily_loads[("teacher", group_key, candidate.day)] += block.duration_jp

    for count in selected_days.values():
        penalties["same_lesson_card_day"] += max(0, count - 1)

    active_days = {
        period.day_of_week for period in snapshot.periods if _is_active_lesson(period)
    }
    for (group_type, group_key), weekly_total in weekly_loads.items():
        for day in active_days:
            load = selected_daily_loads[(group_type, group_key, day)]
            if load >= 5:
                penalty_key = (
                    "class_subject_daily_jp"
                    if group_type == "subject"
                    else "class_teacher_daily_jp"
                )
                penalties[penalty_key] += 1
            penalties["distribution_balance"] += abs(
                len(active_days) * load - weekly_total
            )

    objective_value = (
        10_000 * penalties["same_lesson_card_day"]
        + 5_000 * penalties["class_subject_daily_jp"]
        + 4_000 * penalties["class_teacher_daily_jp"]
        + penalties["distribution_balance"]
        + 5 * penalties["avoid_slots"]
        + 2 * penalties["cross_breaks"]
    )
    return penalties, objective_value


def _solution_result(
    snapshot: SolverSnapshot,
    selected: list[tuple[Unit, Block, Candidate]],
    max_seconds: float,
    phases: dict[str, dict[str, Any]],
    status: str,
    cp_sat_variables: int,
    best_bound: int | None = None,
    message: str | None = None,
) -> dict[str, Any]:
    penalties, objective_value = _score_selected(snapshot, selected)
    placements = [
        {
            "unit_id": unit.unit_id,
            "block_index": block.block_index,
            "candidate_index": candidate.candidate_index,
            "start_period_id": candidate.start_period_id,
            "period_ids": candidate.period_ids,
            "day": candidate.day,
            "duration_jp": block.duration_jp,
            "room_group_id": candidate.room_group_id,
            "room_name": candidate.room_name,
        }
        for unit, block, candidate in selected
    ]
    total_jp = sum(
        block.duration_jp * len(unit.members)
        for unit in snapshot.units
        for block in unit.blocks
    )
    total_cards = sum(len(unit.members) for unit in snapshot.units)
    return {
        "status": status,
        "placements": placements,
        "summary": {
            "wall_time_seconds": round(sum(
                float(phase.get("wall_time_seconds", 0)) for phase in phases.values()
            ), 3),
            "max_seconds": max_seconds,
            "cp_sat_variables": cp_sat_variables,
            "objective_value": objective_value,
            "best_bound": best_bound,
            "total_cards": total_cards,
            "placed_cards": total_cards,
            "total_blocks": sum(len(unit.blocks) for unit in snapshot.units),
            "placed_blocks": len(placements),
            "total_jp": total_jp,
            "placed_jp": total_jp,
            "penalties": penalties,
            "phases": phases,
            "message": message,
        },
    }


def solve_snapshot(snapshot: SolverSnapshot) -> dict[str, Any]:
    started_at = time.monotonic()
    max_seconds = snapshot.max_seconds
    phase1 = {
        "status": "INFEASIBLE",
        "wall_time_seconds": 0,
        "max_seconds": min(60.0, max_seconds),
        "cp_sat_variables": 0,
    }
    skipped_phase2 = {
        "status": "SKIPPED",
        "wall_time_seconds": 0,
        "max_seconds": 0,
        "cp_sat_variables": 0,
    }
    if snapshot.unplaced_cards:
        return _infeasible_result(
            "Snapshot memiliki lesson card yang tidak dapat dibentuk menjadi unit solver.",
            max_seconds,
            phase1,
        )
    if not snapshot.units:
        return _infeasible_result(
            "Tidak ada lesson card untuk dijadwalkan.",
            max_seconds,
            phase1,
        )

    periods_by_id = {period.id: period for period in snapshot.periods}
    periods_by_day: dict[str, list[Period]] = defaultdict(list)
    for period in snapshot.periods:
        periods_by_day[period.day_of_week].append(period)
    for day_periods in periods_by_day.values():
        day_periods.sort(key=lambda period: period.slot_order)

    constraints: dict[tuple[str, int], dict[str, set[int]]] = defaultdict(
        lambda: defaultdict(set)
    )
    for constraint in snapshot.constraints:
        constraints[(constraint.entity_type, constraint.entity_id)][
            constraint.constraint_type
        ].update(constraint.period_ids)

    valid_candidates: dict[tuple[str, int], list[Candidate]] = {}
    for unit in snapshot.units:
        for block in unit.blocks:
            candidates = [
                candidate
                for candidate in block.candidates
                if _candidate_is_valid(
                    unit,
                    block,
                    candidate,
                    periods_by_id,
                    periods_by_day,
                    constraints,
                )
            ]
            if not candidates:
                phase1["wall_time_seconds"] = round(time.monotonic() - started_at, 3)
                return _infeasible_result(
                    f"Unit {unit.unit_id}, blok {block.block_index + 1} tidak memiliki rentang slot valid.",
                    max_seconds,
                    phase1,
                )
            valid_candidates[(unit.unit_id, block.block_index)] = candidates

    phase1_budget = min(60.0, max_seconds)
    phase1_model, phase1_variables = _build_cp_sat_model(
        snapshot,
        valid_candidates,
        include_soft_constraints=False,
    )
    phase1_solver = _new_cp_sat_solver(phase1_budget)
    phase1_status = phase1_solver.solve(phase1_model)
    phase1_status_name = _status_name(phase1_status)
    phase1_wall_time = phase1_solver.wall_time
    phase1_variable_count = len(phase1_model.proto.variables)
    phase1 = {
        "status": phase1_status_name,
        "wall_time_seconds": round(phase1_wall_time, 3),
        "max_seconds": phase1_budget,
        "cp_sat_variables": phase1_variable_count,
    }

    if phase1_status not in (cp_model.OPTIMAL, cp_model.FEASIBLE):
        message = (
            "Phase 1 INFEASIBLE: data tidak memungkinkan jadwal tanpa bentrok hard constraint."
            if phase1_status == cp_model.INFEASIBLE
            else (
                f"Phase 1 status UNKNOWN setelah {phase1_wall_time:.1f} detik pencarian "
                f"(batas {phase1_budget:.1f} detik); belum ditemukan jadwal valid."
            )
        )
        return _infeasible_result(
            message,
            max_seconds,
            phase1,
            status=phase1_status_name,
            cp_sat_variables=phase1_variable_count,
        )

    phase1_selected, phase1_selected_keys = _select_solution(
        snapshot,
        valid_candidates,
        phase1_variables,
        phase1_solver,
    )
    _, phase1_objective = _score_selected(snapshot, phase1_selected)
    phase1_result = _solution_result(
        snapshot,
        phase1_selected,
        max_seconds,
        {"phase1": phase1},
        status="FEASIBLE",
        cp_sat_variables=phase1_variable_count,
        message="Menggunakan solusi valid Phase 1.",
    )

    remaining_seconds = max_seconds - (time.monotonic() - started_at)
    phase2_budget = min(30.0, max(0.0, remaining_seconds))
    if phase2_budget <= 0.05:
        phase1_result["summary"]["phases"]["phase2"] = skipped_phase2
        phase1_result["summary"]["message"] = (
            "Phase 2 dilewati karena tidak ada sisa waktu; solusi valid Phase 1 dikembalikan."
        )
        return phase1_result

    phase2_model, phase2_variables = _build_cp_sat_model(
        snapshot,
        valid_candidates,
        include_soft_constraints=True,
    )
    for key, variable in phase2_variables.items():
        phase2_model.add_hint(variable, int(key in phase1_selected_keys))

    remaining_seconds = max_seconds - (time.monotonic() - started_at)
    phase2_budget = min(30.0, max(0.0, remaining_seconds))
    if phase2_budget <= 0.05:
        phase1_result["summary"]["phases"]["phase2"] = {
            **skipped_phase2,
            "status": "SKIPPED_BUDGET_EXHAUSTED",
            "cp_sat_variables": len(phase2_model.proto.variables),
        }
        phase1_result["summary"]["cp_sat_variables"] += len(phase2_model.proto.variables)
        phase1_result["summary"]["message"] = (
            "Phase 2 kehabisan sisa waktu saat membangun model; solusi valid Phase 1 dikembalikan."
        )
        return phase1_result

    phase2_solver = _new_cp_sat_solver(phase2_budget)
    phase2_status = phase2_solver.solve(phase2_model)
    phase2_status_name = _status_name(phase2_status)
    phase2_variable_count = len(phase2_model.proto.variables)
    phase2 = {
        "status": phase2_status_name,
        "wall_time_seconds": round(phase2_solver.wall_time, 3),
        "max_seconds": phase2_budget,
        "cp_sat_variables": phase2_variable_count,
    }
    phases = {"phase1": phase1, "phase2": phase2}
    total_variable_count = phase1_variable_count + phase2_variable_count

    if phase2_status in (cp_model.OPTIMAL, cp_model.FEASIBLE):
        phase2_selected, _ = _select_solution(
            snapshot,
            valid_candidates,
            phase2_variables,
            phase2_solver,
        )
        _, phase2_objective = _score_selected(snapshot, phase2_selected)
        if phase2_objective < phase1_objective:
            return _solution_result(
                snapshot,
                phase2_selected,
                max_seconds,
                phases,
                status=phase2_status_name,
                cp_sat_variables=total_variable_count,
                best_bound=int(round(phase2_solver.best_objective_bound)),
                message="Phase 2 menemukan jadwal dengan penalti lebih rendah.",
            )
        fallback_message = (
            "Phase 2 tidak memperbaiki penalti; solusi valid Phase 1 dikembalikan."
        )
    else:
        fallback_message = (
            f"Phase 2 status {phase2_status_name} setelah "
            f"{phase2_solver.wall_time:.1f} detik pencarian; solusi valid Phase 1 dikembalikan."
        )

    return _solution_result(
        snapshot,
        phase1_selected,
        max_seconds,
        phases,
        status="FEASIBLE",
        cp_sat_variables=total_variable_count,
        message=fallback_message,
    )


@app.post("/solve")
def solve(snapshot: SolverSnapshot) -> dict[str, Any]:
    result = solve_snapshot(snapshot)
    class_count = len(snapshot.classes) or len({
        member.class_id
        for unit in snapshot.units
        for member in unit.members
    })
    block_count = sum(len(unit.blocks) for unit in snapshot.units)
    summary = result["summary"]
    phases = summary.get("phases", {})
    phase1 = phases.get("phase1", {})
    phase2 = phases.get("phase2", {})
    print(
        "[solver] "
        f"kelas={class_count} "
        f"unit={len(snapshot.units)} "
        f"blok={block_count} "
        f"variabel_cp_sat={summary.get('cp_sat_variables', 0)} "
        f"status={result['status']} "
        f"phase1={phase1.get('status', 'UNKNOWN')}/"
        f"{phase1.get('wall_time_seconds', 0):.3f}s "
        f"phase2={phase2.get('status', 'SKIPPED')}/"
        f"{phase2.get('wall_time_seconds', 0):.3f}s "
        f"waktu_total={summary.get('wall_time_seconds', 0):.3f} detik",
        flush=True,
    )
    return result
