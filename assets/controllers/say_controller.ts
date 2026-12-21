import { Controller } from "@hotwired/stimulus";

/*
 * Says one thing to the page when it is pressed: an event on the window, under the name it is given.
 * For a button that sits outside the part of the page it is meant for, as one in the frame's bar does.
 */
export default class extends Controller<HTMLElement> {
  static override values = { what: String };

  declare readonly whatValue: string;

  it(): void {
    window.dispatchEvent(new CustomEvent(this.whatValue));
  }
}
