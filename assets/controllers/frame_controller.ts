import { Controller } from "@hotwired/stimulus";

// The frame around every screen: it knows whether the page has scrolled, and opens the modules' menu on the phone.
export default class extends Controller<HTMLElement> {
  static override targets = ["menu"];

  declare readonly menuTarget: HTMLDialogElement;

  override connect(): void {
    this.scrolled();
  }

  scrolled(): void {
    this.element.toggleAttribute("data-scrolled", window.scrollY > 8);
  }

  open(): void {
    this.menuTarget.showModal();
  }

  close(): void {
    this.menuTarget.close();
  }

  // A click on the shade beside the menu lands on the dialog itself; one inside the menu lands on its sheet.
  dismiss(event: MouseEvent): void {
    if (event.target === this.menuTarget) {
      this.close();
    }
  }
}
