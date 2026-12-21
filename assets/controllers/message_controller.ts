import { Controller } from "@hotwired/stimulus";

const SHOWN_FOR = 5000;

// Says what just happened, for a few seconds. Anything on the page sends it a `message:show` with the text.
export default class extends Controller<HTMLElement> {
  private timer = 0;

  override disconnect(): void {
    window.clearTimeout(this.timer);
  }

  show(event: CustomEvent<{ text?: string }>): void {
    const text = event.detail.text ?? "";

    if (text === "") {
      return;
    }

    this.element.textContent = text;
    this.element.hidden = false;

    window.clearTimeout(this.timer);
    this.timer = window.setTimeout(() => {
      this.element.hidden = true;
    }, SHOWN_FOR);
  }
}
