"""Logging in to Garmin with an email, a password and, when Garmin asks for one, a code."""

import secrets
import time
from collections.abc import Callable
from dataclasses import dataclass

from garminconnect import Garmin, GarminConnectAuthenticationError, GarminConnectTooManyRequestsError
from garminconnect.client import Client


class Refused(Exception):
    """Garmin does not take the email with that password, or the code."""


class Busy(Exception):
    """Garmin lets nobody log in for a while, after too many tries."""


class Unreachable(Exception):
    """Garmin did not answer, or with something that makes no sense."""


class NoSuchAttempt(Exception):
    """The login that waits for the code is over: it took too long, or this service was started anew."""


@dataclass
class Attempt:
    client: Client
    until: float


class Logins:
    """Nothing is kept of a login but the attempts that wait for a code, and those only in memory."""

    WAITS = 600.0

    def __init__(
        self, connect: Callable[[], Client] = lambda: Garmin().client, now: Callable[[], float] = time.monotonic
    ) -> None:
        self._connect = connect
        self._now = now
        self._attempts: dict[str, Attempt] = {}

    def start(self, email: str, password: str) -> tuple[str | None, str | None]:
        """The login, or else the name of the attempt that now waits for the code."""
        self._forget_old()
        client = self._connect()

        if self._asked(lambda: client.login(email, password, return_on_mfa=True))[0] != "needs_mfa":
            return self._login_of(client), None

        name = secrets.token_urlsafe(24)
        self._attempts[name] = Attempt(client, self._now() + self.WAITS)

        return None, name

    def finish(self, name: str, code: str) -> str:
        """The login. A wrong code can be tried again until the attempt is over."""
        self._forget_old()
        attempt = self._attempts.get(name)

        if attempt is None:
            raise NoSuchAttempt

        self._asked(lambda: attempt.client.resume_login(None, code))
        login = self._login_of(attempt.client)
        self._attempts.pop(name, None)

        return login

    @staticmethod
    def _asked(ask: Callable[[], tuple]) -> tuple:
        # What the library says can hold the email, so its own words go no further than here.
        try:
            return ask()
        except GarminConnectAuthenticationError:
            raise Refused from None
        except GarminConnectTooManyRequestsError:
            raise Busy from None
        except Exception as error:
            raise Unreachable(type(error).__name__) from None

    @staticmethod
    def _login_of(client: Client) -> str:
        if not client.di_token or not client.di_refresh_token:
            raise Unreachable("a login that can not be renewed")

        return client.dumps()

    def _forget_old(self) -> None:
        now = self._now()
        self._attempts = {name: attempt for name, attempt in self._attempts.items() if attempt.until > now}
