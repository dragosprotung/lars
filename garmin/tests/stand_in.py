"""Stands in for a Garmin server: it keeps the login it was given in memory, and does what it is told to."""

import json
import os
import sys
from pathlib import Path

import uvicorn
from starlette.applications import Starlette
from starlette.requests import Request
from starlette.responses import JSONResponse, Response
from starlette.routing import Route

TOKENS = Path(os.environ["GARMINTOKENS"]) / "garmin_tokens.json"
login = json.loads(TOKENS.read_text())


async def ready(_: Request) -> Response:
    works = login["di_token"] != "refused"
    return JSONResponse({"status": "ready" if works else "failed"}, 200 if works else 503)


async def mcp(request: Request) -> Response:
    asked = await request.json()

    if asked == "renew":
        login["di_token"] += "+"
        TOKENS.write_text(json.dumps(login))
    if asked == "die":
        os._exit(1)

    return JSONResponse(
        {
            "asked": asked,
            "token": login["di_token"],
            "process": os.getpid(),
            "accept": request.headers["accept"],
            "carries": "x-garmin-login" in request.headers,
            "blocked": os.environ["GARMIN_DISABLED_TOOLS"],
        }
    )


app = Starlette(routes=[Route("/readyz", ready), Route("/mcp", mcp, methods=["POST"])])

if __name__ == "__main__":
    sys.exit(uvicorn.run(app, host="127.0.0.1", port=int(os.environ["GARMIN_MCP_PORT"]), log_level="error"))
