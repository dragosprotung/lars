import base64
import json
import sys
from collections.abc import Iterator
from pathlib import Path

import pytest
from starlette.testclient import TestClient

from lares_garmin.logins import Logins
from lares_garmin.main import create
from lares_garmin.servers import Servers

DRAGOS = "01940000-0000-7000-8000-000000000001"
OANA = "01940000-0000-7000-8000-000000000002"
STAND_IN = (sys.executable, str(Path(__file__).with_name("stand_in.py")))


@pytest.fixture
def root(tmp_path: Path) -> Path:
    return tmp_path / "garmin"


@pytest.fixture
def lares(root: Path) -> Iterator[TestClient]:
    servers = Servers(root, STAND_IN, ready_within=15.0, ended=lambda folder: "ended" in folder_text(folder))
    with TestClient(create(servers, Logins())) as client:
        yield client


def folder_text(folder: Path) -> str:
    return (folder / "garmin_tokens.json").read_text()


def header(token: str, more: str = "") -> str:
    return base64.b64encode(json.dumps({"di_token": token, "di_refresh_token": more}).encode()).decode()


def ask(lares: TestClient, asked: str, login: str, person: str = DRAGOS):
    return lares.post(
        f"/mcp/{person}", json=asked, headers={"X-Garmin-Login": login, "Accept": "application/json, text/event-stream"}
    )


def test_a_request_is_passed_on_without_the_login_and_the_server_is_kept(lares: TestClient) -> None:
    first, second = ask(lares, "one", header("a")), ask(lares, "two", header("a"))

    assert first.json()["asked"] == "one"
    assert first.json()["accept"] == "application/json, text/event-stream"
    assert first.json()["carries"] is False
    assert "upload_course" in first.json()["blocked"]
    assert first.json()["process"] == second.json()["process"]
    assert "X-Garmin-Login" not in first.headers


def test_each_person_has_a_server_of_their_own(lares: TestClient) -> None:
    dragos, oana = ask(lares, "x", header("a")).json(), ask(lares, "x", header("b"), OANA).json()

    assert (dragos["token"], oana["token"]) == ("a", "b")
    assert dragos["process"] != oana["process"]


def test_a_renewed_login_is_handed_back_until_lares_has_it(lares: TestClient) -> None:
    process = ask(lares, "x", header("a")).json()["process"]
    renewed = ask(lares, "renew", header("a")).headers["X-Garmin-Login"]
    assert json.loads(base64.b64decode(renewed))["di_token"] == "a+"

    # Lares did not keep it: the older login starts no second server, and the new one comes again.
    again = ask(lares, "x", header("a"))
    assert (again.json()["process"], again.headers["X-Garmin-Login"]) == (process, renewed)

    kept = ask(lares, "x", renewed)
    assert kept.json()["process"] == process
    assert "X-Garmin-Login" not in kept.headers


def test_a_new_login_takes_the_place_of_the_old_one(lares: TestClient) -> None:
    before = ask(lares, "x", header("a")).json()
    after = ask(lares, "x", header("b")).json()

    assert after["token"] == "b"
    assert after["process"] != before["process"]


def test_a_server_that_died_is_started_again_with_what_it_had_renewed(lares: TestClient) -> None:
    ask(lares, "renew", header("a"))
    assert ask(lares, "die", header("a")).json() == {"error": "unreachable"}

    again = ask(lares, "x", header("a"))
    assert again.json()["token"] == "a+"
    assert "X-Garmin-Login" in again.headers


@pytest.mark.parametrize(("why", "status", "error"), [("ended", 401, "login_ended"), ("away", 502, "unreachable")])
def test_a_login_that_ended_is_told_from_garmin_being_away(
    lares: TestClient, root: Path, why: str, status: int, error: str
) -> None:
    answer = ask(lares, "x", header("refused", why))

    assert (answer.status_code, answer.json()) == (status, {"error": error})
    assert not (root / DRAGOS).exists()


def test_a_person_who_is_forgotten_leaves_nothing_behind(lares: TestClient, root: Path) -> None:
    ask(lares, "x", header("a"))
    assert (root / DRAGOS / "garmin_tokens.json").stat().st_mode & 0o077 == 0

    assert lares.delete(f"/mcp/{DRAGOS}").status_code == 204
    assert not (root / DRAGOS).exists()
    assert lares.delete(f"/mcp/{DRAGOS}").status_code == 204


@pytest.mark.parametrize("login", ["", "not base64!", base64.b64encode(b"no json").decode()])
def test_nothing_is_asked_without_a_login(lares: TestClient, login: str) -> None:
    assert ask(lares, "x", login).json() == {"error": "no_login"}


def test_a_person_is_named_by_an_id_and_by_no_path(lares: TestClient) -> None:
    assert ask(lares, "x", header("a"), "..%2Fetc").status_code in (400, 404)
    assert ask(lares, "x", header("a"), "dragos").json() == {"error": "bad_request"}


def test_a_stream_is_not_opened(lares: TestClient) -> None:
    assert lares.get(f"/mcp/{DRAGOS}").status_code == 405
