"""One Garmin server for each person, since such a server knows one login and no more."""

import asyncio
import hashlib
import json
import os
import re
import shutil
import socket
import time
from collections import defaultdict
from collections.abc import Callable, Sequence
from dataclasses import dataclass, field
from pathlib import Path

import httpx
from garminconnect import Garmin, GarminConnectAuthenticationError

# Tools that read or write a file by its path, which would be one in here, where the logins are.
FILES = (
    "download_activity_file",
    "download_course_gpx",
    "download_workout",
    "set_fit_download_dir",
    "upload_course",
)
# What a person did and weighed is not deleted through here: it can not be made again.
HISTORY = ("delete_activity", "delete_weigh_ins")
BLOCKED = FILES + HISTORY


class LoginEnded(Exception):
    """Garmin does not take the login any more: the person has to log in again."""


class NotReady(Exception):
    """The server did not get to Garmin. The login may well be good."""


def digest(login: str) -> str:
    return hashlib.sha256(login.encode()).hexdigest()


def is_ended(folder: Path) -> bool:
    """Whether Garmin refuses to renew the login. Asked once no server uses it: each renewal ends the one before."""
    client = Garmin().client
    client.load(str(folder))

    try:
        client._refresh_di_token()
    except GarminConnectAuthenticationError as error:
        status = re.search(r"failed: (\d{3})", str(error))
        return status is not None and status[1] in ("400", "401", "403")
    except Exception:
        return False

    client.dump(str(folder))

    return False


@dataclass
class Server:
    folder: Path
    port: int
    process: asyncio.subprocess.Process
    # Every login that was this server's so far: one of them from Lares is an older one, any other a new one.
    known: set[str] = field(default_factory=set)

    @property
    def url(self) -> str:
        return f"http://127.0.0.1:{self.port}"

    @property
    def runs(self) -> bool:
        return self.process.returncode is None

    def login(self) -> str | None:
        """The login as it is now: the server writes it anew each time Garmin renews it."""
        try:
            login = (self.folder / "garmin_tokens.json").read_text()
            json.loads(login)
        except (OSError, ValueError):
            return None

        self.known.add(digest(login))

        return login


class Servers:
    def __init__(
        self,
        root: Path,
        command: Sequence[str] = ("garmin-mcp",),
        ready_within: float = 60.0,
        ended: Callable[[Path], bool] = is_ended,
    ) -> None:
        self._root = root
        self._command = command
        self._ready_within = ready_within
        self._ended = ended
        self._servers: dict[str, Server] = {}
        self._locks: defaultdict[str, asyncio.Lock] = defaultdict(asyncio.Lock)

    async def of(self, person: str, login: str) -> Server:
        """The person's server, started when there is none, or anew when they have logged in again."""
        async with self._locks[person]:
            server = self._servers.get(person)
            known = {digest(login)}

            if server is not None and digest(login) in server.known:
                if server.runs:
                    return server

                # It died. What it renewed since is newer than what Lares has.
                login, known = server.login() or login, server.known

            if server is not None:
                await self._stop(person)

            self._servers[person] = await self._start(person, login, known)

            return self._servers[person]

    async def forget(self, person: str) -> None:
        async with self._locks[person]:
            await self._stop(person)

    async def stop(self) -> None:
        for person in list(self._servers):
            await self.forget(person)

    async def _start(self, person: str, login: str, known: set[str]) -> Server:
        folder = self._root / person
        shutil.rmtree(folder, ignore_errors=True)
        folder.mkdir(mode=0o700, parents=True)
        tokens = folder / "garmin_tokens.json"
        tokens.touch(mode=0o600)
        tokens.write_text(login)

        port = self._free_port()
        process = await asyncio.create_subprocess_exec(
            *self._command,
            env={
                "PATH": os.environ.get("PATH", ""),
                "HOME": str(folder),
                "GARMINTOKENS": str(folder),
                "GARMIN_MCP_TRANSPORT": "streamable-http",
                "GARMIN_MCP_STATELESS_HTTP": "true",
                "GARMIN_MCP_HOST": "127.0.0.1",
                "GARMIN_MCP_PORT": str(port),
                "GARMIN_DISABLED_TOOLS": ",".join(BLOCKED),
            },
        )
        server = Server(folder, port, process, known)

        try:
            await self._wait_for(server)
        except NotReady:
            await self._end(process)
            ended = await asyncio.to_thread(self._ended, folder)
            shutil.rmtree(folder, ignore_errors=True)

            if ended:
                raise LoginEnded from None
            raise
        except BaseException:
            await self._end(process)
            raise

        return server

    async def _wait_for(self, server: Server) -> None:
        until = time.monotonic() + self._ready_within

        async with httpx.AsyncClient(timeout=5.0) as client:
            while server.runs and time.monotonic() < until:
                try:
                    answer = await client.get(server.url + "/readyz")
                    if answer.status_code == 200:
                        return
                    if answer.json().get("status") == "failed":
                        break
                except (httpx.TransportError, ValueError):
                    pass
                await asyncio.sleep(0.1)

        raise NotReady

    async def _stop(self, person: str) -> None:
        server = self._servers.pop(person, None)

        if server is not None:
            await self._end(server.process)
            shutil.rmtree(server.folder, ignore_errors=True)

    @staticmethod
    async def _end(process: asyncio.subprocess.Process) -> None:
        if process.returncode is not None:
            return

        process.terminate()

        try:
            await asyncio.wait_for(process.wait(), 5.0)
        except TimeoutError:
            process.kill()
            await process.wait()

    @staticmethod
    def _free_port() -> int:
        with socket.socket() as one:
            one.bind(("127.0.0.1", 0))
            return one.getsockname()[1]
