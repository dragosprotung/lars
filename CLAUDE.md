# Lares

The house app of the Protung family: one Symfony app made of modules, at `start.home.protung.de`
(home and VPN only). It runs on homeserver-1; its Caddy block, Gatus check and backup container
belong in `~/projects/home-services`, not here.

Nothing is built yet: these are the rules to build by.

## Stack
- PHP 8.6, Symfony 8.2 without Flex: config is PHP in `config/`, and whatever can be an attribute is one
- Doctrine ORM on SQLite
- Twig components, Turbo, Stimulus and Live Components, built by Vite with TypeScript
- Tailwind 4 with the shadcn kit of Symfony UX Toolkit, Lucide icons
- PSL, Mago, PHPUnit

## Working here
- Nothing runs on the host: PHP, Composer, Node and the tests run in containers, through `just` recipes
- Add a recipe for anything that is run more than once
- Deploys and everything on a host are Dragos's: give him the steps
- Plans and working notes are kept in `notes/`, which git ignores

## Modules
- One namespace per module under `Lares\`: `Core`, `Home`, `Tasks`
- A module owns its controllers, entities, templates and translations
- A module depends on `Core`, never on another module
- What the app does lives in actions that the controllers call; controllers hold no logic of their own

## UI
- The Toolkit's components are pulled, never edited: adjust them from the caller with `class="…"`
- Icons are Lucide SVG files in the repo; nothing is loaded from a CDN, fonts included
- Every text goes through the translator by key (`tasks.overview.overdue`), in English, Romanian and German
- Dates are `DD.MM.YYYY` with 24-hour times, and weeks start on Monday
