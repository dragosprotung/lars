"""Holds the Garmin server to what this service counts on. It is started without a login, so Garmin is never asked."""

import os
import re
import socket
import subprocess
import time
from collections.abc import Iterator
from pathlib import Path

import httpx
import pytest
from garmin_mcp.tool_annotations import ALL_ANNOTATED_TOOLS

from lares_garmin.servers import BLOCKED

HEADERS = {"Accept": "application/json, text/event-stream"}


@pytest.fixture(scope="module")
def server(tmp_path_factory: pytest.TempPathFactory) -> Iterator[str]:
    folder: Path = tmp_path_factory.mktemp("garmin")
    with socket.socket() as one:
        one.bind(("127.0.0.1", 0))
        port = one.getsockname()[1]

    process = subprocess.Popen(
        ["garmin-mcp"],  # noqa: S607
        env={
            "PATH": os.environ["PATH"],
            "HOME": str(folder),
            "GARMINTOKENS": str(folder / "none"),
            "GARMIN_MCP_TRANSPORT": "streamable-http",
            "GARMIN_MCP_STATELESS_HTTP": "true",
            "GARMIN_MCP_PORT": str(port),
            "GARMIN_DISABLED_TOOLS": ",".join(BLOCKED),
        },
        stderr=subprocess.DEVNULL,
    )
    url = f"http://127.0.0.1:{port}"
    try:
        for _ in range(200):
            try:
                httpx.get(url + "/healthz")
                break
            except httpx.TransportError:
                time.sleep(0.1)
        yield url
    finally:
        process.terminate()
        process.wait(10)


def test_it_says_that_it_has_no_login(server: str) -> None:
    for _ in range(100):
        answer = httpx.get(server + "/readyz")
        if answer.json()["status"] != "pending":
            break
        time.sleep(0.1)

    assert (answer.status_code, answer.json()) == (503, {"status": "failed"})


def test_it_offers_its_tools_without_a_session_and_none_that_takes_a_path(server: str) -> None:
    asked = {"jsonrpc": "2.0", "id": 1, "method": "tools/list", "params": {}}
    answer = httpx.post(server + "/mcp", json=asked, headers=HEADERS, timeout=20)
    message = re.search(r"^data: (.*)$", answer.text, re.MULTILINE)
    assert answer.status_code == 200
    assert message is not None

    tools = httpx.Response(200, text=message[1]).json()["result"]["tools"]
    names = {tool["name"] for tool in tools}
    assert len(names) > 140
    assert {"get_weigh_ins", "get_workout_by_id", "schedule_workout", "delete_workout"} <= names

    # An update that brings another tool of this kind fails here, and it is added to the blocked ones.
    paths = re.compile(r"path|dir(ectory)?$|file|folder")
    assert [
        (tool["name"], one) for tool in tools for one in tool["inputSchema"]["properties"] if paths.search(one)
    ] == []


def test_no_tool_deletes_what_a_person_did_or_weighed(server: str) -> None:
    asked = {"jsonrpc": "2.0", "id": 1, "method": "tools/list", "params": {}}
    answer = httpx.post(server + "/mcp", json=asked, headers=HEADERS, timeout=20)
    names = set(re.findall(r'"name":"(\w+)"', answer.text))

    # An update that brings another tool that deletes fails here, and it is looked at.
    assert {name for name in names if name.startswith(("delete_", "remove_"))} == {
        "delete_course",
        "delete_custom_food",
        "delete_food_log",
        "delete_workout",
        "delete_workouts",
        "remove_gear_from_activity",
    }


def test_every_blocked_tool_is_one_there_is() -> None:
    assert set(BLOCKED) <= ALL_ANNOTATED_TOOLS
