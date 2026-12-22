import { Controller } from "@hotwired/stimulus";
import { visit } from "@hotwired/turbo";

// Copies Garmin now, one part after the other, and then draws the page again: what came in, and what went wrong, is on it.
export default class extends Controller<HTMLButtonElement> {
  static override targets = ["words"];
  static override values = { url: String, parts: Array, token: String, busy: String };

  declare readonly wordsTarget: HTMLElement;
  declare readonly urlValue: string;
  declare readonly partsValue: string[];
  declare readonly tokenValue: string;
  declare readonly busyValue: string;

  async run(): Promise<void> {
    this.element.disabled = true;
    this.element.classList.add("is-busy");
    this.wordsTarget.textContent = this.busyValue;

    for (const part of this.partsValue) {
      try {
        // One at a time: they all go through the one server Garmin is asked by, and the last needs what the first renewed.
        // oxlint-disable-next-line no-await-in-loop
        await fetch(this.urlValue.replace("PART", part), {
          method: "POST",
          body: new URLSearchParams({ _token: this.tokenValue }),
        });
      } catch {
        // Lares itself is away: the page that is asked for next says so.
      }
    }

    // Someone who has gone on to another page in the meantime stays there.
    if (this.element.isConnected) {
      visit(window.location.href, { action: "replace" });
    }
  }
}
