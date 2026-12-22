import { Controller } from "@hotwired/stimulus";

/*
 * A line of advice that can be put away for good on this device. It is drawn hidden and shows itself
 * unless that was done before; what was put away is remembered by the browser, under the key it is given.
 */
export default class extends Controller<HTMLElement> {
  static override values = { key: String };

  declare readonly keyValue: string;

  override connect(): void {
    this.element.hidden = this.putAway();
  }

  dismiss(): void {
    try {
      localStorage.setItem(this.keyValue, "put away");
    } catch {
      // A browser that keeps nothing: the line is gone for this page, and back on the next.
    }

    this.element.hidden = true;
  }

  private putAway(): boolean {
    try {
      return localStorage.getItem(this.keyValue) !== null;
    } catch {
      return false;
    }
  }
}
