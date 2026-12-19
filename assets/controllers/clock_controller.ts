import { Controller } from "@hotwired/stimulus";

// Keeps Home's date and time going once the server has drawn them, in the device's own time.
export default class extends Controller<HTMLElement> {
  static override targets = ["date", "time"];
  static override values = { locale: String };

  declare readonly dateTarget: HTMLElement;
  declare readonly timeTarget: HTMLElement;
  declare readonly localeValue: string;

  private timer: number | undefined;
  private day: string | undefined;

  override connect(): void {
    this.tick();
  }

  override disconnect(): void {
    window.clearTimeout(this.timer);
  }

  private tick(): void {
    const now = new Date();

    this.dateTarget.textContent = new Intl.DateTimeFormat(this.localeValue, {
      weekday: "long",
      day: "numeric",
      month: "long",
    }).format(now);
    this.timeTarget.textContent = new Intl.DateTimeFormat(this.localeValue, {
      hour: "2-digit",
      minute: "2-digit",
      hourCycle: "h23",
    }).format(now);

    // A page left open overnight tells whoever shows something of the day.
    const day = now.toDateString();
    if (this.day !== undefined && this.day !== day) {
      this.dispatch("day");
    }
    this.day = day;

    // Again when the minute turns, not a minute from now.
    this.timer = window.setTimeout(() => this.tick(), 60_000 - (now.getTime() % 60_000));
  }
}
