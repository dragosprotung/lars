"""What Lares asks. Only Lares can: the container is on a network of the two, and nobody is asked who they are.

POST   /login          {email, password}  -> 200 {login}, or 202 {attempt} when Garmin asks for a code
POST   /login/code     {attempt, code}    -> 200 {login}
POST   /mcp/<person>   what the Garmin server is asked, passed on as it is; the person's login is in `X-Garmin-Login`
DELETE /mcp/<person>   ends the person's server and forgets the login

A login is the text the library keeps it as, and goes through the header in Base64. Garmin renews it now and then:
an answer that carries the header brings the new one, which Lares has to keep in place of its own.
What goes wrong is answered with {error}: refused, busy, unreachable, no_attempt, login_ended, no_login or bad_request.
"""

import base64
import binascii
import json
import logging
import re
from collections.abc import AsyncIterator
from contextlib import asynccontextmanager
from pathlib import Path

import httpx
from starlette.applications import Starlette
from starlette.concurrency import run_in_threadpool
from starlette.requests import Request
from starlette.responses import JSONResponse, PlainTextResponse, Response
from starlette.routing import Route

from lares_garmin.logins import Busy, Logins, NoSuchAttempt, Refused, Unreachable
from lares_garmin.servers import LoginEnded, NotReady, Servers, digest

LOGIN = "X-Garmin-Login"
PERSON = re.compile(r"[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}")
# The Garmin server gives up on a call of its own after 90 seconds.
PATIENCE = 120.0
PASSED_ON = ("accept", "content-type", "mcp-protocol-version", "mcp-session-id", "last-event-id")

log = logging.getLogger("uvicorn.error")


def failed(error: str, status: int) -> JSONResponse:
    return JSONResponse({"error": error}, status)


async def fields(request: Request, *names: str) -> list[str] | None:
    try:
        body = await request.json()
    except ValueError:
        return None

    values = [body.get(name) for name in names] if isinstance(body, dict) else []

    return values if values and all(isinstance(value, str) and value for value in values) else None


def create(servers: Servers, logins: Logins) -> Starlette:
    async def health(_: Request) -> Response:
        return PlainTextResponse("ok")

    async def login(request: Request) -> Response:
        given = await fields(request, "email", "password")
        if given is None:
            return failed("bad_request", 400)

        done, attempt = await run_in_threadpool(logins.start, *given)

        return JSONResponse({"attempt": attempt}, 202) if done is None else JSONResponse({"login": done})

    async def code(request: Request) -> Response:
        given = await fields(request, "attempt", "code")
        if given is None:
            return failed("bad_request", 400)

        return JSONResponse({"login": await run_in_threadpool(logins.finish, *given)})

    async def ask(request: Request) -> Response:
        person = request.path_params["person"]
        if PERSON.fullmatch(person) is None:
            return failed("bad_request", 400)

        if request.method == "DELETE":
            await servers.forget(person)
            return Response(status_code=204)

        try:
            sent = base64.b64decode(request.headers.get(LOGIN, ""), validate=True).decode()
            json.loads(sent)
        except (binascii.Error, ValueError):
            return failed("no_login", 400)

        server = await servers.of(person, sent)

        async with httpx.AsyncClient(timeout=PATIENCE) as client:
            answer = await client.post(
                server.url + "/mcp",
                content=await request.body(),
                headers={name: request.headers[name] for name in PASSED_ON if name in request.headers},
            )

        # Read to its end first: a login that is renewed during the call goes out with the headers.
        headers = {"content-type": answer.headers["content-type"]} if "content-type" in answer.headers else {}
        now = server.login()
        if now is not None and digest(now) != digest(sent):
            headers[LOGIN] = base64.b64encode(now.encode()).decode()

        return Response(answer.content, answer.status_code, headers)

    def says(error: str, status: int):  # noqa: ANN202
        async def handler(_: Request, why: Exception) -> Response:
            if status >= 500:
                log.warning("%s: %s %s", error, type(why).__name__, why if isinstance(why, Unreachable) else "")
            return failed(error, status)

        return handler

    @asynccontextmanager
    async def lifespan(_: Starlette) -> AsyncIterator[None]:
        yield
        await servers.stop()

    return Starlette(
        routes=[
            Route("/health", health),
            Route("/login", login, methods=["POST"]),
            Route("/login/code", code, methods=["POST"]),
            Route("/mcp/{person}", ask, methods=["POST", "DELETE"]),
        ],
        exception_handlers={
            Refused: says("refused", 401),
            LoginEnded: says("login_ended", 401),
            NoSuchAttempt: says("no_attempt", 410),
            Busy: says("busy", 429),
            Unreachable: says("unreachable", 502),
            NotReady: says("unreachable", 502),
            httpx.TransportError: says("unreachable", 502),
        },
        lifespan=lifespan,
    )


app = create(Servers(Path("/run/garmin")), Logins())
