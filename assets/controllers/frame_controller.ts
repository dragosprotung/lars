import { Controller } from "@hotwired/stimulus";

// The frame around every screen: it knows whether the page has scrolled, and opens the modules' menu on the phone.
export default class extends Controller<HTMLElement> {
  static override targets = ["menu"];

  declare readonly menuTarget: HTMLDialogElement;

  override connect(): void {
    this.scrolled();
  }

  // Two marks, a little apart: a page that comes to rest right at one mark would switch back and forth.
  scrolled(): void {
    const mark = this.element.hasAttribute("data-scrolled") ? 2 : 12;
    this.element.toggleAttribute("data-scrolled", window.scrollY > mark);
  }

  open(): void {
    this.menuTarget.showModal();
  }

  close(): void {
    this.menuTarget.close();
  }

  // Opens the sheet named by the button that was pressed, wherever in the frame that button is.
  sheet(event: Event & { params: { sheet?: string } }): void {
    const sheet = document.getElementById(event.params.sheet ?? "");

    if (sheet instanceof HTMLDialogElement && !sheet.open) {
      sheet.showModal();
    }
  }

  // A click on the shade beside the menu lands on the dialog itself; one inside the menu lands on its sheet.
  dismiss(event: MouseEvent): void {
    if (event.target === this.menuTarget) {
      this.close();
    }
  }
}
