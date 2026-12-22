# Lares

The house app of the Protung family: one Symfony app made of modules, at `start.home.protung.de` (home and VPN only).

## What you need

- Linux with Docker and Compose, and `just`
- One line in `/etc/hosts`: `10.114.0.2 lares.local`

Nothing else is installed on the machine: PHP, Composer, Node and the tests run in containers.

## First run

1. `just setup` builds the dev image, installs the PHP and npm packages and creates the database
2. `just dev` starts the app with hot reload at https://lares.local
3. For real photos on Home, put `IMMICH_URL` and `IMMICH_API_KEY` into a `.env` in this folder (git ignores it) and run `just dev` again. Without them Home shows its own picture
4. For real status dots, add `GATUS_URL` there, if the monitoring can be reached from this machine. Without it no service's state is known
5. For signing in, add `OIDC_ISSUER` (the provider's address without `/.well-known/openid-configuration`), `OIDC_CLIENT_ID` and `OIDC_CLIENT_SECRET` there, from an application made at the provider with the redirect address `https://lares.local/sign-in/back`. Without them `/sign-in` says that there is no sign-in

The certificate is self-signed (`docker/caddy/cert/`), so the browser asks once.

## Recipes

`just` lists them all.

| Recipe | Does |
|---|---|
| `setup` | Builds the dev image, installs the PHP and npm packages, creates the database |
| `dev`, `down`, `logs`, `status` | The dev containers |
| `composer`, `npm`, `console` | Each with arguments, in its container |
| `sh` | A shell in the `php` container |
| `migrate`, `migration` | Apply the migrations; write one for what changed in the mapping |
| `check` | Everything that has to be green before a commit |
| `check-php`, `check-twig`, `check-assets`, `check-compose`, `test` | The parts of `check` |
| `fix` | What the tools can fix themselves |
| `build` | The production image |
| `deploy` | Ships the committed repo to the server, builds the image there and restarts the app |
| `server <arguments>` | Docker Compose on the server: `just server ps`, `just server logs -f app` |
| `toolkit-add <recipe>`, `toolkit-pull` | Install a shadcn recipe, or replace all with upstream's |
| `icon-add <name>`, `icon-remove <name>` | Lucide icons in the repo, e.g. `lucide:house` |
| `outdated` | What is behind upstream |

## Where things live

| Path | Holds |
|---|---|
| `src/<Module>/` | A module: its model, commands and projections (`Model/`, `Command/`, `Projection/`, with `Infrastructure/` for what is concrete) and its screens (`Controller/`, `Components/`, `templates/`, `translations/`) |
| `config/mapping/orm/` | How each model is stored, in XML, per module |
| `migrations/` | The database's history; `tiles/` holds the icons the first migration filled in |
| `src/Core/Toolkit/` | The shadcn kit's Twig components, pulled, never edited |
| `assets/` | The front end: `app.ts`, our Stimulus controllers, `styles/app.css` with the tokens |
| `assets/icons/lucide/` | Every icon the app renders |
| `assets/toolkit/controllers/` | The kit's Stimulus controllers, pulled. The folder appears with the first recipe that brings one |
| `config/` | PHP config; `reference.php` is written by Symfony |
| `tools/` | One folder per tool with its config: `Mago`, `TwigCS`, `Oxlint`, `Oxfmt`; and `UXToolkit` with the script behind `just toolkit-add` |
| `docker/` | The dev Caddy and its certificate, the production `php.ini` and entrypoint |
| `compose.yaml` | Development |
| `compose.prod.yaml` | Production |
| `data/` | The SQLite file of development, ignored by git |
| `notes/` | Plans and working notes, ignored by git |

## How development is wired

- No port is published. The project has the network `10.114.0.0/24`; Caddy sits on `10.114.0.2` and the other containers get addresses from the upper half.
- Caddy speaks FastCGI to php-fpm and passes `/build/*` to Vite, so the browser sees one origin, hot reload included.
- SQLite is one file, `data/lares.sqlite`. `var/` holds only caches and can be deleted at any time.

## A new UI component or icon

- A kit component: `just toolkit-add dialog`, then use it as `<twig:Core:Toolkit:Dialog>`. Change its look from the caller with `class="…"`.
- An icon: `just icon-add lucide:calendar`, then `<twig:ux:icon name="lucide:calendar" />`. A test fails on an icon that is used but not in the repo, or in the repo but not used.

## The monthly upgrade

1. `just outdated`
2. `just composer update` and `just npm update`
3. `just toolkit-pull` when `symfony/ux-toolkit` moved, then read `git diff src/Core/Toolkit assets/toolkit`
4. `just check`, then `just build`

## Production

`compose.prod.yaml` runs the `app` stage of the `Dockerfile`: php-fpm on `127.0.0.1:9001`, behind a web server that speaks FastCGI to it and serves the static files. The keys it needs are in `.env.dist`.

### On the server

One folder, `/srv/lares` unless `DEPLOY_DIR` says otherwise:

| Path | Holds | Changed by |
|---|---|---|
| `code/` | The repo as it was deployed | Every deploy, which replaces it |
| `.env` | The values of the keys in `.env.dist` | You, by hand |
| `data/` | The SQLite file; `snapshots/` with the copies taken before the last five deploys; `backup/` with the one copy the nightly backup packs | The app |
| `public/` | The static files, which the web server in front serves | The container, which refills it from its image on every start |

### A deploy

`just deploy` needs to know the server. The repo names none, so its SSH host is in `.env.deploy`, which git ignores: copy `.env.deploy.dist` and fill it in.

1. It refuses to run with uncommitted or untracked files: what ships is what is committed.
2. It copies the repo to `code/` with rsync, leaving out what git ignores.
3. On the server it builds the image, pulling newer base images.
4. It copies the database into `data/snapshots/`, named by date and time, and keeps the newest five. If the copy fails, the deploy stops here and the app keeps running as it was. A first deploy has no database and skips this.
5. It starts the container, which applies the migrations before php-fpm comes up.

`just server logs app` shows whether it came up. There is no health check in the container: a broken start shows in the monitoring.

### Going back

Check out the commit that worked and run `just deploy` again. That undoes code, not data: a migration that changed the database is not reversed by it.

When the data has to go back too, to how it was before a deploy:

1. `just server stop app`
2. On the server, in `/srv/lares/data`: remove `lares.sqlite-wal` and `lares.sqlite-shm` if they are there, and copy the right file from `snapshots/` over `lares.sqlite`. The copies are named by date and time, and the one to take is the last from before the deploy that went wrong.
3. Check out the commit from before that deploy and run `just deploy`.

### The copies of the database

`bin/console lares:database:copy` copies the database into one file with SQLite's own `VACUUM INTO`, whole and consistent while the app goes on writing. In the production container it is run as `lares-console lares:database:copy …`, which runs any console command as the app's own user: the database's files are that user's, and one written by root beside them could lock the app out.

- Before a deploy: `--dated=<folder> --keep=5`, described above.
- For the nightly backup: `lares:database:copy <file>` writes one fixed file, replacing the one before only once the new one is whole. The app's container carries two labels for the server's backup container, which runs that command right before it packs `data/backup/` into its archive. The app is not stopped for it.

To put a nightly copy back: the same three steps, with the file from the archive in place of one from `snapshots/`.
