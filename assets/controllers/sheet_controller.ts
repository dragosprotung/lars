import { Controller } from "@hotwired/stimulus";

// A sheet closes on a press beside it, and when what it holds says so: `sheet:close`, or `sheet:done` once its work is done.
export default class extends Controller<HTMLDialogElement> {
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
}
