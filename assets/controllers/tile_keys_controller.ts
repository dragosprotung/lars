import { Controller } from "@hotwired/stimulus";

// The keys 1 to 9 open the first nine tiles and 0 the tenth, in keyboard order. With Shift, in a new tab.
export default class extends Controller<HTMLElement> {
  static override targets = ["tile"];

  declare readonly tileTargets: HTMLAnchorElement[];

  open(event: KeyboardEvent): void {
    if (event.ctrlKey || event.metaKey || event.altKey || event.repeat) {
      return;
    }

    // Typing a digit into a field is not asking for a tile.
    if (event.target instanceof HTMLElement && event.target.closest("input, textarea, select, [contenteditable]")) {
      return;
    }

    // Nor is a key pressed while a menu, a sheet or the photo lies over the tiles.
    if (document.querySelector("dialog[open], .home-viewer:not([hidden])") !== null) {
      return;
    }

    const digit = /^(?:Digit|Numpad)([0-9])$/.exec(event.code)?.[1];
    if (digit === undefined) {
      return;
    }

    const tile = this.tileTargets[digit === "0" ? 9 : Number(digit) - 1];
    if (tile === undefined) {
      return;
    }

    event.preventDefault();

    if (event.shiftKey) {
      window.open(tile.href, "_blank", "noopener");
    } else {
      window.location.href = tile.href;
    }
  }
}
