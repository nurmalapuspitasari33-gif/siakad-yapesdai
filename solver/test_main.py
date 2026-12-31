import asyncio
import unittest

from main import SolverSnapshot, app, solve_snapshot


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

        self.assertEqual("OPTIMAL", result["status"])
        self.assertEqual([1, 3], result["placements"][0]["period_ids"])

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
                "members": [{"id": 1, "teacher_id": 5, "class_id": 10, "subject_key": "mapel:1"}],
                "blocks": [{
                    "block_index": 0,
                    "duration_jp": 1,
                    "candidates": [candidate(0, [1], 1)],
                }],
            }],
        })

        result = solve_snapshot(snapshot)

        self.assertEqual("INFEASIBLE", result["status"])


if __name__ == "__main__":
    unittest.main()
