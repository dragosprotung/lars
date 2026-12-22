# Lares

The house app of the Protung family: one Symfony app made of modules, at `start.home.protung.de`
(home and VPN only). What surrounds it in production (the web server in front, the monitoring check, the
backup) is kept in the infrastructure repository, not here.

## Stack
- PHP 8.6, Symfony 8.2 without Flex: config is PHP in `config/` (`App::config([...])`), and whatever can be an attribute is one
- What differs by environment is a `when@<env>` block in the same file, never a condition on the environment
- Doctrine ORM on SQLite, one file in `data/` (`var/` holds only caches and can be deleted); WAL, foreign keys and the busy timeout are set on every connect (`Core\Infrastructure\Doctrine\SqlitePragmas`)
- Twig components, Turbo, Stimulus and Live Components, built by Vite with TypeScript through `pentatrion/vite-bundle`
- Tailwind 4 with the shadcn kit of Symfony UX Toolkit, Lucide icons
- PSL, wherever it has what is needed, in place of PHP's built-in functions and classes: strings, lists, dates, files, hashing, encoding, addresses, JSON. A built-in stays only where PSL has no counterpart or a library asks for PHP's own type, and then the PSL value is converted at the last moment (`->toStdlib()`)
- The time is asked from `Core\Clock`, never from the system (`Timestamp::now()`, `DateTime::now()`), so a test can set it with Symfony's `ClockSensitiveTrait`. A model does not ask at all: whoever calls it passes the time in
- Mago formats, lints, analyzes and guards the PHP; Oxlint and Oxfmt the TypeScript; Twig-CS-Fixer and Mago the Twig; PHPUnit tests. The little Python there is (`garmin/`) has Ruff and pytest

## Working here
- Nothing runs on the host: PHP, Composer, Node and the tests run in containers, through `just` recipes (`just` lists them)
- Add a recipe for anything that is run more than once
- `just check` is green before a commit: any finding of any tool fails it. `just fix` applies what the tools can fix
- A lint finding on correct code is listed in `tools/Mago/lint-baseline.toml` and the code stays as it is; anything not listed there still fails the check
- Every tool keeps its config in `tools/<Tool>/` (`Mago`, `TwigCS`, `Oxlint`, `Oxfmt`, `Ruff`, `Pytest`), and the recipes pass it; only `phpunit.xml.dist` and `tsconfig.json` sit in the root
- Development is `https://lares.local`: no published ports, Caddy on `10.114.0.2`, Vite reached through Caddy
- `compose.yaml` is development and `compose.prod.yaml` is production, with one `Dockerfile` for both. Production is two services of the one image: `app`, which is php-fpm, and `worker`, which runs what is done by the clock. A third, `garmin`, has an image of its own. Its `app` stage copies an explicit list: a new top-level folder the app needs at runtime is added there
- Deploys and everything on a host are Dragos's: give him the steps
- `just deploy` ships what is committed to the server named in `.env.deploy` (ignored by git; its keys are in `.env.deploy.dist`), builds the image there and restarts the app; `just server <arguments>` is Docker Compose there. On the server the code is in `code/`, with `.env`, `data/` and `public/` beside it, which no deploy touches
- Before it restarts the app, a deploy copies the database into `data/snapshots/` and keeps the newest five; a copy that fails stops the deploy. The nightly backup has the app write one copy to `data/backup/lares.sqlite` first, through the two labels on the app's container in `compose.prod.yaml`
- In the production container a console command is run as `lares-console <command>`, never as `php bin/console`: it runs as the app's own user, whoever calls it. A file written by root beside the database could lock the app out
- Plans and working notes are kept in `notes/`, which git ignores
- What is wanted and not built yet is one list, `TRACKING.md`: a row leaves it when it is built, and a new wish is added to the table it belongs in

## Comments
- Comment only what the code cannot say: a workaround, an ordering constraint, something that looks wrong but is not. Prefer none; when one is needed, a line or two
- Break comment lines on whole sentences: each line ends on a complete sentence. When one does not fit, break at a natural pause (a semicolon, a colon); a line that runs long beats one cut mid-clause
- These two rules are for writing comments, not for rewriting them: a hand-written comment changes only when it is wrong
- Code, config and comments never name a server or another project, since those change and the text goes stale: say "production", "the server", "the web server in front"
- `config/bundles.php` lists the bundles by full class name, without imports

## Classes
- A class that sets nothing after it is built is `readonly`
- A class that does change is changed through setters, public or private
- Never `private(set)`: a class is one of the two above

## Modules
- One namespace per module under `Lares\`: `Core`, `Home`, `Tasks`, `Training`. A module depends on `Core`, never on another module, and `Core` on none
- A module is laid out by DDD and CQRS, with its screens beside that:
  - `Model/`: aggregates, value objects and domain events. A model knows PHP, PSL and other models, and nothing else. The one exception is a list of an aggregate's parts, which is a `Doctrine\Common\Collections\Collection`: the one kind of list Doctrine can fill. Nothing else of Doctrine is used in a model
  - `Repository/`: the interfaces that load and store aggregates
  - `Command/<Name>/`: a command and its handler, one folder each. A command is what the app does; a controller only sends one
  - `Projection/`: the read side, as interfaces. A projection returns the models themselves when one model has what the screen needs, read with DQL
  - A read model of its own (a `final readonly` value in a folder of the projection's name) only when the data comes from several models or has no model's shape. Never one that repeats a model, or nearly does
  - `Infrastructure/`: everything concrete, mirroring the folders above: Doctrine repositories, the projections' queries, HTTP clients
  - `Controller/`, `Components/`, `Form/`, `templates/`, `translations/`: the screens. What a component needs beyond drawing (the words of a row, what a press does) is a class of its own in a folder of the component's name
- Interfaces sit at the top of a module and their implementations under `Infrastructure/`, under the same short name (`Projection\Tiles` and `Infrastructure\Projection\Tiles`)
- Writes go through the command bus, reads ask a projection; there is no query bus
- The bus is `Core\Command\CommandBus`, over Symfony Messenger: a command is done at once and in one database transaction, and what its handler throws comes out as it was thrown
- A command implements `Core\Command\Command` and is a `final readonly` value with public fields; an id it needs is made before it is sent. Its handler implements `Core\Command\CommandHandler`, which is how the bus finds it, and does its work in `__invoke`
- A model is mapped in XML, in `config/mapping/orm/<Module>/`, so it carries nothing of Doctrine: the one exception to "whatever can be an attribute is one". A module's tables carry its name: `home_tile`
- A model's id is a ULID, never an auto-incremented number: its own `final readonly` class `Model\<Name>\Id`, which implements `Core\Model\Identity\UlidIdentity` with the `Ulid` trait
- The id is made with `Id::generate()` before the model is built and is passed to its constructor. The model keeps it as text and gives it back from `id()`; it is mapped with the `ulid` type and no generator
- A model that its content already names keeps that as its key: an icon is kept under its hash
- A day without a time is `Core\Model\Calendar\Day` and a time on no day in particular is `ClockTime`; PSL has neither. They are kept as text (`2026-12-20`, `18:00`) through the types `day` and `clock_time`, which sorts and compares as they do. "Today" is always the house's day: `Day::containing()` of the clock's time
- A value that is one of several shapes, or a handful of settings read and written together, is one JSON column with a type of its own under `Infrastructure/Doctrine/` (`RepeatType`, `RemindersType`), registered in `config/packages/doctrine.php`. A list of ids of other aggregates is a plain `json` column
- What the database has to keep encrypted is a column of the type `encrypted_text` (`Core\Infrastructure\Doctrine\EncryptedText`), which is Symfony's own encrypted type (`symfony/key-management`, still experimental) with one key for the whole database, `DATABASE_KEY`. It has nothing to do with `APP_SECRET`, which can be changed at any time. What was encrypted with another key is read as null, so a model has to stand that
- A column is never named by a word of SQL: `ticked_by` and `done_on` for a model's `by` and `on`
- `mago guard` holds the three rules and fails the check when one is broken: a module is used only from inside itself, Doctrine is used only under `Infrastructure/` (and in migrations, tests and config), a model knows only PHP, PSL, models and Doctrine's collections
- The config is the one place outside a module that names its classes, to register its database types
- A new module adds its blocks to `[guard]` in `tools/Mago/mago.toml`, its Twig namespace in `config/packages/twig.php`, its translations folder in `config/packages/framework.php` and, with its first model, its mapping in `config/packages/doctrine.php`, and with its first tool a server of its own in `config/packages/mcp.php`, at `/mcp/<module>`. Routes need nothing: every service with a `#[Route]` is found
- A module is listed in the frame by one class that implements `Core\Navigation\Provider` (`Home\Navigation`), which answers null when the module has nothing for whoever looks. Every route of a module starts with the name of its entry's route (`home`, `home_icon`): that is how the frame knows where you are
- `just migration` writes a migration for what changed in the mapping, `just migrate` applies them

## Forms
- A form is Symfony's Form component on a DTO, checked by Symfony's validator. The DTO is a `final class` with public fields and their constraints; it is filled from the model (`from()`) and makes the command (`changeProfile()`). It is its own form type where that is a plain list of fields: `#[AsFormType]` on the class and `#[FormField]` on each field (`Tasks\Form\QuickTask`), and the DTO's class is what the form is created with
- A form whose fields need a closure, a service or an option of the form's own has a form type beside its DTO: `Core\Form\User\Profile` and `ProfileType`. An attribute takes only plain values
- A form is submitted by a Live Component with `ComponentWithFormTrait`: its action calls `submitForm()`, which answers 422 with the messages when a rule fails, and then sends the DTO's command
- That a form was sent by a page of Lares and not by another site is seen from what the browser says about the request (`Sec-Fetch-Site`, or else `Origin`), and nothing is kept in the session for it: a page that was open while a deploy forgot the session can still be used. A form of Symfony's has this by itself; a plain one carries `csrf_token('submit')`, and its controller has `#[IsCsrfTokenValid('submit')]`. Another name than `submit` would be a token in the session again
- Every form is drawn by `@Core/form/theme.html.twig`, with the Toolkit's field, input and select
- The day picker is a component of its own (`Core:Components:DayPicker`), which the theme draws for a form's field and a live component without a form binds to one of its values (`model`)
- A button that sits outside the part of the page it is meant for says what it wants to the window (`say_controller.ts`), as "Search" in the phone's bar does
- Five fields are our own, in `Core\Form`, each drawn by a block of the theme: `DayType` (a day or none, picked from near days or from a calendar that `day_controller.ts` draws, since a browser's date field writes the day its own way), `ClockTimeType` (a time typed as `18:00`, for the same reason), `PeopleType` and `PersonType` (any of the house's people, or one of them, by id) and `ColourType`. Any other choice that is laid out to be pressed is drawn the same way, as pills, and shows a dot when it carries a colour
- A message of our own on a form is put into words where it is made: a rule on a DTO names the `messages` domain for its text, and a field type translates its `invalid_message` itself. Left alone, both would be looked up among the validator's own texts
- What a script changes on the page (an attribute, a field's value) stays as it is when the server draws a Live Component again. A script that has to follow the server reads a value it never writes itself, as the day picker does with `start`
- `instantiateForm()` stays protected in a final component, with a note for the linter: the trait declares it so, and `just fix` would otherwise make it private and break the class

## Tests
- The helpers are `speicher210/functional-test-bundle`'s: its `KernelTestCase` and `WebTestCase` as base classes, `getContainerService()` for a service, its attributes for fixtures once a test needs data of its own
- Every test runs in a transaction that is rolled back (`dama/doctrine-test-bundle`), on a database the migrations built, so a test sees what a fresh install has
- The tests run without debug, which is why `just test` clears their cache first
- One process runs every test, so `phpunit.xml.dist` gives it more memory than PHP's own limit
- A live component is tried the way the page's script uses it: its markup is taken from the page and posted back with what changed and what the button says (`SettingsTestCase::press()`; without an action it is only drawn again). The library's own test helper builds a component outside any request, where there is nothing to check a form by
- A screen of Tasks is tried as Dragos on a set day (`ScreenTestCase`), and what it shows is read from its markup by `Shown`
- A test signs in by the real clock and sets the time afterwards: the provider's tokens are checked against the real one

## UI
- The Toolkit's components are in `src/Core/Toolkit/`, pulled and never edited: `just toolkit-add <recipe>`, and `just toolkit-pull` after each `symfony/ux-toolkit` update. Use them as `<twig:Core:Toolkit:Button />` and adjust them from the caller with `class="…"`
- Our own components sit next to their class: `<twig:Home:Components:Tile />`
- The look is the tokens in `assets/styles/app.css` (`:root` and `.dark`), never a change to a component
- The look is orange, black and white. `primary` is black and does the work: buttons, rules, the frame around the app. `brand` is the orange and only a signal: the one main action of a screen, a tick, where you are. Text on `brand` is white and large; its contrast is too low for small text
- `good`, `bad` and `warn` (green, red, amber) only ever mean up, down or overdue, and soon; in Training also good, bad and middling news of the body or against a goal. No colour comes from the daily photo
- A person and a tag are told apart by one of ten named colours (`Core\Model\Colour`). An element that carries `data-colour` gets it as `--c`; each is dark enough for white letters
- What every module draws the same way is in `assets/styles/parts.css`: the colours, the avatar (`Core:Components:Avatar`, a person's initials on their colour), things to press on or off, the day picker, the sheet, the message
- Tasks has a way of its own to be drawn (`assets/styles/tasks.css`): hairlines in place of boxes, plain words with a sign in place of chips, and orange only for the tick
- Geist is the text face, Bricolage Grotesque the one for headings (`font-heading`), Geist Mono the one for dates and counts (`font-mono tabular-nums`); all three are bundled from their packages
- Glass (`glass`, `glass-ink`) is for what floats over the content and lets it show through: a bar, a sheet, a menu, a message. Nothing that sits in the page itself is glass
- Dark follows the device
- Tailwind reads only `src/` and the controllers under `assets/`: a class exists once a file there uses it
- Icons are Lucide SVG files in `assets/icons/`, with Iconify off: `just icon-add lucide:<name>`, `just icon-remove lucide:<name>`. `VendoredIconsTest` fails on an icon that is used but missing, or present but unused
- Nothing is loaded from a CDN, fonts included
- Every text goes through the translator by key, in English, Romanian and German: one `messages+intl-icu.<locale>.yaml` per module and language, every key starting with the module's name (`home.tiles.everyday`). `TranslationFilesTest` holds both
- Dates are `DD.MM.YYYY` with 24-hour times, and weeks start on Monday

## Signing in
- Sign-in is OpenID Connect against a provider named in `.env` (`OIDC_ISSUER`, `OIDC_CLIENT_ID`, `OIDC_CLIENT_SECRET`), done by Symfony's own `oidc_login`: the code flow with PKCE, state and nonce, the person named by the ID token's `sub`
- The provider's clock may be a minute off ours (`allowed_time_drift`): Symfony's own setting is none at all, and then a provider one second ahead is refused
- `/sign-in` sends the browser to the provider and `/sign-in/back` is where it returns. Signing out is a form posted to `/sign-out`, checked as every form is, so no other site can do it for someone
- Closed unless opened: every address needs a signed-in person unless `access_control` in `config/packages/security.php` lists it as open. Open are Home's page, its icons and the refresh of its status, `/health`, the sign-in's own addresses, and `/offline`, the page the installed app shows when Lares can not be reached. A module with a screen for everyone adds its addresses there; any other new screen needs no line and is closed
- Someone not signed in gets a page of Lares on a closed address that says so, with the way in (`SignInFirst`), and is taken back to that address after signing in
- Only the people Lares knows get in: rows of `core_person` (`Core\Model\Person`), each with a name, a role (admin or member) and the account at the provider, which is empty for someone without a login. An account the provider lets through but Lares does not know is told so on a plain page
- Until there is a settings screen for people, a person is added by a migration, as the first two were. Three more are of the house without a login (Adara, Astrid and the cleaning help): a task can be theirs, and whoever is signed in ticks for them. They are reminded of nothing, having no device
- Each person has a colour, which they pick in their settings; `Core\Model\Household` is everyone together, to look a person up by an id
- The provider in use never asks for a password again while it knows the browser, stamps `auth_time` with the current time, and has no sign-out address. So Lares can not ask for a fresh sign-in, and does not pretend to: a sensitive change needs an admin on a signed-in device, nothing more
- The provider's `sub` is the account's name. A person's account is kept in lower case and compared that way, since the provider takes the name in any case
- Someone signed in is looked up again on every request that asks who they are, so a person who was removed or changed is so at once
- A browser that signed in at the provider is remembered (`Core\Model\Device`, table `core_device`) and from then on signed in by `DeviceAuthenticator` from the cookie `lares_device`, whenever it has no session. A session lives inside the container and is only a short memory of that; a deploy forgets it and nobody notices
- The rules of a device are in the model and each has a test: only a hash of its token is kept; the token is replaced each time it is used; the one before counts for a minute more, for a second request that left at the same moment; any other token is a copy and ends the device; a device ends after 90 days unused, after a year at the latest, when its person signs out there, or when its person is no longer of the house
- `DeviceAuthenticator::supports()` answers true and never null, although the firewall is lazy. A lazy sign-in can happen after the response has left: the database would have the new token and the browser the old one, and the next visit would end the device as a copy
- Without a provider `/sign-in` says so, and the rest of the app must still run. `NotSetUpTest` holds that
- The tests sign in against `StandInProvider`, which answers from memory and signs real ID tokens
- `/user/settings` is a signed-in person's own screen, reached by their name in the frame: their name, their language, their colour, and the browsers they are remembered on, each of which they can rename or sign out from afar. Someone with an access token also sees their tokens there and can end each Someone else's device is out of reach twice: the page's components are signed, and the commands check whose the device is
- A module puts a card of its own among the settings by one class that implements `Core\Settings\Card` (`Training\GarminCard`), which names the Twig component that draws it, or null when there is nothing to set
- A person who chose a language gets it on every device (`PersonsLanguage`); everyone else gets the one their browser asks for
- A group of controllers that belong together has a namespace of its own, such as `Core\Controller\SignIn\`, so the list of controllers does not grow flat
- A program is let in by an access token (`Core\Model\AccessToken`, table `core_access_token`), sent with every request as `Authorization: Bearer`. It acts as the token's person: whatever it does, that person did
- Tokens count only where programs ask (the firewall `programs`, for everything under `/mcp`), where there is no session and every request shows the token again. Without a good one the answer there is a bare 401, and a token opens no screen
- A token is made on the server and shown once: `lares-console lares:token:make <account> <name>`. Only its hash is kept. `lares:token:list` lists them and `lares:token:end <id>` ends one
- A token lasts until it is ended: by that command, by its person in their settings, or by itself when its person can no longer sign in. When it was last used is written down once in an hour, not with every request

## Tasks
- A task (`Model\Task`) is what is to be done; a round (`Model\Round`) is one time it has to be done. One round is open at a time and none is made ahead: ending a round of a repeating task makes the next. A task knows its latest round, so nothing reads through its history to find it
- `Task` is the one aggregate. Its rounds, their steps (`Step`) and ticks (`Round\Tick`) and its log (`Task\Entry`) are parts of it, and everything is asked of the task: it decides what is allowed, answers `Task\Refused` when something is not, and writes the log line in the same method. There is one repository, `Repository\Tasks`, and one command per action
- What a task is apart from its date is a `Task\Definition`, which the editor saves in one go. The date and the time are the round's; the next round takes the time of the one before
- A task saved as it was is not an edit: nothing changes and no line is written (`Definition::isSameAs()`). So a save that only moved the date or changed the reminders says only that
- A round is open, in progress or waiting, which move freely, or it has ended: done, skipped (a repeating task only) or closed (which also ends a series). There is no undo. A task that has ended can be reopened, which takes away the tick that ended it
- `Model\Repeat` is our own rule with five kinds, each answering one question: its first day after a given day. `Every` remembers the day it counts from, so a series from the 31st comes back to the 31st after February
- The next round: on a schedule, the rule's first day after the later of the round's own date and today, so what was missed is left out. Counted from completion (`Every` only), the day it was done plus the interval. Changing a round's date makes the rule count from the new date; an edit that leaves the rule the same leaves that day alone
- People and tags are on a task as ordered lists of ids. Nobody means anyone. Shared as any, one tick ends the round; shared as all, each person's does, and the last one ends it. A delegated round is one person's alone, whoever the task's people are
- A tick keeps who did it and who ticked it, the moment of the tick and the day it was done, which differ when one ticks for another or afterwards
- A round's steps are the task's list: the next round starts with copies of them, all open. A step's day is kept as days before the round's date on a repeating task, and as the day that was picked on a one-off
- When a task reminds is its `Task\Reminders`: one switch, and then at its due time, some days before, some days after while it is still not done, and on the day a task that takes long should be started
- A reminder (`Model\Reminder`) is one thing a round has to say to its people at one moment. It is worked out from the round as it is and never kept (`Reminder::of()`), so a round that is moved owes other ones
- The rules of a reminder: a day without a time speaks at the house's hour for that (`House::remindsAt()`, 09:00). A waiting round is silent but for the morning of the day it is to be looked at again. A step with a day of its own speaks that morning, to its own person or else the round's. A round that has ended says nothing
- A reminder is for the people of the round, or its delegate; of a round that each has to do, only for those who have not yet. Nobody means everyone who can be reached
- A round remembers up to when it has said its reminders (`reminded_until`), starting at the moment it was made. What it owes (`Task::remindersOwed()`) lies after that, and not more than twelve hours back: one that comes half a day late, after the server was away, is let go
- `NoteReminders` notes that they were sent, with the moment they were worked out for and not the one they left at: what became due in between is still owed
- Every minute `Schedule\SendReminders` sends what the open rounds owe, and then notes it as said. Sent first and noted after: should the note fail, a reminder comes twice, which beats one that never comes
- A reminder goes to every device of each of its people that takes notifications, as a notice in that person's language (`Schedule\Notices`): the task's title, what is the matter, the task to open, and one tag a task, so a later reminder takes the place of an earlier one on the device. One for nobody in particular goes to everyone who signs in
- `just remind` (`tasks:remind`) does the same once, by hand
- A task reminds at the time it is due unless it is told otherwise: the switch starts as on. The editor has the settings (`Form\RemindersDraft`, in `TaskDraft`), and so have `task_add` and `task_edit`; they are saved by `SetReminders`, sent after the task itself
- The editor shows the rest of the settings only while the switch is on, and the day to start only for a task that takes days. Switched off, a task keeps what was set
- Tasks is for someone signed in: every one of its addresses is closed, and its entry in the frame is not shown to anyone else
- `/tasks` is the overview (`Tasks:Components:Overview`, a Live Component): what is to do, grouped by when. `Model\Overview` makes the groups from the open rounds, the day and whose tasks are asked for; each rule sits with the value it is about (`Overview\Kind`, `Row`, `Part`, `Whose`)
- A round is listed once: under "in progress" or "waiting" by its state, and by its day otherwise. A week runs from Monday to Sunday. Overdue is for earlier days: a time that has passed today stays under today, in red
- Under today are also a task that takes long, from the day it should be started, and a waiting round whose day to check it again has come
- A step with a day of its own is a row on that day, for its own person or else its round's; its box ticks the step
- Whose: one's own with what is anyone's, everyone's, or one other person's alone. It is in the address (`?whose=`), like the switch for what was done today (`?done=1`)
- A round that each of its people has to do leaves the list of whoever has done their part, and stays for the others
- What lies further off is a line per month for twelve months and per year beyond, each unfolded by a press
- A box in the overview says who did it by itself (`Overview\Ticking`): whoever ticks, when it is theirs or anyone's; its one person, when it is someone else's alone. When it is several other people's, the row asks first
- The words under a row's title are written by `Overview\Wording`, one small method per mark
- The list is narrowed down by `Model\Filter\Conditions`: words (in the title, the notes and the steps), tags (any of them), states, and when it is due (within some days from today, or between two days). Each one that is set narrows it further, and whose tasks are listed is kept with them
- Without a state everything that has not ended is listed. Done and closed tasks are listed only when their state is asked for, in a group of their own with the latest first; that is the way back to a task that has left the list, to open it again
- The conditions are in the address like whose (`?q=`, `tags=`, `states=`, `within=`, `from=`, `until=`), and `Overview\Finding` reads them from it
- The search field is beside the title on a computer (the key /). On the phone it is put away with the filters until "Search" in the bar at the bottom is pressed, or the list is narrowed down
- A saved filter (`Model\Filter`, table `tasks_filter`) is a name for the conditions of the moment: the household's, or one person's own. It is a chip above the list; pressed, the list is narrowed down as it says, and pressed again it is not. It is never changed, only removed and saved anew
- The overview draws itself again once a minute, when someone comes back to the page, and when another part of the page says `tasks:changed`
- `/tasks?add=1` opens the list with the quick form up, once: the page's script takes the `add` out of the address
- "+" (N on a computer) opens the quick form in a sheet (`Tasks:Components:QuickAdd`): a title, a day and people, starting as today and as whoever writes. It sends its fields with the form and not one by one
- `/tasks/<id>` is one task (`Tasks:Components:TaskView`). Opened by itself it is the overview with the task beside it; asked for by the overview's Turbo Frame (`tasks-task`), it is the task alone, and `/tasks` asked for by the frame is the empty frame that closes it (`OverviewController::template()`)
- A row's title is the link to its task and reaches over the whole row. It carries whose tasks are listed, so the list is the same when that address is opened afresh; the link that closes a task takes the same from the address (`tasks_controller.ts`, which also marks the open task's row and knows the keys)
- An id in an address is asked for as `Requirement::UID_RFC4122`: our ids are not UUIDs of a known version, which `Requirement::UUID` insists on, and the route would then fail to be written in development only
- From 64rem the task is fixed at the right and the list makes room for it; narrower, it lies over the page and slides in. It scrolls as a whole, its head and its two buttons staying in place as glass
- The view always shows the task's latest round: after a repeating task is done, the round that followed
- Done there follows the same rule as a box in the list. With steps still open it asks first, and once every step is ticked the view says so; nothing completes a task by itself
- What is pressed is taken back by pressing it again: a step's box, Start, and one's own part of a round that each has to do
- The view's words come from three classes in `Components/TaskView/`: `Facts`, `Repeats` (the rule in words: "On the second Saturday of the month") and `History` (the log in words, newest first)
- Everything else that can be done with a task is in its menu (`Tasks:Components:TaskMenu`), a sheet that lists what the task's state allows. What needs only a press is done from the list; what asks for something shows its small form in the same sheet (`Components/Menu/`: waiting, done with details, the date, a step). From 64rem the list is drawn as a menu under the task's head
- The page's script opens the menu (`tasks#menu`): it sets what the sheet shows and has it drawn again first, so the list is never an old one. A step's pencil and "Add a step" open it straight at the step's form
- The menu's dialog sits inside its component and is not the component's own element, which is drawn anew each time and would lose that it is open. For the same reason the menu says `tasks:shut` to the page when a press in its list is done, while a form inside the dialog says `sheet:done`
- Each small form is a `Menu\MenuForm`: its DTO is filled from the task when the form is built, it sends one command, says what became of it and tells the list and the view. A copy and a deletion tell the page which task to open in the frame, or none (`tasks:open`)
- A step is changed where it is ticked: its form holds the title, whose it is and its own day, and moves it up or down while it stays open
- Inside another component's tag `this` is that component: a template that needs its own component there sets what it needs in a variable first
- The editor (`Tasks:Components:Editor`) is at `/tasks/new` and `/tasks/<id>/edit` and opens where a task does. It holds everything a task is, its date and time, and when it comes back (`Form\TaskDraft` with `RepeatDraft`), and saves in one go: `EditTask` takes the date along and its handler sets the two in the order in which each fits the other
- The editor is drawn again as its fields change, unlike the small forms: the repeat editor then shows the fields of the chosen kind and the next dates its rule gives. The form holds the fields of every kind, so what is not drawn keeps its value
- A task that has ended keeps the date it ended with: the editor does not ask for one. Steps are not in the editor
- People picked in a form are kept in the order the form lists them, whatever order they were pressed in
- "More" in the short form opens the editor with what the form held, carried in the address (`title`, `day`, `people[]`)
- `/tasks/tags` is the tags' own screen, in the same place: a form per tag (`Tasks:Components:TagForm`) to rename, recolour or remove it, and one for a new tag. The editor has the same form in a sheet, and a tag made there is among its choices at once (`tags:changed`). Two tags can not have one name, whatever its case
- What opens in the task's place is said by `showing` (`templates/task.html.twig`): a task, the editor for it or for a new one, or the tags
- Notes are Markdown, drawn by `markdown_to_html` with the rules in `config/packages/twig.php`: HTML typed into a note is shown as text, and a link leads only where a web address can
- The list and the open task tell each other of a change with `tasks:changed`, each naming the other, so neither draws itself twice
- `just tasks-sample` fills a development database that has no open task with tasks of every kind; the command behind it exists in development only

## Training
- The module has the season page, which only shows the plan, and the tools a program changes it with (`Mcp/`). Garmin is copied and never written to
- Until the move from the old training platform is done, `training:import <account> <folder>` takes an athlete over from its files, all or nothing; with `--replace` it does so anew. It leaves the planning rules alone. It is `Infrastructure\Import\` and `Console\Import`, and is taken out afterwards
- JSON from outside is read by `Infrastructure\Fields`, which takes an object's fields one by one and fails on one that is left: a shape of PSL drops what it does not know without a word
- `/training` is the latest season and `/training/<name>` one of them, for its athlete only: anyone else gets a 404 and has no entry in the frame. `?today=2027-03-01` shows it as on another day, and every link of the page carries that along (`Controller\Asked`)
- The calendar is FullCalendar, without its Vue part. `assets/training/calendar.ts` holds the library and is loaded by `calendar_controller.ts` only where there is a calendar. It lays out what `/training/<season>/calendar` sends: the items between two days, each drawn by the server (`Calendar\Items`)
- A wide screen has two weeks, the month and the month as a list; a phone has the week as a list and the month, in icons alone
- A session is a link to its own address, which the page's script opens in a sheet (`training_controller.ts`, the Turbo Frame `training-shown`). Opened by itself, the address is the season with that session over it. An activity nobody planned has one too, by Garmin's id
- The page is made of blocks, each a Twig component that is handed the season as it stands (`Components\`, with `:overview`): the head, races to sign up for, the numbers, wellness, the calendar, the hours of each week, the shares of the sports, the races, the timeline and the calculator. What a block works out is in its class
- The two charts are Unovis, in `assets/training/charts.ts`, loaded only where there is one. The server hands them their numbers and each week's tip as HTML. Pressing a week says `volume:week`, and the calendar goes there
- The calculator's courses are drawn by the server, one table each; the script (`calculator_controller.ts`, the sums in `assets/training/race.ts`) shows the chosen one and reckons. What is typed in goes nowhere
- Garmin fills a day little by little, so each value of wellness is the newest there is, with its day when that is an earlier one. Garmin's words for a value are translated by `Words\GarminWords`, and `Words\Tone` says which are good news
- Sports are coloured as in Garmin: swimming blue, cycling green, running red; strength is amber and the rest slate (`Words\Signs`). Filled is done, tinted has a workout, a dashed line is a draft
- What Garmin names by a key is put into words by `Words\Steps`; what it has no word for, as an exercise, stays in Garmin's English
- An athlete (`Model\Athlete`) is a person of the house and is known by that person's id, which is also how everything else names them. It holds every threshold that was measured, of which the latest per metric holds, and the zones
- A season (`Model\Season`) is an athlete's plan: goals, constraints, phases, a target per week, batches, and its log. Each of these lists but the log is one JSON column and is replaced as a whole. Its sessions and races are aggregates of their own, which name it by its id
- The rules an athlete is planned for by are a text of their own in the database (`Model\Rules`, table `training_rules`), written for whoever plans and held by nothing. Every change is another version with its reason, and none is ever changed; one that was not written from the newest is refused
- A model refuses only what can not be true (`Model\Impossible`): an end before its start, a week that does not start on a Monday, two phases or two batches on one day. Whether a plan is wise is not its business: the athlete overrules the rules of training at times
- A session has a place among those of its day (`position`), since a day can have two of one sport and Garmin's activities are matched to them in that order
- A session is done by a workout in Garmin or one in Zwift, never both; without one it is a draft. What is said of it by hand is that it was done or that it was skipped, never both, and only where Garmin does not know
- How a season stands on a day is `Model\Overview`, worked out from the plan and Garmin's activities each time and never kept: its entries, its weeks, what they come to, what is due and the next race
- An activity is a session's when day and sport are the same, the first of the day's sessions with the earliest activity (`Overview\Matching`). What was said of a session by hand goes before that, and takes the activity it names. An activity nobody planned is an entry of its own, unless it is no training (mobility, other)
- A season without a start or an end of its own runs from its first session, activity or race to its last race
- `Model\Garmin\` is what is copied from Garmin and never changed here, only taken over anew: activities and workouts under Garmin's own ids, a day's wellness and weight under the athlete and the day. A workout that is gone from Garmin keeps its last copy and the day it was first missed
- A JSON column's type extends `Infrastructure\Doctrine\JsonType` and says only how its values are written and read

## The way to Garmin
- Garmin has no interface for a house like this one, so it is asked through a Garmin server others keep (`garmin_mcp`, a server of the Model Context Protocol), in a container of its own (`garmin/`)
- Such a server knows one login. So before it stands a small service of ours in Python (`garmin/lares_garmin`), which logs a person in and runs one server for each. `main.py` says at its top what it can be asked. Everything else belongs in PHP
- The service asks nobody who they are: in production only Lares is on its network. It keeps nothing on disk
- A person's login is Lares's to keep. It goes along with every question (`X-Garmin-Login`), and an answer that carries that header brings a renewed one, which has to be kept at once: Garmin takes the old one no more
- Whoever asks Garmin something asks `Garmin\Account`: it opens the person's login, asks through `Garmin\Service` (the container, `Infrastructure\Garmin\Container`), keeps a renewed login at once and marks one that ended. An ended login is not asked with again. It is never asked inside a command's handler, whose transaction would wait for Garmin
- The login is kept in `training_garmin`, in a column of the type `encrypted_text`. One that can not be read, being encrypted with another key, counts as ended: its person connects Garmin again
- A person connects their Garmin in their settings, athlete or not: email, password, and the code when Garmin asks for one. These are plain forms in a Turbo Frame and no live component, which would carry the password back into the page. The profiler leaves their addresses out for the same reason
- An athlete's Garmin is copied by `Garmin\Syncing` in four parts (`Model\Garmin\Part`): wellness, weight, workouts, activities. A part asks Garmin first and then sends one command with everything it said, so it is copied whole or not at all, and no transaction waits. How each stands is kept (`Model\Garmin\Sync`), for the page to say
- What is asked for: the days of wellness since the last there is, yesterday always among them; weight of 90 days; activities from two weeks before the last one, where one that is gone from Garmin goes here too; and only the workouts that sessions are done by, again as long as the session is not two weeks past
- It is copied at 08:30 and 23:00 on the house's clocks (`Model\Garmin\Timetable`, `Schedule\SyncGarmin`), what failed again after half an hour, and when the button on the season's page is pressed (`sync_controller.ts`, one request a part). `just garmin-sync` does it by hand
- `Garmin\Source` is what is read of Garmin, as models. The answers of the server's tools are read by the `*Answers` classes beside its implementation: a sentence that starts with "No" is nothing, another sentence is trouble, and JSON of another shape is `not_understood`, with the reason in the log. They were compared with the copies of the old training platform, value by value
- A multisport activity comes without its legs: the server does not name them. Until it does, the sessions of a race are said to be done by hand
- Without `GARMIN_URL`, as when the container is not there, nothing about Garmin is shown. The tests have a stand-in (`StandInGarmin`)
- `login_ended` is said only when Garmin refuses to renew the login; Garmin being away is `unreachable`, and then the login may well be good
- Tools that read or write a file by its path are blocked (`servers.BLOCKED`), since the path would be one in the container, and so are those that delete an activity or a weigh-in, which can not be made again. Tests read the server's own list of tools and fail when an update brings another of either kind
- A program reaches a person's Garmin at `/mcp/garmin` (`Controller\Garmin\ProgramController`), with that person's token, athlete or not. This is no server of the bundle's: what is asked and answered is passed on as it is, by `Garmin\Account::pass()`, so an update of the Garmin server needs nothing here. The server marks its own tools as reading or destroying
- The one thing that is changed is the first answer, to which `Garmin\Greeting` adds how to work: read the planning rules first, ask before every write, delete only on a yes. The Garmin server says nothing of the kind
- What goes wrong on the way is answered as an error of the protocol, in words for the program's person
- The Garmin server is held at one commit in `garmin/requirements.in`; `just garmin-lock` locks what is asked for there. Its tests ask Garmin nothing

## What programs ask
- A program reaches Lares over the Model Context Protocol, through `symfony/mcp-bundle` over `mcp/sdk`. Both are young: the bundle is taken at `dev-main` until it has a stable release, and the lock file holds the commit that was tried
- A module with tools has a server of its own, at `/mcp/<module>`: Tasks is at `/mcp/tasks`. So a program that connects is told the rules of that module and offered its tools, and nothing of another's. `/mcp` itself is no address. `/mcp/garmin` is the one that is not a module's ("The way to Garmin")
- `tests/Tasks/Mcp/ServerTest` says what the server is to a program that connects, and fails when an update of either changes it. `debug:mcp` lists what the server offers
- Everything under `/mcp` is behind the `programs` firewall: every request carries a person's access token, and what a tool does, that person did. A token is a person's and not a module's: the one opens every server
- Nothing is kept between two requests (`session.store: none`), so a deploy cuts no program off. What needs a session of the protocol (asking the program something, subscriptions) is not used
- A server is set up in `config/packages/mcp.php`, under its module's name: its address, the namespace whose tools it offers (`registry`), and its instructions, which every program is sent when it connects. They are the rules of use: how the house wants its tasks written, and how to work with them
- A tool is a `final readonly` class with `#[McpTool]` and `__invoke`, in a module's `Mcp/` folder. Its arguments, their defaults and their lines in the doc comment are what a program is told about it; it answers with an array
- People and tags go in and come out by name, whatever case, and "me" is whoever the token acts as (`Mcp\Names`; `Mcp\Book` holds the names of the moment for an answer that names many). A day is written `2026-12-24` and a time `18:00`, as the house's clocks show them. Tasks and steps are named by their ids
- What a program got wrong is answered with a `ToolCallException` that says what was expected, with the names there are when it was a name (`Mcp\Given` reads ids, days, times and states). Any other exception reaches the program as a failure without its text
- A task is written out by `Mcp\Written`: whole, or as a line of a list with nothing empty in it. The words in it (how it repeats, its history) are English, whatever language its person reads Lares in
- A tool's class is named as the tool is: `task_add` is `Mcp\TaskAdd`
- A tool that only reads says so (`readOnlyHint`). `ServerTest` lists every tool with which of the three it is
- Tasks reads with `house` (today, who the program acts as, the people, the tags), `tasks_list` (the overview's own model with its conditions) and `task_get`
- It changes a task with `task_add` (with its steps), `task_edit`, `task_done`, `task_move` (started, put back, waiting, skipped, closed, reopened, a part taken back), `task_delegate` and `task_copy`
- A task's steps have `step_add`, `step_change` (its title, whose it is, its day, its place among the steps, and its tick) and `step_remove`; the tags have `tag_add`, `tag_change` and `tag_remove`
- `task_delete`, `step_remove` and `tag_remove` destroy something and say so (`destructiveHint`), so a program asks its person first. Every other tool that changes something says that it destroys nothing: left unsaid, the protocol takes a tool for destructive
- Deleting is possible and discouraged, three times over: the instructions say to close a task instead, the tool's own description says when it is right, and a task or a step is deleted only when its title is given along with its id and the two are the same one's
- A tool that changes a task does what the screen's form does: it fills the form's own DTO (`Mcp\Drafting`), has the validator check it, sends the command the DTO makes, and answers with the task as it is stored (`Mcp\Changes`). So a rule of a form holds for a program without being written twice, and what a field holds wrong is said field by field
- What the task itself refuses (`Task\Refused`) is said to the program in the task's words
- Everything is read and checked before the first command is sent, a new task's steps included: each command is a transaction of its own, and a slip in the last step would leave half a task
- In `task_edit` what is left out stays as it is, and what is given empty is taken away: an empty text for the day, the time or the notes, an empty list for the people or the tags, the kind `none` for the rule
- A new task is the program's own person's unless it names others; an empty list makes it anyone's. It has no date unless one is given
- `task_done` without a name follows the rule of a box in the list (`Ticking::doer`), and asks who did it when the task is several other people's
- An argument that is an object, or a list of them, has its schema spelled out with `#[Schema]` (`Drafting::REPEAT`, `Drafting::STEP`): from a doc comment the SDK takes the type and the description, not an object's fields. The SDK checks what a program sends against the schema before the tool runs
- Training is at `/mcp/training`. Every tool works on the training of whoever the token acts as (`Mcp\Training`): nobody is named, and another one's id is answered as one that does not exist. The latest season is meant unless a tool is given another's name
- Training reads with `planning_rules`, `season_get`, `sessions_list`, `session_get`, `health_list` and `log_list`. It changes with `sessions_save`, `season_start`, `season_edit`, `weeks_save`, `batches_save`, `race_add`, `race_edit`, `log_add`, `threshold_add`, `zones_set`, `planning_rules_save` and `garmin_sync`, and takes away with `sessions_remove` and `race_remove`
- What Training's instructions say is how the tools are used; how an athlete wants to be planned for is in their planning rules
- One call of a tool of Training is one command, so it is saved whole or not at all, however many sessions are in it
- The objects Training's tools take are described in `Mcp\Shapes`, and a field that is not in there is refused. `Mcp\Given` reads them: what is left out stays, and null or an empty text takes it away. What is read has the same field names, so it can be given back
- Weeks are known by their Monday and batches by their name, and those not named stay; goals, phases and each list of the constraints are given whole
- A session is taken away only by its id, day and title together, so its title is always told as it is stored, an empty one too
- The tools are tried over their server's address as a program uses them: a token, and one JSON-RPC message a request (`tests/Core/Mcp/Program`)
- Beyond the tests the server is tried with the protocol's own TypeScript client against the production image, as the screens are with a real browser

## By the clock
- What Lares does by itself at set times is Symfony's scheduler: a job is a service with `#[AsPeriodicTask]`, in a module's `Schedule/` folder, and `debug:scheduler` lists them. Tasks has one, which sends the reminders that are due, every minute
- In production the jobs are run by a second service beside the app, `worker` in `compose.prod.yaml`: the same image, running `messenger:consume scheduler_default --bus=schedule.bus`. It ends itself after an hour, or once it has grown, and is started again
- The worker hands a job to `schedule.bus`, which has no transaction around what it handles: a job talks to the world outside, and would keep the database to itself meanwhile. The commands a job sends go through the command bus as always, each in a transaction of its own
- A job must stand being run late, twice or not at all for a while: the worker is away during a deploy, and after a restart. So it works from what the models say is owed, not from having been called at a certain minute
- In development no worker runs: a job has a console command of its own to run it once (`just remind`)
- Beyond the tests the worker is tried against the production image: a task that is due two minutes on reminds a real browser by itself

## Notifications
- Lares sends its notifications itself, by Web Push (`minishlink/web-push`): a notice is encrypted for the one browser it goes to, signed with Lares's own pair of keys, and posted to the address that browser has at its maker's push service. The service sees who sends, and nothing of what
- The pair of keys and a contact for the push services are in `.env` (`PUSH_PUBLIC_KEY`, `PUSH_PRIVATE_KEY`, `PUSH_CONTACT`); `lares-console lares:push:keys` makes a pair. Without all three nothing about notifications is shown or sent. With another pair, every browser has to allow them anew
- `Core\Notification` is what the rest of the app uses: a `Notice` (a title, a text, the screen a press opens, a tag under which a later one replaces an earlier), the `Sender` that takes one to a browser and says what became of it (`Outcome`), and the `Notifier`, which sends to a device and has it take none from then on when its browser is no longer known. `Infrastructure\Notification\WebPush` is the sender
- Where a browser takes notifications (`Device\Subscription`) is kept with its remembered device and goes with it. Its address has to be at one of the browser makers' domains: Lares posts there, so it posts to nobody else, whatever a page claims. Domains and not single machines, since a maker moves its service to another name without notice
- A screen whose notices would otherwise go nowhere says so in one line at its top (`Core:Components:NotificationsHint`, as Tasks has): only on a device that takes none yet, with the way to the settings. It can be put away for good on that device, which the browser remembers (`hint_controller.ts`)
- A device is asked in `/user/settings`, in "Notifications on this device" (`push_controller.ts`): a button to allow them, one to send a test, one to stop. Which of these shows is the browser's to say, so the page shows none until its script has asked; and when the browser and Lares disagree on whether the device takes them, Lares is told what the browser says
- A browser's first subscription can take a while, when it has to make itself known to its push service: the card is busy until it has answered
- A notice goes to one device (`Notifier::toDevice()`, as the test from the settings does) or to every device of a person that takes them (`toPerson()`, as a task's reminder does)
- The tests send to a stand-in that keeps what it is handed (`StandInSender`). The real sender is tried against a made-up push service, with the real encryption
- Beyond the tests it is tried in a real browser against the production image: the test notice goes out through the browser maker's real push service and comes back to the worker

## The frame
- Every screen extends `@Core/frame.html.twig` and fills its `content` block. The frame is a black rail that floats at the left on a computer; on the phone it is a bar, with the modules in a menu behind its button
- Its look is in `assets/styles/frame.css`. It sets two sizes, `--frame-rail` and `--frame-bar`, of which one is always zero: a screen reads them to reach under the frame, as Home does with its picture
- The phone bar's glass is a layer of its own under what the bar holds (`.frame-bar::before`). A screen that wants the bar clear fades that layer out; it never switches the blur off, which flickers. The frame marks the page as scrolled past 12 pixels and as back at the top under 2, so a page resting at one mark does not switch back and forth
- Where you are is the one orange thing in it
- An entry is listed for someone signed in only, unless it says it is open (`Entry::$open`), as Home's does: an open entry needs an open screen
- On the phone a module's own actions sit in a bar at the bottom: a `nav` of the class `frame-foot` in the frame's `foot` block, with up to three places and the middle one, orange, for its main action. `--frame-foot` is its height and zero without one
- The frame holds the one message (`.message`): anything on the page says what just happened by sending `message:show` with a text, and a Live Component does so with `dispatchBrowserEvent`. It may carry one link (`href`, `label`, and the Turbo Frame it opens in). It goes by itself after a few seconds
- A sheet (`Core:Components:Sheet`) is what comes up to ask for something: a dialog, from the bottom on the phone and a small window on a computer. A field that asks for the focus gets it also when it is drawn into a sheet that is already open. Any button in the frame opens it with `frame#sheet` and its id; from inside, `sheet:close` closes it and `sheet:done` also puts its form back
- At the foot of the rail and of the phone's menu is the person's corner (`Core:Components:Account`): the way in for someone not signed in, the name and the way out for someone who is. Without a provider it shows nothing
- An address that does not exist, a refusal and a failure are Lares's own pages, inside the frame and in the reader's language: one template, `src/Core/templates/error/Exception/error.html.twig`, which Symfony finds because that folder is also registered under Twig's own name. In development an error still shows Symfony's page with the trace; `/_error/404`, `/_error/403` and `/_error/500` show ours there

## The installed app
- Lares can be installed on a phone: `public/manifest.json` gives it its name, its icons and black for the phone's bar, and opens it on Home without the browser's bars. The base template links it
- The icons are made from the drawings in `assets/install/` by `just install-icons` and committed in `public/`; the one with room around it is for a launcher that cuts its icons round
- A press and hold on the installed app's icon offers two shortcuts, named in the manifest in English for everyone: "Add a task", which opens Tasks with the short form up (`/tasks?add=1`), and "Tasks"
- `public/sw.js` is the installed app's worker, in plain JavaScript because a worker is served from the root under a name that never changes. It is type-checked, linted and formatted with the rest
- The worker has two jobs. A page that can not be fetched, or does not answer within 8 seconds, is answered with the "not at home" page it kept beforehand. And it shows the notifications Lares sends, and opens the screen one is about when it is pressed
- It keeps no other page and no data, and it leaves alone every request that is not the opening of a page, a form that is sent included
- The "not at home" page is `/offline`, open to anyone and complete in itself: no stylesheet, script, font or picture from the server, since none can be fetched when it is shown. It carries all three languages and shows the one of the last page of Lares that was open on that device (`assets/install.ts` notes it), or the browser's
- The worker is registered in production only. It is tried in a real browser against the production image
- The manifest, the icons and the worker are plain files, which the web server in front hands out without asking the app: they need no route and no line in `access_control`

## Home
- Home is the one screen that is drawn like today's start page: big glass tiles on the picture, each glowing in its service's own colour, with a band of light passing over them. Its effects are in `assets/styles/home.css`
- On Home the picture runs on under the frame, which is glass there: the rail clear where the picture is, the phone's bar clear until the page scrolls
- The tiles are rows of `home_tile`, in two sections with a position each; the first ten across both get the keys 1 to 9 and 0
- A tile is a box with two links, since one link can not hold another: its main link reaches over the whole tile, and the new-tab link lies on top in the top corner. The dot stands before the name and the key after it, at the tile's right edge, all three on one line inside the main link. The name's size is the one at which the longest name still has room beside its key; on a tile too narrow for both, the key is not drawn, and still works
- One gap, `--gap`, lies between everything that is stacked or side by side on Home, and the two groups of tiles have no headings: their names are for a screen reader
- On a computer the clock, the status and the tiles sit at the bottom of the window and the picture has everything above them. On a phone the picture has the top, as much of it as leaves the first six tiles on screen
- A tile's icon is in `home_icon`, kept under the hash of its content and served from `/home/icon/<hash>`, which a browser may keep for good
- Until there is a settings screen, a tile is added or changed by a migration; `migrations/tiles/` holds the icons the first one filled in
- A photo of the day is laid over Home's own picture after the page has drawn: the family library's "on this day", or landscapes when the day has none. `photo_controller.ts` asks `/home/photo/next` and fades the photo in; the key N and the button show another
- A photo can be opened whole, on black over everything: by its second button or the key F, in the browser's own full screen where it has one and filling the window where it has none. It is the picture Home already shows, not a larger one. Esc, F, its own button or a press beside the photo close it
- In the viewer the photo is zoomed by hand (`zoom_controller.ts`), since a browser's own pinch zoom is off in full screen: two fingers pinch it up to four times its size, one finger moves it while it is larger, a double tap zooms in and out. Another photo, or closing, puts it back
- Home's keys: 1 to 9 and 0 open a tile, with Shift in a new tab; N shows another photo; F opens the photo whole and closes it; Esc closes it. The line under the tiles names them, the photo's only once there is a photo. No key does anything while typing in a field, and the digits do nothing while a menu or the photo lies over the tiles
- Today's photos are kept for an hour and a failure for a minute, and only one of today's is served through `/home/photo/<id>`. Without `IMMICH_URL` and `IMMICH_API_KEY`, as in the tests, the library is never asked
- The photos are the family's: only someone signed in gets one. For everyone else the page does not ask, and the two photo addresses are closed like any address that is not listed as open
- No photo is not an error: the page keeps its own picture
- A tile is matched to a check of the monitoring by the check's name, kept on the tile; a tile without one shows no dot. `Model\Board` turns the last results into a state per tile: up, down, or unknown when the monitoring does not answer or does not know the check
- Home's words and tiles are one Live Component, `Home:Components:Board`, drawn again every 30 seconds. What a script keeps going inside it (the photo's caption, the clock) carries `data-live-ignore`
- Without `GATUS_URL`, as in the tests, the monitoring is never asked and every state is unknown
- The language is the browser's (English, Romanian, German; anything else gets English), unless someone signed in has chosen one
- The date and the time are drawn on the server and kept going by a script, both asking the same locale for the same parts, so the words do not change when the script takes over
