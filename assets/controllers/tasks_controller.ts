import { Controller } from "@hotwired/stimulus";
import { getComponent } from "@symfony/ux-live-component";

const TYPING = "input, textarea, select, [contenteditable]";

// The overview's part in the page: it draws itself again when someone comes back to it, and N adds a task.
export default class extends Controller<HTMLElement> {
  // A phone that was put away shows what was true then, so the list is asked for again once it is looked at.
  async seen(): Promise<void> {
    if (document.visibilityState !== "visible") {
      return;
    }

    const component = await getComponent(this.element);
    await component.render();
  }

  key(event: KeyboardEvent): void {
    if (event.key.toLowerCase() !== "n" || event.ctrlKey || event.metaKey || event.altKey) {
      return;
    }

    // Not while typing, and not while a sheet or a menu lies over the list.
    if (
      (event.target instanceof Element && event.target.closest(TYPING) !== null) ||
      document.querySelector("dialog[open]") !== null
    ) {
      return;
    }

    const sheet = document.getElementById("tasks-add");

    if (sheet instanceof HTMLDialogElement) {
      event.preventDefault();
      sheet.showModal();
    }
  }
}
