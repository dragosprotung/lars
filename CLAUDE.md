# Lares

The house app of the Protung family: one Symfony app made of modules, at `start.home.protung.de`
(home and VPN only). What surrounds it in production (the web server in front, the monitoring check, the
backup) is kept in the infrastructure repository, not here.

## Stack
- PHP 8.6, Symfony 8.2 without Flex: config is PHP in `config/` (`App::config([...])`), and whatever can be an attribute is one
- Doctrine ORM on SQLite, one file in `data/` (`var/` holds only caches and can be deleted); WAL, foreign keys and the busy timeout are set on every connect (`Core\Doctrine\SqlitePragmas`)
- Twig components, Turbo, Stimulus and Live Components, built by Vite with TypeScript through `pentatrion/vite-bundle`
- Tailwind 4 with the shadcn kit of Symfony UX Toolkit, Lucide icons
- PSL. Mago formats, lints, analyzes and guards the PHP; Oxlint and Oxfmt the TypeScript; Twig-CS-Fixer and Mago the Twig; PHPUnit tests

## Working here
- Nothing runs on the host: PHP, Composer, Node and the tests run in containers, through `just` recipes (`just` lists them)
- Add a recipe for anything that is run more than once
- `just check` is green before a commit: any finding of any tool fails it. `just fix` applies what the tools can fix
- Every tool keeps its config in `tools/<Tool>/` (`Mago`, `TwigCS`, `Oxlint`, `Oxfmt`), and the recipes pass it; only `phpunit.xml.dist` and `tsconfig.json` sit in the root
- Development is `https://lares.local`: no published ports, Caddy on `10.114.0.2`, Vite reached through Caddy
- `compose.yaml` is development and `compose.prod.yaml` is production, with one `Dockerfile` for both. Its `app` stage copies an explicit list: a new top-level folder the app needs at runtime is added there
- Deploys and everything on a host are Dragos's: give him the steps
- Plans and working notes are kept in `notes/`, which git ignores

## Comments
- Comment only what the code cannot say: a workaround, an ordering constraint, something that looks wrong but is not. Prefer none; when one is needed, a line or two
- Break comment lines on whole sentences: each line ends on a complete sentence. When one does not fit, break at a natural pause (a semicolon, a colon); a line that runs long beats one cut mid-clause
- These two rules are for writing comments, not for rewriting them: a hand-written comment changes only when it is wrong
- Code, config and comments never name a server or another project, since those change and the text goes stale: say "production", "the server", "the web server in front"
- `config/bundles.php` lists the bundles by full class name, without imports

## Modules
- One namespace per module under `Lares\`: `Core`, `Home`
- A module holds all its files: `src/<Module>/{Controller,Components,Entity,templates,translations}`
- A module depends on `Core`, never on another module, and `Core` on none: `mago guard` fails otherwise
- A new module adds its block to `[guard]` in `tools/Mago/mago.toml`, its Twig namespace in `config/packages/twig.php` and its translations folder in `config/packages/framework.php`. Routes need nothing: every service with a `#[Route]` is found
- What the app does lives in actions that the controllers call; controllers hold no logic of their own

## UI
- The Toolkit's components are in `src/Core/Toolkit/`, pulled and never edited: `just toolkit-add <recipe>`, and `just toolkit-pull` after each `symfony/ux-toolkit` update. Use them as `<twig:Core:Toolkit:Button />` and adjust them from the caller with `class="…"`
- Our own components sit next to their class: `<twig:Home:Components:ServerClock />`
- The look is the tokens in `assets/styles/app.css` (`:root` and `.dark`), never a change to a component
- The look is orange, black and white. `primary` is black and does the work: buttons, rules, the frame around the app. `brand` is the orange and only a signal: the one main action of a screen, a tick, where you are. Text on `brand` is white and large; its contrast is too low for small text
- `good`, `bad` and `warn` (green, red, amber) only ever mean up, down or overdue, and soon. No colour comes from the daily photo
- Geist is the text face, Bricolage Grotesque the one for headings (`font-heading`), Geist Mono the one for dates and counts (`font-mono tabular-nums`); all three are bundled from their packages
- Glass (`glass`, `glass-ink`) is for what floats over the content and lets it show through: a bar, a sheet, a menu, a message. Nothing that sits in the page itself is glass
- Dark follows the device
- Tailwind reads only `src/` and the controllers under `assets/`: a class exists once a file there uses it
- Icons are Lucide SVG files in `assets/icons/`, with Iconify off: `just icon-add lucide:<name>`, `just icon-remove lucide:<name>`. `VendoredIconsTest` fails on an icon that is used but missing, or present but unused
- Nothing is loaded from a CDN, fonts included
- Every text goes through the translator by key, in English, Romanian and German: one `messages+intl-icu.<locale>.yaml` per module and language, every key starting with the module's name (`home.placeholder.intro`). `TranslationFilesTest` holds both
- Dates are `DD.MM.YYYY` with 24-hour times, and weeks start on Monday
- `Home\Components\ServerClock` and `device_time_controller.ts` are a placeholder that proves Live Components and Stimulus; they go when Home has its real page
