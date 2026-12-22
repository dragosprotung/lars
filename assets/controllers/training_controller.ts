import { Controller } from "@hotwired/stimulus";

interface Frame extends HTMLElement {
  src: string | null;
}

// Opens a session of the season over the page. What it shows is drawn by the server, into the frame in the sheet.
export default class extends Controller<HTMLElement> {
  static override targets = ["sheet", "shown"];
  static override values = { open: Boolean };

  declare readonly sheetTarget: HTMLDialogElement;
  declare readonly shownTarget: Frame;
  declare readonly openValue: boolean;

  // The address was a session's own, and the server has drawn it into the frame already.
  override connect(): void {
    if (this.openValue && !this.sheetTarget.open) {
      this.sheetTarget.showModal();
    }
  }

  open(event: CustomEvent<{ url: string }>): void {
    const url = new URL(event.detail.url, window.location.href).href;

    // Without this the session before would be read while the next one is on its way.
    if (this.shownTarget.src !== url) {
      this.shownTarget.replaceChildren();
      this.shownTarget.src = url;
    }

    this.sheetTarget.showModal();
  }

  close(): void {
    this.sheetTarget.close();
  }
}
