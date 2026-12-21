import { Controller } from "@hotwired/stimulus";

// A sheet closes on a press beside it, and when what it holds says so: `sheet:close`, or `sheet:done` once its work is done.
export default class extends Controller<HTMLDialogElement> {
  private readonly watcher = new MutationObserver(() => this.focus());

  // A dialog gives the focus to a field that asks for it only when it opens; what is drawn into it later is given it here.
  override connect(): void {
    this.watcher.observe(this.element, { childList: true, subtree: true });
  }

  override disconnect(): void {
    this.watcher.disconnect();
  }

  close(): void {
    this.element.close();
  }

  // The server has drawn the form empty again, but a field keeps what was typed into it until it is told otherwise.
  done(): void {
    for (const form of this.element.querySelectorAll("form")) {
      form.reset();
    }

    this.close();
  }

  // The dialog has no padding, so a press that lands on the dialog itself is one on the shade around it.
  dismiss(event: MouseEvent): void {
    if (event.target === this.element) {
      this.close();
    }
  }

  private focus(): void {
    const asked = this.element.querySelector<HTMLElement>("[autofocus]");

    if (this.element.open && asked !== null && !this.element.contains(document.activeElement)) {
      asked.focus();
    }
  }
}
