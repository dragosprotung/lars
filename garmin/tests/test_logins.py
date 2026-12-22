import json
from collections.abc import Callable
from pathlib import Path

import pytest
from garminconnect import (
    GarminConnectAuthenticationError,
    GarminConnectConnectionError,
    GarminConnectTooManyRequestsError,
)
from garminconnect.client import Client
from starlette.testclient import TestClient

from lares_garmin.logins import Logins
from lares_garmin.main import create
from lares_garmin.servers import Servers, is_ended

GIVEN = {"email": "someone@example.org", "password": "secret"}


class StandIn(Client):
    """The library's own client, which only does not ask Garmin."""

    def login(self, email: str, password: str, prompt_mfa=None, return_on_mfa: bool = False):
        match password:
            case "wrong":
                raise GarminConnectAuthenticationError(f"401 for {email}")
            case "often":
                raise GarminConnectTooManyRequestsError("429")
            case "away":
                raise GarminConnectConnectionError(f"no answer for {email}")
            case "half":
                return None, None
            case "code":
                return "needs_mfa", None
        self._logged_in()
        return None, None

    def resume_login(self, _client_state, mfa_code: str):
        if mfa_code != "123456":
            raise GarminConnectAuthenticationError("MFA verification failed")
        self._logged_in()
        return None, None

    def _logged_in(self) -> None:
        self.di_token, self.di_refresh_token, self.di_client_id = "token", "refresh", "id"


@pytest.fixture
def clock() -> list[float]:
    return [0.0]


@pytest.fixture
def lares(tmp_path: Path, clock: list[float]) -> TestClient:
    return TestClient(create(Servers(tmp_path), Logins(StandIn, lambda: clock[0])))


def test_an_email_and_a_password_are_enough_when_garmin_asks_for_no_code(lares: TestClient) -> None:
    answer = lares.post("/login", json=GIVEN)

    assert answer.status_code == 200
    assert json.loads(answer.json()["login"])["di_refresh_token"] == "refresh"


def test_a_wrong_code_can_be_tried_again_and_a_right_one_only_once(lares: TestClient) -> None:
    asked = lares.post("/login", json=GIVEN | {"password": "code"})
    assert asked.status_code == 202
    attempt = asked.json()["attempt"]

    assert lares.post("/login/code", json={"attempt": attempt, "code": "1"}).json() == {"error": "refused"}
    assert "login" in lares.post("/login/code", json={"attempt": attempt, "code": "123456"}).json()
    assert lares.post("/login/code", json={"attempt": attempt, "code": "123456"}).status_code == 410


def test_an_attempt_waits_ten_minutes_for_its_code(lares: TestClient, clock: list[float]) -> None:
    attempt = lares.post("/login", json=GIVEN | {"password": "code"}).json()["attempt"]
    clock[0] = 601.0

    assert lares.post("/login/code", json={"attempt": attempt, "code": "123456"}).json() == {"error": "no_attempt"}


@pytest.mark.parametrize(
    ("password", "status", "error"),
    [("wrong", 401, "refused"), ("often", 429, "busy"), ("away", 502, "unreachable"), ("half", 502, "unreachable")],
)
def test_what_goes_wrong_is_said_without_the_email(
    lares: TestClient, caplog: pytest.LogCaptureFixture, password: str, status: int, error: str
) -> None:
    answer = lares.post("/login", json=GIVEN | {"password": password})

    assert (answer.status_code, answer.json()) == (status, {"error": error})
    assert GIVEN["email"] not in caplog.text


@pytest.mark.parametrize(
    "body", [{}, {"email": "a"}, {"email": "a", "password": ""}, {"email": 1, "password": "b"}, []]
)
def test_half_a_question_is_refused(lares: TestClient, body: object) -> None:
    assert lares.post("/login", json=body).json() == {"error": "bad_request"}


def refuses(status: int) -> Callable[[Client], None]:
    def refuse(_: Client) -> None:
        raise GarminConnectAuthenticationError(f"DI token refresh failed: {status} no")

    return refuse


@pytest.mark.parametrize(("status", "ended"), [(400, True), (401, True), (429, False), (503, False)])
def test_a_login_has_ended_only_when_garmin_says_so(
    tmp_path: Path, monkeypatch: pytest.MonkeyPatch, status: int, ended: bool
) -> None:
    (tmp_path / "garmin_tokens.json").write_text(json.dumps({"di_token": "a", "di_refresh_token": "b"}))
    monkeypatch.setattr(Client, "_refresh_di_token", refuses(status))

    assert is_ended(tmp_path) is ended
