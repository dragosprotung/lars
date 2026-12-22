import { Controller } from "@hotwired/stimulus";
import type { Shown, VolumeChart, Week } from "../training/charts.ts";

const isOn = (button: HTMLButtonElement | undefined): boolean => button?.ariaPressed === "true";

// The chart of the weeks. Pressing a series below it puts it away or back; pressing a week says `volume:week` with its Monday.
export default class extends Controller<HTMLElement> {
  static override targets = ["chart", "series"];
  static override values = { weeks: Array, colours: Array };

  declare readonly chartTarget: HTMLElement;
  declare readonly seriesTargets: HTMLButtonElement[];
  declare readonly weeksValue: Week[];
  declare readonly coloursValue: string[];

  private chart: VolumeChart | null = null;
  private hovered: Week | undefined;

  override connect(): void {
    void this.build();
  }

  override disconnect(): void {
    this.chart?.destroy();
    this.chart = null;
  }

  toggle(event: Event): void {
    if (event.currentTarget instanceof HTMLButtonElement) {
      const button = event.currentTarget;
      button.setAttribute("aria-pressed", String(button.ariaPressed !== "true"));
      this.chart?.show(this.shown());
    }
  }

  private async build(): Promise<void> {
    const { volume } = await import("../training/charts.ts");

    // The page may have been left while the library was on its way.
    if (!this.element.isConnected || this.chart !== null) {
      return;
    }

    this.chart = volume(this.chartTarget, this.weeksValue, this.coloursValue, this.shown(), (week) => {
      this.hovered = week ?? this.hovered;
    });
    this.chartTarget.addEventListener("click", () => {
      if (this.hovered !== undefined) {
        this.dispatch("week", { detail: { day: this.hovered.day } });
      }
    });
  }

  private shown(): Shown {
    const line = (name: string): boolean => isOn(this.seriesTargets.find((button) => button.dataset["line"] === name));

    return {
      sports: this.seriesTargets.filter((button) => button.dataset["line"] === undefined).map((button) => isOn(button)),
      target: line("target"),
      planned: line("planned"),
    };
  }
}
