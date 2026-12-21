import { Controller } from "@hotwired/stimulus";

const SHOWN_FOR = 5000;

type Said = { frame?: string; href?: string; label?: string; text?: string };

/*
 * Says what just happened, for a few seconds. Anything on the page sends it a `message:show` with the text,
 * and may add one link: where it leads, what it is called, and the Turbo Frame it opens in, if any.
 */
export default class extends Controller<HTMLElement> {
  private timer = 0;

  override disconnect(): void {
    window.clearTimeout(this.timer);
  }

  show(event: CustomEvent<Said>): void {
    const { frame = "", href = "", label = "", text = "" } = event.detail;

    if (text === "") {
      return;
    }

    const words = document.createElement("span");
    words.textContent = text;
    this.element.replaceChildren(words);

    if (href !== "" && label !== "") {
      const link = document.createElement("a");
      link.href = href;
      link.textContent = label;

      if (frame !== "") {
        link.dataset["turboFrame"] = frame;
        link.dataset["turboAction"] = "advance";
      }

      this.element.append(link);
    }

    this.element.hidden = false;

    window.clearTimeout(this.timer);
    this.timer = window.setTimeout(() => {
      this.element.hidden = true;
    }, SHOWN_FOR);
  }
}
