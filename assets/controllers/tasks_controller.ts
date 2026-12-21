import { Controller } from "@hotwired/stimulus";
import { getComponent } from "@symfony/ux-live-component";

const TYPING = "input, textarea, select, [contenteditable]";

/*
 * The page of Tasks: the list and the place a task opens in beside it.
 * It has the list drawn again when someone comes back to the page, marks the row of the task that is open,
 * and knows the keys: N adds a task, Escape closes the one that is open.
 */
export default class extends Controller<HTMLElement> {
  static override targets = ["list", "frame"];

  declare readonly listTarget: HTMLElement;
  declare readonly frameTarget: HTMLElement;

  override async connect(): Promise<void> {
    this.mark();

    // The list is drawn again every now and then, and a row that is new then knows nothing of the open task.
    const list = await getComponent(this.listTarget);
    list.on("render:finished", () => this.mark());
  }

  // A phone that was put away shows what was true then, so the list is asked for again once it is looked at.
  async seen(): Promise<void> {
    if (document.visibilityState !== "visible") {
      return;
    }

    const list = await getComponent(this.listTarget);
    await list.render();
  }

  // Called when the frame has drawn a task, or has been emptied.
  mark(): void {
    const open = this.frameTarget.querySelector<HTMLElement>(".task")?.dataset["task"] ?? "";

    for (const row of this.listTarget.querySelectorAll<HTMLElement>(".tasks-row")) {
      row.toggleAttribute("data-selected", open !== "" && row.dataset["task"] === open);
    }
  }

  // The link that closes a task leads to the list as it is: whose tasks it shows is in the address.
  carry(event: Event): void {
    if (event.currentTarget instanceof HTMLAnchorElement) {
      event.currentTarget.search = window.location.search;
    }
  }

  key(event: KeyboardEvent): void {
    if (event.ctrlKey || event.metaKey || event.altKey) {
      return;
    }

    // Not while typing, and not while a sheet or a menu lies over the page.
    if (
      (event.target instanceof Element && event.target.closest(TYPING) !== null) ||
      document.querySelector("dialog[open]") !== null
    ) {
      return;
    }

    if (event.key === "Escape") {
      this.frameTarget.querySelector<HTMLAnchorElement>(".task-close")?.click();

      return;
    }

    const sheet = document.getElementById("tasks-add");

    if (event.key.toLowerCase() === "n" && sheet instanceof HTMLDialogElement) {
      event.preventDefault();
      sheet.showModal();
    }
  }
}
