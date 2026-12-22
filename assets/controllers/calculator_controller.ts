import { Controller } from "@hotwired/stimulus";
import { MaskInput } from "maska";
import { clockAfter, legTime, parseClock, written } from "../training/race.ts";

// Digits alone are enough: 155 becomes 1:55, 1230 becomes 12:30, and 345 becomes 34.5.
const MASKS = {
  clock: { mask: ["#:S#", "##:S#"], tokens: { S: { pattern: /[0-5]/ } } },
  speed: { mask: "##.#" },
};

// How long a race takes. A pace that was typed in holds for every course, a transition for its own only.
export default class extends Controller<HTMLElement> {
  static override targets = ["which", "course"];
  static override values = { under: String, over: String };

  declare readonly whichTarget: HTMLSelectElement;
  declare readonly courseTargets: HTMLElement[];
  declare readonly underValue: string;
  declare readonly overValue: string;

  private masks: MaskInput[] = [];

  override connect(): void {
    this.masks = [
      new MaskInput(this.inputs("[data-kind=clock]"), MASKS.clock),
      new MaskInput(this.inputs("[data-kind=speed]"), MASKS.speed),
    ];
    this.choose();
  }

  override disconnect(): void {
    for (const mask of this.masks) {
      mask.destroy();
    }
  }

  choose(): void {
    for (const course of this.courseTargets) {
      course.hidden = course.dataset["id"] !== this.whichTarget.value;
      this.reckon(course);
    }
  }

  typed(event: Event): void {
    if (event.target instanceof HTMLInputElement && event.target.dataset["sport"] !== undefined) {
      for (const input of this.inputs(`[data-sport=${event.target.dataset["sport"]}]`)) {
        input.value = event.target.value;
      }
    }

    for (const course of this.courseTargets) {
      this.reckon(course);
    }
  }

  private inputs(which: string): NodeListOf<HTMLInputElement> {
    return this.element.querySelectorAll<HTMLInputElement>(`input${which}`);
  }

  private reckon(course: HTMLElement): void {
    const start = course.dataset["start"] ?? "";
    let elapsed: number | undefined = 0;

    for (const row of course.querySelectorAll<HTMLElement>("tbody tr")) {
      const input = row.querySelector("input");
      const typed = input?.value ?? "";
      const { sport, km } = row.dataset;
      const time: number | undefined = sport === undefined ? parseClock(typed) : legTime(sport, Number(km), typed);
      elapsed = elapsed === undefined || time === undefined ? undefined : elapsed + time;

      input?.toggleAttribute("aria-invalid", typed.trim() !== "" && time === undefined);
      this.say(row, "[data-time]", time);
      this.say(row, "[data-elapsed]", elapsed, start);
    }

    this.say(course, "[data-total]", elapsed, start);
    this.against(course, elapsed);
  }

  // A time, with what the clocks then show below it.
  private say(within: HTMLElement, where: string, seconds: number | undefined, start = ""): void {
    const cell = within.querySelector(where);
    const lines: (Node | string)[] = [seconds === undefined ? "-" : written(seconds)];

    if (seconds !== undefined && start !== "") {
      const clock = document.createElement("small");
      clock.textContent = clockAfter(start, seconds);
      lines.push(clock);
    }

    cell?.replaceChildren(...lines);
  }

  private against(course: HTMLElement, total: number | undefined): void {
    const cell = course.querySelector<HTMLElement>("[data-against]");
    const goal = Number(course.dataset["goal"] ?? "");

    if (cell === null) {
      return;
    }

    const over = total === undefined || goal === 0 ? undefined : total - goal;
    cell.dataset["tone"] = over === undefined ? "" : over <= 0 ? "good" : "bad";
    cell.textContent =
      over === undefined ? "" : (over <= 0 ? this.underValue : this.overValue).replace("TIME", written(over));
  }
}
