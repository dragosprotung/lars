# Project commands. Everything runs in containers (see compose.yaml).

set shell := ["bash", "-euo", "pipefail", "-c"]

# Where to deploy to, kept out of git (see .env.deploy.dist)
set dotenv-filename := ".env.deploy"
set dotenv-load := true

# Containers that write into the repo run as your user
export HOST_UID := `id -u`
export HOST_GID := `id -g`

php := "docker compose run --rm php"
node := "docker compose run --rm node"
garmin := "docker compose run --rm garmin"

# Draws an SVG from its input as a square PNG of the given size on its output, in a container that is thrown away.
rasterize := "docker run --rm -i alpine:3 sh -c 'apk add --quiet --no-cache rsvg-convert >&2 && rsvg-convert --width \"$0\" --height \"$0\" /dev/stdin'"
url := "https://lares.local"

# Every tool keeps its config in tools/<Tool>/
mago := "vendor/bin/mago --config tools/Mago/mago.toml"
twig_cs := "vendor/bin/twig-cs-fixer lint --config=tools/TwigCS/twig-cs.php"

# Where `just deploy` ships to: an SSH host, and the folder there that holds code/, data/, public/ and .env.
# The host comes from .env.deploy, which git ignores: the repo names no server.
deploy_host := env("DEPLOY_HOST", "")
deploy_dir := env("DEPLOY_DIR", "/srv/lares")

# How many copies of the database, one taken before each deploy, stay on the server.
deploy_copies := "5"

# On the server the secrets sit beside the code, so every Compose call names both files.
server_compose := "docker compose -f compose.prod.yaml --env-file ../.env"
rsync_flags := "-a --delete --delete-after --exclude=/.git --exclude=/.idea --exclude=/.claude --filter=':- .gitignore'"

# List recipes
[private]
default:
    @just --list --unsorted

# First-time setup: build the dev image, install the PHP and npm packages, create the database
[group('dev')]
setup:
    docker compose build php garmin
    {{ php }} composer install
    {{ node }} npm install
    just migrate

# Start the app with hot reload (needs `10.114.0.2 lares.local` in /etc/hosts)
[group('dev')]
dev:
    docker compose up -d
    @echo "Lares: {{ url }}"

# Stop all containers
[group('dev')]
down:
    docker compose down

# Follow the containers' logs
[group('dev')]
logs *services:
    docker compose logs -f {{ services }}

# Show container status
[group('dev')]
status:
    docker compose ps -a

# Run Composer, e.g. `just composer require symfony/form`
[group('dev')]
composer *args:
    {{ php }} composer {{ args }}

# Run npm, e.g. `just npm install -D some-package`
[group('dev')]
npm *args:
    {{ node }} npm {{ args }}

# Run a console command, e.g. `just console debug:router`
[group('dev')]
console *args:
    {{ php }} bin/console {{ args }}

# Open a shell in the php container
[group('dev')]
sh:
    {{ php }} sh

# Bring the database up to date with the migrations
[group('dev')]
migrate:
    {{ php }} bin/console doctrine:migrations:migrate --no-interaction

# Write a migration for what changed in the mapping
[group('dev')]
migration:
    {{ php }} bin/console doctrine:migrations:diff

# Fill a development database that has no open task with tasks of every kind, to see Tasks with something in it
[group('dev')]
tasks-sample:
    {{ php }} bin/console tasks:sample

# Send the reminders that are due now, once: what the worker does every minute in production
[group('dev')]
remind:
    {{ php }} bin/console tasks:remind

# Copy every connected athlete's Garmin now, once: what the worker does twice a day in production
[group('dev')]
garmin-sync:
    {{ php }} bin/console training:sync

# Lock what garmin/requirements.in asks for, after a change there or for the monthly upgrade, and build it
[group('dev')]
garmin-lock:
    docker run --rm -u {{ HOST_UID }}:{{ HOST_GID }} -e HOME=/tmp -v ./garmin:/garmin -w /garmin ghcr.io/astral-sh/uv:python3.12-trixie-slim sh -c 'uv pip compile -q --upgrade --no-header requirements.in -o requirements.txt && uv pip compile -q --upgrade --no-header requirements-dev.in -o requirements-dev.txt'
    docker compose build garmin

# What is behind upstream, for the monthly upgrade
[group('dev')]
outdated:
    -{{ php }} composer outdated --direct
    -{{ node }} npm outdated

# Everything that has to be green before a commit
[group('check')]
check: check-php check-twig check-assets check-garmin test check-compose

# Mago: format, lint, analyze, and the rule that modules do not use each other. Any finding fails
[group('check')]
check-php:
    {{ php }} sh -c '{{ mago }} format --check && {{ mago }} lint --minimum-fail-level note && {{ mago }} analyze --minimum-fail-level note && {{ mago }} guard'

# Twig: syntax of every template, then style and lint rules for ours (the pulled Toolkit files are left out)
[group('check')]
check-twig:
    {{ php }} sh -c 'bin/console lint:twig src && {{ twig_cs }} && {{ mago }} twig:lint --minimum-fail-level note'

# TypeScript: types, lint and format
[group('check')]
check-assets:
    {{ node }} sh -c 'npm run typecheck && npm run lint && npm run format:check'

# The way to Garmin: format, lint and tests of its Python. The tests ask Garmin nothing
[group('check')]
check-garmin:
    {{ garmin }} sh -c 'ruff format --config /tools/Ruff/ruff.toml --check . && ruff check --config /tools/Ruff/ruff.toml . && pytest -c /tools/Pytest/pytest.ini --rootdir /app tests'

# Both compose files parse; the production one with the keys from .env.dist
[group('check')]
check-compose:
    docker compose config -q
    docker compose -f compose.prod.yaml --env-file .env.dist config -q

# The tests run without debug, so their container is not rebuilt when a class is added: it is cleared first.

# Run PHPUnit, e.g. `just test --filter Health`
[group('check')]
test *args:
    {{ php }} sh -c 'APP_ENV=test APP_DEBUG=0 bin/console cache:clear --no-warmup --quiet && vendor/bin/phpunit {{ args }}'

# Apply what the tools can fix themselves: Mago, the Twig fixer, Oxlint, Oxfmt and Ruff
[group('check')]
fix:
    {{ php }} sh -c '{{ mago }} lint --fix && {{ mago }} format && {{ twig_cs }} --fix'
    {{ node }} sh -c 'npm run lint:fix && npm run format'
    {{ garmin }} sh -c 'ruff check --config /tools/Ruff/ruff.toml --fix . && ruff format --config /tools/Ruff/ruff.toml .'

# Build the production image, to prove the Dockerfile
[group('check')]
build:
    docker compose -f compose.prod.yaml --env-file .env.dist build

# Install a shadcn recipe of the UX Toolkit, or replace it with upstream's, e.g. `just toolkit-add badge`
[group('ui')]
toolkit-add name:
    {{ php }} sh tools/UXToolkit/toolkit-add.sh {{ quote(name) }}

# Replace every installed recipe with upstream's; run after each symfony/ux-toolkit update
[group('ui')]
toolkit-pull:
    {{ php }} sh -c 'for recipe in $(php -r "echo implode(\" \", json_decode(file_get_contents(\"src/Core/Toolkit/recipes.json\"), flags: JSON_THROW_ON_ERROR));"); do sh tools/UXToolkit/toolkit-add.sh "$recipe" || exit 1; done'
    @echo "Done. Review the changes: git diff src/Core/Toolkit assets/toolkit"

# Iconify is off, so every icon is a file in assets/icons.
# `ux:icons:lock` is not used: it reads Twig files only and would skip an icon named in PHP.

# Add an icon to assets/icons, e.g. `just icon-add lucide:house`
[group('ui')]
icon-add name:
    {{ php }} bin/console ux:icons:import {{ quote(name) }}

# The icon registry caches by name, so the caches are cleared with the file.

# Drop an icon from assets/icons, e.g. `just icon-remove lucide:house`
[group('ui')]
icon-remove name:
    rm -f assets/icons/{{ replace(name, ":", "/") }}.svg
    {{ php }} sh -c 'bin/console cache:clear && APP_ENV=test bin/console cache:clear'

# The icons a phone asks for when Lares is installed, made from the drawings in assets/install.
# The one with room around it is for a launcher that cuts its icons round, and so are the two of the shortcuts.
# Run after changing a drawing.
[group('ui')]
install-icons:
    {{ rasterize }} 192 < assets/install/icon.svg > public/icon-192.png
    {{ rasterize }} 512 < assets/install/icon.svg > public/icon-512.png
    {{ rasterize }} 512 < assets/install/icon-maskable.svg > public/icon-maskable-512.png
    {{ rasterize }} 180 < assets/install/icon-maskable.svg > public/apple-touch-icon.png
    {{ rasterize }} 192 < assets/install/shortcut-add.svg > public/shortcut-add-192.png
    {{ rasterize }} 192 < assets/install/shortcut-tasks.svg > public/shortcut-tasks-192.png

# Ship the committed repo to the server, build the image there (pulling newer base images), copy the database and restart the app.
# The copy is taken with the new image and before the restart, which is when its migrations run. If it fails, the deploy stops there.

# A first deploy has no database yet and nothing to copy.
[group('deploy')]
deploy: _host _committed _sync
    ssh {{ deploy_host }} 'cd {{ deploy_dir }}/code && {{ server_compose }} build --pull && { [ ! -f ../data/lares.sqlite ] || {{ server_compose }} run --rm --no-deps app lares-console lares:database:copy --dated=/app/data/snapshots --keep={{ deploy_copies }}; } && {{ server_compose }} up -d'
    @echo "Deployed to {{ deploy_host }}:{{ deploy_dir }}"

# Docker Compose on the server, e.g. `just server ps`, `just server logs -f app`, `just server exec app php bin/console about`
[group('deploy')]
server +args: _host
    ssh -t {{ deploy_host }} 'cd {{ deploy_dir }}/code && {{ server_compose }} {{ args }}'

[private]
_host:
    @if [ -z "{{ deploy_host }}" ]; then \
        echo "DEPLOY_HOST is not set: copy .env.deploy.dist to .env.deploy and fill it in." >&2; \
        exit 1; \
    fi

# Deploy ships the working tree: refuse anything that is not committed (untracked files too)
[private]
_committed:
    @if [ -n "$(git status --porcelain)" ]; then \
        echo "Uncommitted changes, commit them before deploying:" >&2; \
        git status --short >&2; \
        exit 1; \
    fi

# rsync and ssh run on the host: that is where the SSH keys are
[private]
_sync:
    @command -v rsync >/dev/null || { echo "deploy needs rsync on the host" >&2; exit 1; }
    rsync {{ rsync_flags }} ./ {{ deploy_host }}:{{ deploy_dir }}/code/
