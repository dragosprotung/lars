import { Controller } from "@hotwired/stimulus";

const twoDigits = (value: number): string => String(value).padStart(2, "0");

// Part of the placeholder page: shows the device's own time beside the server's.
export default class extends Controller<HTMLElement> {
  private timer: number | undefined;

  override connect(): void {
    this.show();
    this.timer = window.setInterval(() => this.show(), 1000);
  }

  override disconnect(): void {
    window.clearInterval(this.timer);
  }

  private show(): void {
    const now = new Date();
    const date = `${twoDigits(now.getDate())}.${twoDigits(now.getMonth() + 1)}.${now.getFullYear()}`;
    const time = `${twoDigits(now.getHours())}:${twoDigits(now.getMinutes())}:${twoDigits(now.getSeconds())}`;

    this.element.textContent = `${date} ${time}`;
  }
}
