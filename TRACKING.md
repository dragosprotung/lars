# What Lares does not do yet

The living list of what is wanted and not built. A row leaves the list when it is built; a new wish is added to the table it belongs in. How what is built works is in `CLAUDE.md`.

**Status:** 🟡 in progress · ⚪ to do · ❓ waiting on a decision · 🔴 blocked · 🔵 later

## 1. Tasks

| # | Status | Title | Details |
|---|--------|-------|---------|
| 1.1 | 🔵 | A tap on an NFC tag completes a task | A tag, for example on the coffee machine, holds a link that opens the task and completes it after one tap. The app writes the tag |
| 1.2 | 🔵 | Points | Points per task and a total per person |
| 1.3 | 🔵 | Bigger jobs and projects | A vacation, a competition, a renovation with milestones; maybe projects with tasks in them. Until then such a job is a task with steps |
| 1.4 | 🔵 | Photos on a task | Most likely not needed any time soon |

## 2. Reminders

| # | Status | Title | Details |
|---|--------|-------|---------|
| 2.1 | 🔵 | A Done button on a notification | It completes the round without opening anything, when Lares can be reached; away from home it says that it could not. A reminder for a step completes the step. Candidates for a second button: Start, and "remind me tomorrow" |
| 2.2 | 🔵 | A morning summary | Optional per person: today's and overdue tasks in one notification |

## 3. Home

| # | Status | Title | Details |
|---|--------|-------|---------|
| 3.1 | ❓ | A tile opens its app on a phone | One more optional field on a tile: the link that opens its app on Android, used as the tile's main link on an Android phone with the web address as the fallback. Read from the apps' own manifests: the photo library answers `immich://` and the audiobooks `audiobookshelf://`; the media server's app has nothing a link can open it by; the file drive's is unknown, and the part under "Schemes" of `adb shell dumpsys package` for its app would tell. To decide: whether to build it for the two that can. Only a phone can show whether the app opens from the installed Lares |
| 3.2 | 🔵 | A card for each module | For Tasks: what is overdue and what is due today. For Training: today's session |
| 3.3 | 🔵 | A settings screen for the tiles | Admins add, change, reorder and hide tiles and upload icons, in place of a migration per change. A tile's check would be picked from the monitoring's live list |

## 4. People and settings

| # | Status | Title | Details |
|---|--------|-------|---------|
| 4.1 | 🔵 | A screen to manage people | Admins add, link, change and remove people and their roles, in place of a migration per person |
| 4.2 | 🔵 | The house's settings | A screen for what is true of the house as a whole, for admins: its time zone, and the hour at which a date without a time reminds. Both are constants in `Core\Model\House` today |
| 4.3 | 🔵 | A confirmation before sensitive changes | By passkey, for changes to people, roles and tokens |
| 4.4 | 🔵 | The worker tidies up | Remembered devices that ran out and never came back are removed |

## 5. Bigger things

| # | Status | Title | Details |
|---|--------|-------|---------|
| 5.1 | 🔵 | Working without a connection | Today Lares needs home or the VPN, and says so |
| 5.2 | 🔵 | Accounts for the kids, with points and rewards | Much later, and likely a module of its own |
| 5.3 | 🔵 | Today's tasks on a wall tablet | Much later |
| 5.4 | 🔵 | Another module | A meal planner |

## 6. Testing

| # | Status | Title | Details |
|---|--------|-------|---------|
| 6.1 | ⚪ | End-to-end tests in a real browser | More of the functional test bundle, and where it makes sense end-to-end tests that drive a real browser inside the testing container, as part of the repo and of `just check` or a recipe beside it. That browser also takes the screenshots when a screen is looked at. They would take the place of the passes that are run by hand against the production image today |

## 7. Training

| # | Status | Title | Details |
|---|--------|-------|---------|
| 7.1 | 🔵 | Moving or skipping a session on the page | Today the page only shows the plan, and a program changes it |
| 7.2 | 🔴 | The legs of a triathlon from Garmin | The Garmin server does not name them, so the sessions of a race are said to be done by hand. It waits for a change in that server |
| 7.3 | 🔵 | A second athlete | Each has their own data, planning rules and Garmin login already, and a program with their token can begin their season. To do: try it with a real second person, and see what is missing |
