import { Controller } from "@hotwired/stimulus";
import type { Chart } from "../training/charts.ts";

// The ring of the sports. What it says is in the list beside it, too.
export default class extends Controller<HTMLElement> {
  static override targets = ["chart"];
  static override values = { values: Array, colours: Array, label: String, below: String };

  declare readonly chartTarget: HTMLElement;
  declare readonly valuesValue: number[];
  declare readonly coloursValue: string[];
  declare readonly labelValue: string;
  declare readonly belowValue: string;

  private chart: Chart | null = null;

  override connect(): void {
    void this.build();
  }

  override disconnect(): void {
    this.chart?.destroy();
    this.chart = null;
  }

  private async build(): Promise<void> {
    const { share } = await import("../training/charts.ts");

    if (this.element.isConnected && this.chart === null) {
      this.chart = share(this.chartTarget, this.valuesValue, this.coloursValue, this.labelValue, this.belowValue);
    }
  }
}
