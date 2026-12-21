import { Controller } from "@hotwired/stimulus";

// How each of the app's languages writes a weekday and a month. English is the British one, as on the server.
const LOCALES: Record<string, string> = { de: "de-DE", en: "en-GB", ro: "ro-RO" };

const pad = (value: number): string => String(value).padStart(2, "0");

const written = (date: Date): string =>
  `${date.getUTCFullYear()}-${pad(date.getUTCMonth() + 1)}-${pad(date.getUTCDate())}`;

// A day as the field carries it (2026-12-20), at midnight UTC so that no time zone can move it.
const read = (day: string): Date => new Date(`${day}T00:00:00Z`);

/**
 * Picks a day, or none, for a field that carries it as text.
 * The server draws the near days as buttons; the calendar is drawn here, with weeks from Monday,
 * and the day that was picked is written as the house writes it: 23.12.2026.
 */
export default class extends Controller<HTMLElement> {
  static override targets = ["input", "choice", "other", "label", "calendar"];
  static override values = {
    chosen: String,
    earlier: String,
    later: String,
    other: String,
    start: String,
    today: String,
  };

  declare readonly inputTarget: HTMLInputElement;
  declare readonly choiceTargets: HTMLButtonElement[];
  declare readonly otherTarget: HTMLButtonElement;
  declare readonly labelTarget: HTMLElement;
  declare readonly calendarTarget: HTMLElement;
  declare chosenValue: string;
  declare readonly earlierValue: string;
  declare readonly laterValue: string;
  declare readonly otherValue: string;
  declare readonly startValue: string;
  declare readonly todayValue: string;

  private form: HTMLFormElement | null = null;

  // The first day of the month the calendar shows.
  private shown = new Date(0);

  override connect(): void {
    this.form = this.inputTarget.form;
    this.form?.addEventListener("reset", this.restore);
  }

  // By now the field may be gone from the page with the form around it, so the form is the one that was found before.
  override disconnect(): void {
    this.form?.removeEventListener("reset", this.restore);
  }

  // The server drew the picker with another day than before: that day is the one that counts now.
  startValueChanged(_now: string, before: string | undefined): void {
    if (before !== undefined && this.chosenValue !== this.startValue) {
      this.chosenValue = this.startValue;
    }
  }

  chosenValueChanged(): void {
    this.inputTarget.value = this.chosenValue;
    this.draw();
  }

  pick(event: Event & { params: { day?: string } }): void {
    this.choose(event.params.day ?? "");
    this.fold();
  }

  toggle(): void {
    if (this.calendarTarget.hidden) {
      this.unfold();
    } else {
      this.fold();
    }
  }

  move(event: Event & { params: { months?: number } }): void {
    this.shown = new Date(
      Date.UTC(this.shown.getUTCFullYear(), this.shown.getUTCMonth() + (event.params.months ?? 0), 1),
    );
    this.drawCalendar();
  }

  /*
   * The form was put back: the day is again the one the server last drew.
   * That day is kept in a value of its own, since what this script changes on the page stays as it is
   * when the server draws the form again.
   */
  private readonly restore = (): void => {
    this.chosenValue = this.startValue;
    this.fold();
  };

  private choose(day: string): void {
    this.chosenValue = day;
    this.inputTarget.value = day;
    // A hidden field says nothing when a script changes it, and whoever holds the form listens for this.
    this.inputTarget.dispatchEvent(new Event("change", { bubbles: true }));
  }

  private unfold(): void {
    const from = read(this.chosenValue === "" ? this.todayValue : this.chosenValue);
    this.shown = new Date(Date.UTC(from.getUTCFullYear(), from.getUTCMonth(), 1));
    this.calendarTarget.hidden = false;
    this.otherTarget.setAttribute("aria-expanded", "true");
    this.drawCalendar();
  }

  private fold(): void {
    this.calendarTarget.hidden = true;
    this.otherTarget.setAttribute("aria-expanded", "false");
  }

  private draw(): void {
    let near = false;

    for (const choice of this.choiceTargets) {
      const pressed = choice.dataset["dayDayParam"] === this.chosenValue;
      choice.setAttribute("aria-pressed", String(pressed));
      near ||= pressed;
    }

    this.otherTarget.setAttribute("aria-pressed", String(!near));
    this.labelTarget.textContent = near ? this.otherValue : this.inWords(read(this.chosenValue));

    if (!this.calendarTarget.hidden) {
      this.drawCalendar();
    }
  }

  private drawCalendar(): void {
    const year = this.shown.getUTCFullYear();
    const month = this.shown.getUTCMonth();

    const title = document.createElement("span");
    title.className = "day-calendar-month";
    title.textContent = new Intl.DateTimeFormat(this.locale, {
      month: "long",
      timeZone: "UTC",
      year: "numeric",
    }).format(this.shown);

    const head = document.createElement("div");
    head.className = "day-calendar-head";
    head.append(this.mover(-1, "‹", this.earlierValue), title, this.mover(1, "›", this.laterValue));

    const days = document.createElement("div");
    days.className = "day-calendar-days";

    // The first of January 2024 was a Monday.
    const weekday = new Intl.DateTimeFormat(this.locale, { timeZone: "UTC", weekday: "short" });
    for (let index = 0; index < 7; index += 1) {
      const name = document.createElement("span");
      name.className = "day-calendar-weekday";
      name.textContent = weekday.format(new Date(Date.UTC(2024, 0, 1 + index)));
      days.append(name);
    }

    // Sunday is 0 to the browser; the week here starts on Monday.
    const before = (this.shown.getUTCDay() + 6) % 7;
    for (let index = 0; index < before; index += 1) {
      days.append(document.createElement("span"));
    }

    const last = new Date(Date.UTC(year, month + 1, 0)).getUTCDate();
    for (let number = 1; number <= last; number += 1) {
      const day = written(new Date(Date.UTC(year, month, number)));
      const button = document.createElement("button");
      button.type = "button";
      button.className = "day-calendar-day";
      button.textContent = String(number);
      button.dataset["action"] = "day#pick";
      button.dataset["dayDayParam"] = day;
      button.setAttribute("aria-pressed", String(day === this.chosenValue));
      button.toggleAttribute("data-today", day === this.todayValue);
      days.append(button);
    }

    this.calendarTarget.replaceChildren(head, days);
  }

  private mover(months: number, sign: string, label: string): HTMLButtonElement {
    const button = document.createElement("button");
    button.type = "button";
    button.className = "day-calendar-move";
    button.textContent = sign;
    button.setAttribute("aria-label", label);
    button.dataset["action"] = "day#move";
    button.dataset["dayMonthsParam"] = String(months);

    return button;
  }

  // "Wed 23.12.2026": the weekday in the reader's language, the date as the house writes it.
  private inWords(date: Date): string {
    const weekday = new Intl.DateTimeFormat(this.locale, { timeZone: "UTC", weekday: "short" }).format(date);

    return `${weekday} ${pad(date.getUTCDate())}.${pad(date.getUTCMonth() + 1)}.${date.getUTCFullYear()}`;
  }

  private get locale(): string {
    return LOCALES[document.documentElement.lang] ?? "en-GB";
  }
}
