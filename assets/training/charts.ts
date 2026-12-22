import { Axis, Crosshair, CurveType, Donut, Line, SingleContainer, StackedBar, Tooltip, XYContainer } from "@unovis/ts";

export interface Week {
  day: string;
  label: string;
  target: number | null;
  planned: number | null;
  // One number for each sport, in the order of the colours.
  done: number[];
  tip: string;
}

export interface Shown {
  sports: boolean[];
  target: boolean;
  planned: boolean;
}

export interface Chart {
  destroy: () => void;
}

export interface VolumeChart extends Chart {
  show: (shown: Shown) => void;
}

const colour = (name: string | undefined): string => `var(--colour-${name ?? "slate"})`;

// The charts, kept in a file of their own so that only the page that has them loads the library.
export function volume(
  element: HTMLElement,
  weeks: Week[],
  colours: string[],
  shown: Shown,
  hovered: (week: Week | undefined) => void,
): VolumeChart {
  const x = (_: Week, place: number): number => place;
  const bars = new StackedBar<Week>({ x, y: [], barPadding: 0.25, roundedCorners: 3 });
  const target = new Line<Week>({
    x,
    y: () => undefined,
    color: "var(--foreground)",
    lineWidth: 1.5,
    curveType: CurveType.Step,
  });
  const planned = new Line<Week>({
    x,
    y: () => undefined,
    color: "var(--muted-foreground)",
    lineWidth: 1.5,
    lineDashArray: [4, 3],
    curveType: CurveType.Step,
  });
  // What is put away counts as nothing instead of being left out, so the others keep their colours.
  const show = (now: Shown): void => {
    bars.setConfig({
      x,
      y: colours.map((_, sport) => (week: Week) => (now.sports[sport] === true ? (week.done[sport] ?? 0) : 0)),
      color: (_: Week, sport: number) => colour(colours[sport]),
      barPadding: 0.25,
      roundedCorners: 3,
    });
    target.setConfig({ ...target.config, y: (week: Week) => (now.target ? (week.target ?? undefined) : undefined) });
    planned.setConfig({
      ...planned.config,
      y: (week: Week) => (now.planned ? (week.planned ?? undefined) : undefined),
    });
  };

  show(shown);

  const chart = new XYContainer<Week>(
    element,
    {
      margin: { left: 4, right: 4, top: 8 },
      components: [bars, target, planned],
      yDomainMinConstraint: [0, 0],
      xAxis: new Axis<Week>({
        numTicks: Math.min(weeks.length, Math.max(3, Math.floor(element.clientWidth / 110))),
        tickFormat: (place: number | Date) => weeks[Number(place)]?.label ?? "",
        gridLine: false,
        tickLine: false,
        domainLine: false,
      }),
      yAxis: new Axis<Week>({ numTicks: 4, tickLine: false, domainLine: false }),
      tooltip: new Tooltip({}),
      crosshair: new Crosshair<Week>({
        color: "transparent",
        template: (week: Week) => week.tip,
        onCrosshairMove: (_, week) => hovered(week),
      }),
    },
    weeks,
  );

  return {
    show: (now) => {
      show(now);
      void chart.render();
    },
    destroy: () => chart.destroy(),
  };
}

export function share(element: HTMLElement, values: number[], colours: string[], label: string, below: string): Chart {
  const chart = new SingleContainer<number[]>(
    element,
    {
      component: new Donut<number>({
        value: (value: number) => value,
        color: (_: number, place: number) => colour(colours[place]),
        arcWidth: 28,
        cornerRadius: 2,
        padAngle: 0.01,
        centralLabel: label,
        centralSubLabel: below,
        // As they are listed beside it, and not by their size.
        sortFunction: () => 0,
      }),
    },
    values,
  );

  return { destroy: () => chart.destroy() };
}
