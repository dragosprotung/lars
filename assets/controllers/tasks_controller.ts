import { Controller } from "@hotwired/stimulus";
import { visit } from "@hotwired/turbo";
import { getComponent } from "@symfony/ux-live-component";

const TYPING = "input, textarea, select, [contenteditable]";

// What a form holds under a name, when that is text and not a file.
const text = (held: FormDataEntryValue | null): string => (typeof held === "string" ? held : "");

/*
 * The page of Tasks: the list and the place a task opens in beside it.
 * It has the list drawn again when someone comes back to the page, marks the row of the task that is open,
 * and knows the keys: N adds a task, Escape closes the one that is open.
 */
export default class extends Controller<HTMLElement> {
  static override targets = ["list", "frame", "search"];

  declare readonly listTarget: HTMLElement;
  declare readonly frameTarget: HTMLElement;
  declare readonly searchTarget: HTMLInputElement;

  override async connect(): Promise<void> {
    this.mark();
    this.addIfAsked();

    // The list is drawn again every now and then, and a row that is new then knows nothing of the open task.
    const list = await getComponent(this.listTarget);
    list.on("render:finished", () => this.mark());
  }

  // The address can ask for the short form at once (`?add=1`), as the installed app's shortcut does. It asks only once.
  private addIfAsked(): void {
    const address = new URL(window.location.href);
    const sheet = document.getElementById("tasks-add");

    if (!address.searchParams.has("add") || !(sheet instanceof HTMLDialogElement)) {
      return;
    }

    address.searchParams.delete("add");
    window.history.replaceState(window.history.state, "", address);
    sheet.showModal();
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

  /*
   * Opens the task's menu, on its list or on one of its parts (a step's form, say).
   * The menu is drawn again first, so what it offers is what the task allows right now.
   */
  async menu(event: Event & { params: { showing?: string; step?: string } }): Promise<void> {
    const menu = this.frameTarget.querySelector<HTMLDialogElement>("dialog.tasks-menu");

    if (menu === null) {
      return;
    }

    const root = menu.parentElement;

    if (root === null) {
      return;
    }

    const component = await getComponent(root);
    // Each of these answers only once the component has been drawn again, which the line after them asks for.
    void component.set("showing", event.params.showing ?? "");
    void component.set("step", event.params.step ?? "");
    // A form in the menu is a new one each time: what was typed into the last one, or sent with it, is not kept.
    void component.set("opened", String(Date.now()));
    await component.render();

    if (!menu.open) {
      menu.showModal();
    }
  }

  // Puts the cursor into the search field. Where the field is put away, as on the phone, it is shown first, with the filters.
  async find(): Promise<void> {
    if (this.searchTarget.offsetParent === null) {
      const list = await getComponent(this.listTarget);
      await list.action("search");
    }

    this.searchTarget.focus();
  }

  // "More" in the short form: the editor opens with what the form holds, which is carried in the address.
  more(event: Event): void {
    const form = event.target instanceof Element ? event.target.closest("form") : null;

    if (form === null) {
      return;
    }

    const held = new FormData(form);
    const carried = new URLSearchParams(window.location.search);
    carried.set("title", text(held.get("quick_task[title]")));
    carried.set("day", text(held.get("quick_task[day]")));
    carried.delete("people[]");

    for (const person of held.getAll("quick_task[people][]")) {
      carried.append("people[]", text(person));
    }

    form.closest("dialog")?.close();
    form.reset();
    visit(`/tasks/new?${carried.toString()}`, { action: "advance", frame: "tasks-task" });
  }

  // The menu has done what was pressed in its list. It says so from outside its own sheet, so the sheet is closed here.
  shut(): void {
    this.frameTarget.querySelector<HTMLDialogElement>("dialog.tasks-menu")?.close();
  }

  // Another task takes the open one's place, or none does: a copy was made, or the task is gone.
  open(event: CustomEvent<{ href?: string }>): void {
    const href = event.detail.href ?? "";

    if (href !== "") {
      visit(href + window.location.search, { action: "advance", frame: "tasks-task" });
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

    if (event.key === "/") {
      event.preventDefault();
      void this.find();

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
