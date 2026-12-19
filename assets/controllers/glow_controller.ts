import { Controller } from "@hotwired/stimulus";

// Tells a tile where the pointer is on it, so its glow can sit there.
export default class extends Controller<HTMLElement> {
  follow(event: PointerEvent): void {
    const box = this.element.getBoundingClientRect();

    this.element.style.setProperty("--mx", `${event.clientX - box.left}px`);
    this.element.style.setProperty("--my", `${event.clientY - box.top}px`);
  }
}
