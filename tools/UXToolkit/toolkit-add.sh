#!/bin/sh
# Installs one recipe of the UX Toolkit's shadcn kit, or replaces it with upstream's version.
# Runs in the php container, through `just toolkit-add <recipe>`.
set -eu

recipe="$1"
toolkit=src/Core/Toolkit
controllers=assets/toolkit/controllers

mkdir -p var
staging="$(mktemp -d var/toolkit-staging.XXXXXX)"

bin/console ux:install "$recipe" --kit=shadcn --destination="$staging" --no-interaction

# recipes.json lists what is installed, which `just toolkit-pull` goes through.
mkdir -p "$toolkit"
[ -f "$toolkit/recipes.json" ] || echo '[]' > "$toolkit/recipes.json"
php -r '
    [, $file, $recipe] = $argv;
    $recipes = json_decode(file_get_contents($file), flags: JSON_THROW_ON_ERROR);
    $recipes[] = $recipe;
    $recipes = array_values(array_unique($recipes));
    sort($recipes);
    file_put_contents($file, json_encode($recipes, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n");
' "$toolkit/recipes.json" "$recipe"

# Each top-level entry (Card.html.twig, Card/) is replaced whole, so a part dropped upstream does not linger.
for entry in "$staging/$toolkit"/*; do
    rm -rf "${toolkit:?}/$(basename "$entry")"
    cp -r "$entry" "$toolkit/"
done

if [ -d "$staging/$controllers" ]; then
    mkdir -p "$controllers"
    cp "$staging/$controllers"/*_controller.js "$controllers/"
fi

# Iconify is off, so every icon the recipe renders has to be a file in the repo.
for icon in $(grep -rhoE 'lucide:[a-z0-9-]+' "$staging/$toolkit" | sort -u); do
    [ -f "assets/icons/$(echo "$icon" | tr : /).svg" ] || bin/console ux:icons:import "$icon"
done

rm -rf "$staging"
