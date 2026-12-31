import asyncio
import io
import os
import unittest
from contextlib import redirect_stdout
from types import SimpleNamespace
from unittest.mock import patch

import main
from main import SolverSnapshot, app, solve, solve_snapshot


def candidate(candidate_index: int, period_ids: list[int], duration: int, day: str = "senin") -> dict:
    return {
        "candidate_index": candidate_index,
        "day": day,
        "start_period_id": period_ids[0],
        "period_ids": period_ids,
        "duration_jp": duration,
        "room_group_id": None,
        "room_name": None,
    }


def period(
    period_id: int,
    slot_order: int,
    slot_type: str = "lesson",
    period_type: str = "lesson",
    is_active: bool = True,
) -> dict:
    return {
        "id": period_id,
        "day_of_week": "senin",
        "slot_order": slot_order,
        "slot_type": slot_type,
        "period_type": period_type,
        "is_active": is_active,
    }


class LocalSolverTests(unittest.TestCase):
    def test_default_search_budget_is_120_seconds(self) -> None:
        snapshot = SolverSnapshot.model_validate({})

        self.assertEqual(120, snapshot.max_seconds)

    def test_solver_keeps_daily_and_same_day_preferences_soft(self) -> None:
        snapshot = SolverSnapshot.model_validate({
            "max_seconds": 90,
            "periods": [period(period_id, period_id) for period_id in range(1, 7)],
            "classes": [{"id": 10, "name": "X TKR 1"}],
            "units": [
                {
                    "unit_id": "lesson:1",
                    "members": [{
                        "id": 1,
                        "teacher_id": 5,
                        "class_id": 10,
                        "subject_key": "mapel:2",
                    }],
                    "blocks": [
                        {
                            "block_index": 0,
                            "duration_jp": 3,
                            "candidates": [candidate(0, [1, 2, 3], 3)],
                        },
                        {
                            "block_index": 1,
                            "duration_jp": 2,
                            "candidates": [candidate(0, [5, 6], 2)],
                        },
                    ],
                },
                {
                    "unit_id": "lesson:2",
                    "members": [{
                        "id": 2,
                        "teacher_id": 6,
                        "class_id": 10,
                        "subject_key": "mapel:3",
                    }],
                    "blocks": [{
                        "block_index": 0,
                        "duration_jp": 1,
                        "candidates": [candidate(0, [4], 1)],
                    }],
                },
            ],
        })

        result = solve_snapshot(snapshot)

        self.assertIn(result["status"], {"OPTIMAL", "FEASIBLE"})
        self.assertEqual(90, result["summary"]["max_seconds"])
        self.assertEqual(60, result["summary"]["phases"]["phase1"]["max_seconds"])
        self.assertLessEqual(result["summary"]["phases"]["phase2"]["max_seconds"], 30)
        self.assertEqual(3, len(result["placements"]))
        self.assertEqual(1, result["summary"]["penalties"]["same_lesson_card_day"])
        self.assertEqual(1, result["summary"]["penalties"]["class_subject_daily_jp"])
        self.assertEqual(1, result["summary"]["penalties"]["class_teacher_daily_jp"])

    def test_unknown_result_reports_status_and_search_seconds(self) -> None:
        solver_instances = []

        class UnknownSolver:
            def __init__(self) -> None:
                self.parameters = SimpleNamespace()
                self.wall_time = 60.0
                self.model_variable_count = 0
                self.model_objective_count = 0
                solver_instances.append(self)

            def solve(self, model: object) -> int:
                if model is None:
                    raise AssertionError("The CP-SAT model must be available.")
                self.model_variable_count = len(model.proto.variables)
                self.model_objective_count = len(model.proto.objective.vars)
                return main.cp_model.UNKNOWN

        snapshot = SolverSnapshot.model_validate({
            "periods": [period(1, 1)],
            "units": [{
                "unit_id": "lesson:1",
                "members": [{
                    "id": 1,
                    "teacher_id": 5,
                    "class_id": 10,
                    "subject_key": "mapel:1",
                }],
                "blocks": [{
                    "block_index": 0,
                    "duration_jp": 1,
                    "candidates": [candidate(0, [1], 1)],
                }],
            }],
        })

        with patch("main.cp_model.CpSolver", UnknownSolver):
            result = solve_snapshot(snapshot)

        self.assertEqual("UNKNOWN", result["status"])
        self.assertIn("UNKNOWN", result["summary"]["message"])
        self.assertIn("60.0 detik pencarian", result["summary"]["message"])
        self.assertEqual(60, solver_instances[0].parameters.max_time_in_seconds)
        self.assertEqual(
            max(1, os.cpu_count() or 4),
            solver_instances[0].parameters.num_search_workers,
        )
        self.assertTrue(solver_instances[0].parameters.log_search_progress)
        self.assertEqual(1, solver_instances[0].model_variable_count)
        self.assertEqual(0, solver_instances[0].model_objective_count)

    def test_phase_two_unknown_falls_back_to_a_valid_phase_one_schedule(self) -> None:
        real_solver = main.cp_model.CpSolver
        phase_two_instances = []

        class UnknownSolver:
            def __init__(self) -> None:
                self.parameters = SimpleNamespace()
                self.wall_time = 0.25
                phase_two_instances.append(self)

            def solve(self, _model: object) -> int:
                if _model is None:
                    raise AssertionError("The CP-SAT model must be available.")
                return main.cp_model.UNKNOWN

        solver_calls = 0

        def create_solver():
            nonlocal solver_calls
            solver_calls += 1
            return real_solver() if solver_calls == 1 else UnknownSolver()

        snapshot = SolverSnapshot.model_validate({
            "max_seconds": 90,
            "periods": [period(1, 1)],
            "units": [{
                "unit_id": "lesson:1",
                "members": [{
                    "id": 1,
                    "teacher_id": 5,
                    "class_id": 10,
                    "subject_key": "mapel:1",
                }],
                "blocks": [{
                    "block_index": 0,
                    "duration_jp": 1,
                    "candidates": [candidate(0, [1], 1)],
                }],
            }],
        })

        with patch("main.cp_model.CpSolver", side_effect=create_solver):
            result = solve_snapshot(snapshot)

        self.assertEqual("FEASIBLE", result["status"])
        self.assertEqual(1, len(result["placements"]))
        self.assertEqual("OPTIMAL", result["summary"]["phases"]["phase1"]["status"])
        self.assertEqual("UNKNOWN", result["summary"]["phases"]["phase2"]["status"])
        self.assertIn("Phase 1 dikembalikan", result["summary"]["message"])
        self.assertEqual(1, len(phase_two_instances))

    def test_solve_logs_class_unit_block_variable_status_and_time(self) -> None:
        snapshot = SolverSnapshot.model_validate({
            "classes": [{"id": 10, "name": "X TKR 1"}],
            "periods": [period(1, 1)],
            "units": [{
                "unit_id": "lesson:1",
                "members": [{
                    "id": 1,
                    "teacher_id": 5,
                    "class_id": 10,
                    "subject_key": "mapel:1",
                }],
                "blocks": [{
                    "block_index": 0,
                    "duration_jp": 1,
                    "candidates": [candidate(0, [1], 1)],
                }],
            }],
        })
        output = io.StringIO()

        with redirect_stdout(output):
            result = solve(snapshot)

        log_line = output.getvalue()
        self.assertIn(result["status"], {"OPTIMAL", "FEASIBLE"})
        self.assertIn("kelas=1", log_line)
        self.assertIn("unit=1", log_line)
        self.assertIn("blok=1", log_line)
        self.assertIn("variabel_cp_sat=", log_line)
        self.assertIn(f"status={result['status']}", log_line)
        self.assertIn("phase1=OPTIMAL/", log_line)
        self.assertIn("phase2=OPTIMAL/", log_line)
        self.assertIn("waktu_total=", log_line)

    def test_production_origin_private_network_preflight_is_allowed(self) -> None:
        sent = []
        scope = {
            "type": "http",
            "asgi": {"version": "3.0"},
            "http_version": "1.1",
            "method": "OPTIONS",
            "scheme": "https",
            "path": "/solve",
            "raw_path": b"/solve",
            "query_string": b"",
            "root_path": "",
            "headers": [
                (b"origin", b"https://yapesdai.online"),
                (b"access-control-request-method", b"POST"),
                (b"access-control-request-headers", b"content-type"),
                (b"access-control-request-private-network", b"true"),
            ],
            "client": ("127.0.0.1", 12345),
            "server": ("127.0.0.1", 8000),
        }

        async def receive() -> dict:
            return {"type": "http.request", "body": b"", "more_body": False}

        async def send(message: dict) -> None:
            sent.append(message)

        asyncio.run(app(scope, receive, send))
        response = next(message for message in sent if message["type"] == "http.response.start")
        response_headers = dict(response["headers"])

        self.assertEqual(200, response["status"])
        self.assertEqual(b"https://yapesdai.online", response_headers[b"access-control-allow-origin"])
        self.assertEqual(b"true", response_headers[b"access-control-allow-private-network"])

    def test_whole_block_can_cross_a_duha_break_without_scheduling_the_break(self) -> None:
        snapshot = SolverSnapshot.model_validate({
            "periods": [
                period(1, 1),
                period(2, 2, "break", "duha", False),
                period(3, 3),
            ],
            "units": [{
                "unit_id": "lesson:1",
                "room_group_id": None,
                "members": [{
                    "id": 1,
                    "teacher_id": 5,
                    "class_id": 10,
                    "subject_key": "mapel:2",
                }],
                "blocks": [{
                    "block_index": 0,
                    "duration_jp": 2,
                    "candidates": [candidate(0, [1, 3], 2)],
                }],
            }],
        })

        result = solve_snapshot(snapshot)

        self.assertIn(result["status"], {"OPTIMAL", "FEASIBLE"})
        self.assertEqual([1, 3], result["placements"][0]["period_ids"])

    def test_distinct_same_teacher_class_blocks_cannot_be_adjacent_across_break(self) -> None:
        snapshot = SolverSnapshot.model_validate({
            "classes": [{"id": 10, "name": "X TKR 1"}],
            "periods": [
                period(1, 1),
                period(2, 2, "break", "duha", False),
                period(3, 3),
            ],
            "units": [{
                "unit_id": "lesson:1",
                "members": [{
                    "id": 1,
                    "teacher_id": 5,
                    "teacher_name": "Bu Guru",
                    "class_id": 10,
                    "class_name": "X TKR 1",
                    "subject_key": "mapel:1",
                    "subject_name": "PJOK",
                }],
                "blocks": [
                    {
                        "block_index": 0,
                        "duration_jp": 1,
                        "candidates": [candidate(0, [1], 1)],
                    },
                    {
                        "block_index": 1,
                        "duration_jp": 1,
                        "candidates": [candidate(0, [3], 1)],
                    },
                ],
            }],
        })
        output = io.StringIO()

        with redirect_stdout(output):
            result = solve_snapshot(snapshot)

        self.assertEqual("INFEASIBLE", result["status"])
        self.assertIn("Pasangan terpaksa beruntun", result["summary"]["message"])
        self.assertIn("2 blok/2 JP per minggu", result["summary"]["message"])
        self.assertIn("anti-beruntun", output.getvalue())

    def test_solver_rejects_two_classes_using_the_same_teacher_slot(self) -> None:
        single_candidate = candidate(0, [1], 1)
        snapshot = SolverSnapshot.model_validate({
            "periods": [period(1, 1)],
            "units": [
                {
                    "unit_id": "lesson:1",
                    "members": [{"id": 1, "teacher_id": 5, "class_id": 10, "subject_key": "mapel:1"}],
                    "blocks": [{"block_index": 0, "duration_jp": 1, "candidates": [single_candidate]}],
                },
                {
                    "unit_id": "lesson:2",
                    "members": [{"id": 2, "teacher_id": 5, "class_id": 11, "subject_key": "mapel:2"}],
                    "blocks": [{"block_index": 0, "duration_jp": 1, "candidates": [single_candidate]}],
                },
            ],
        })

        result = solve_snapshot(snapshot)

        self.assertEqual("INFEASIBLE", result["status"])
        self.assertEqual([], result["placements"])
        self.assertEqual("INFEASIBLE", result["summary"]["phases"]["phase1"]["status"])
        self.assertEqual("SKIPPED", result["summary"]["phases"]["phase2"]["status"])

    def test_infeasible_diagnostics_identify_assumption_core_resources(self) -> None:
        def room_candidate(
            candidate_index: int,
            period_id: int,
            room_group_id: int,
            room_name: str,
        ) -> dict:
            return {
                **candidate(candidate_index, [period_id], 1),
                "room_group_id": room_group_id,
                "room_name": room_name,
            }

        def unit(
            unit_id: str,
            lesson_id: int,
            teacher_id: int,
            teacher_name: str,
            class_id: int,
            class_name: str,
            subject_name: str,
            room_group_id: int,
            room_name: str,
        ) -> dict:
            return {
                "unit_id": unit_id,
                "room_group_id": room_group_id,
                "members": [{
                    "id": lesson_id,
                    "teacher_id": teacher_id,
                    "teacher_name": teacher_name,
                    "class_id": class_id,
                    "class_name": class_name,
                    "subject_key": f"mapel:{lesson_id}",
                    "subject_name": subject_name,
                }],
                "blocks": [{
                    "block_index": 0,
                    "duration_jp": 1,
                    "candidates": [
                        room_candidate(index, period_id, room_group_id, room_name)
                        for index, period_id in enumerate((1, 2, 3))
                    ],
                }],
            }

        snapshot = SolverSnapshot.model_validate({
            "classes": [
                {"id": 10, "name": "X TKR 1"},
                {"id": 11, "name": "XI TKR 1"},
            ],
            "periods": [period(1, 1), period(2, 2), period(3, 3)],
            "units": [
                unit("lesson:a", 1, 1, "Guru A", 10, "X TKR 1", "Fisika", 7, "Lab Sains"),
                unit("lesson:b", 2, 2, "Guru B", 10, "X TKR 1", "Matematika", 8, "Lab Bahasa"),
                unit("lesson:c", 3, 2, "Guru B", 11, "XI TKR 1", "Kimia", 7, "Lab Sains"),
                unit("lesson:d", 4, 1, "Guru A", 11, "XI TKR 1", "Bahasa Indonesia", 8, "Lab Bahasa"),
            ],
        })
        output = io.StringIO()

        with redirect_stdout(output):
            result = solve_snapshot(snapshot)

        self.assertEqual("INFEASIBLE", result["status"])
        self.assertIn("Diagnostik:", result["summary"]["message"])
        self.assertIn("Kelas X TKR 1 (#10)", result["summary"]["message"])
        self.assertIn("Assumption core", output.getvalue())
        for label in (
            "Kelas X TKR 1 (#10)",
            "Kelas XI TKR 1 (#11)",
            "Guru Guru A (#1)",
            "Guru Guru B (#2)",
            "Ruang Lab Sains",
            "Ruang Lab Bahasa",
        ):
            self.assertIn(label, output.getvalue())

    def test_forbidden_periods_are_removed_from_a_candidate_domain(self) -> None:
        snapshot = SolverSnapshot.model_validate({
            "periods": [period(1, 1)],
            "constraints": [{
                "entity_type": "teacher",
                "entity_id": 5,
                "constraint_type": "forbidden",
                "period_ids": [1],
            }],
            "units": [{
                "unit_id": "lesson:1",
                "room_group_id": 8,
                "members": [{
                    "id": 1,
                    "teacher_id": 5,
                    "teacher_name": "Bu Guru",
                    "class_id": 10,
                    "class_name": "X TKR 1",
                    "subject_key": "mapel:1",
                    "subject_name": "PJOK",
                }],
                "blocks": [{
                    "block_index": 0,
                    "duration_jp": 1,
                    "candidates": [{
                        **candidate(0, [1], 1),
                        "room_group_id": 8,
                        "room_name": "Lab Olahraga",
                    }],
                }],
            }],
        })
        output = io.StringIO()

        with redirect_stdout(output):
            result = solve_snapshot(snapshot)

        self.assertEqual("INFEASIBLE", result["status"])
        self.assertIn("X TKR 1", result["summary"]["message"])
        self.assertIn("PJOK", result["summary"]["message"])
        self.assertIn("Bu Guru", result["summary"]["message"])
        self.assertIn("Lab Olahraga", result["summary"]["message"])
        self.assertIn("Diagnostik otomatis", output.getvalue())
        self.assertIn("Lab Olahraga", output.getvalue())


if __name__ == "__main__":
    unittest.main()
