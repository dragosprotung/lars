# Project commands. Everything runs in containers (see compose.yaml).

set shell := ["bash", "-euo", "pipefail", "-c"]

# Containers that write into the repo run as your user
export HOST_UID := `id -u`
export HOST_GID := `id -g`

php := "docker compose run --rm php"
node := "docker compose run --rm node"
url := "https://lares.local"

# Every tool keeps its config in tools/<Tool>/
mago := "vendor/bin/mago --config tools/Mago/mago.toml"
twig_cs := "vendor/bin/twig-cs-fixer lint --config=tools/TwigCS/twig-cs.php"

# List recipes
[private]
default:
    @just --list --unsorted

# First-time setup: build the dev image, install the PHP and npm packages, create the database
[group('dev')]
setup:
    docker compose build php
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

# Write a migration for what changed in the entities
[group('dev')]
migration:
    {{ php }} bin/console doctrine:migrations:diff

# What is behind upstream, for the monthly upgrade
[group('dev')]
outdated:
    -{{ php }} composer outdated --direct
    -{{ node }} npm outdated

# Everything that has to be green before a commit
[group('check')]
check: check-php check-twig check-assets test check-compose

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

# Apply what the tools can fix themselves: Mago, the Twig fixer, Oxlint and Oxfmt
[group('check')]
fix:
    {{ php }} sh -c '{{ mago }} lint --fix && {{ mago }} format && {{ twig_cs }} --fix'
    {{ node }} sh -c 'npm run lint:fix && npm run format'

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
