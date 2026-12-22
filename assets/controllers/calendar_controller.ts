import { Controller } from "@hotwired/stimulus";
import type { Calendar } from "fullcalendar";
import type { Item, Shown } from "../training/calendar.ts";

const WIDE = "(min-width: 48rem)";

function isItem(value: unknown): value is Item {
  return (
    typeof value === "object" &&
    value !== null &&
    "kind" in value &&
    typeof value.kind === "string" &&
    "start" in value &&
    typeof value.start === "string" &&
    "end" in value &&
    typeof value.end === "string" &&
    "order" in value &&
    typeof value.order === "number" &&
    "html" in value &&
    typeof value.html === "string" &&
    "url" in value &&
    (value.url === null || typeof value.url === "string")
  );
}

// The calendar of a season: two weeks, a month or a list. It says `calendar:open` with a session's address when one is pressed.
export default class extends Controller<HTMLElement> {
  static override targets = ["days", "title", "view"];
  static override values = { items: String, today: String, locale: String, failed: String };

  declare readonly daysTarget: HTMLElement;
  declare readonly titleTarget: HTMLElement;
  declare readonly viewTargets: HTMLButtonElement[];
  declare readonly itemsValue: string;
  declare readonly todayValue: string;
  declare readonly localeValue: string;
  declare readonly failedValue: string;

  private calendar: Calendar | null = null;
  private written: ((day: Date) => string) | null = null;

  override connect(): void {
    void this.build();
  }

  override disconnect(): void {
    this.calendar?.destroy();
    this.calendar = null;
  }

  earlier(): void {
    this.calendar?.prev();
  }

  later(): void {
    this.calendar?.next();
  }

  today(): void {
    this.calendar?.gotoDate(this.todayValue);
  }

  // The weeks that begin on that day: the chart of the weeks asks for them when one is pressed.
  week(event: CustomEvent<{ day: string }>): void {
    this.calendar?.changeView(window.matchMedia(WIDE).matches ? "twoWeeks" : "listWeek", event.detail.day);
    this.element.scrollIntoView({ behavior: "smooth", block: "start" });
  }

  show(event: Event): void {
    const view = event.currentTarget instanceof HTMLElement ? event.currentTarget.dataset["view"] : undefined;

    if (view !== undefined) {
      this.calendar?.changeView(view);
    }
  }

  private async build(): Promise<void> {
    const { build, written } = await import("../training/calendar.ts");

    // The page may have been left while the library was on its way.
    if (!this.element.isConnected || this.calendar !== null) {
      return;
    }

    this.written = written;
    this.calendar = build(this.daysTarget, {
      view: window.matchMedia(WIDE).matches ? "twoWeeks" : "listWeek",
      today: this.todayValue,
      locale: this.localeValue,
      items: (from, until) => this.items(from, until),
      moved: (shown) => this.moved(shown),
      open: (url) => this.dispatch("open", { detail: { url } }),
    });
  }

  private async items(from: string, until: string): Promise<Item[]> {
    const url = new URL(this.itemsValue, window.location.href);
    url.searchParams.set("from", from);
    url.searchParams.set("until", until);

    try {
      const response = await fetch(url, { headers: { Accept: "application/json" } });
      const items: unknown = response.ok ? await response.json() : null;

      if (Array.isArray(items) && items.every((item) => isItem(item))) {
        return items;
      }
    } catch {
      // Said below, as an answer that makes no sense is.
    }

    this.dispatch("show", { prefix: "message", detail: { text: this.failedValue } });

    return [];
  }

  private moved({ view, from, until }: Shown): void {
    this.daysTarget.dataset["view"] = view;

    for (const button of this.viewTargets) {
      button.setAttribute("aria-pressed", String(button.dataset["view"] === view));
    }

    this.titleTarget.textContent = view.endsWith("Month")
      ? from.toLocaleDateString(this.localeValue, { month: "long", year: "numeric" })
      : `${this.written?.(from) ?? ""} - ${this.written?.(until) ?? ""}${until.getFullYear()}`;
  }
}
