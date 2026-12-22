import { Calendar, type CalendarOptions, type EventInput, type EventSourceFuncInfo } from "fullcalendar";
import dayGrid from "fullcalendar/daygrid";
import list from "fullcalendar/list";
import de from "fullcalendar/locales/de";
import en from "fullcalendar/locales/en-gb";
import ro from "fullcalendar/locales/ro";
import classic from "fullcalendar/themes/classic";
import "fullcalendar/skeleton.css";
import "fullcalendar/themes/classic/theme.css";
import "fullcalendar/themes/classic/palette.css";

export interface Item {
  kind: string;
  start: string;
  end: string;
  order: number;
  html: string;
  url: string | null;
}

export interface Shown {
  view: string;
  // The first and the last day that is meant: the days of other months around a month are not.
  from: Date;
  until: Date;
}

interface Setup {
  view: string;
  today: string;
  locale: string;
  items: (from: string, until: string) => Promise<Item[]>;
  moved: (shown: Shown) => void;
  open: (url: string) => void;
}

const two = (number: number): string => String(number).padStart(2, "0");

export const written = (day: Date): string => `${two(day.getDate())}.${two(day.getMonth() + 1)}.`;

const iso = (day: Date): string => `${day.getFullYear()}-${two(day.getMonth() + 1)}-${two(day.getDate())}`;

// The calendar counts up to a day and not including it.
const before = (day: Date): Date => new Date(day.getFullYear(), day.getMonth(), day.getDate() - 1);

const isList = (view: string): boolean => view.startsWith("list");

// The calendar, kept in a file of its own so that only the page that has one loads the library.
export function build(element: HTMLElement, setup: Setup): Calendar {
  let listed = isList(setup.view);

  const options: CalendarOptions = {
    plugins: [classic, dayGrid, list],
    locales: [de, en, ro],
    locale: setup.locale === "en" ? "en-gb" : setup.locale,
    initialView: setup.view,
    initialDate: setup.today,
    now: setup.today,
    headerToolbar: false,
    firstDay: 1,
    height: "auto",
    displayEventTime: false,
    eventOrder: "order",
    views: {
      twoWeeks: {
        type: "dayGrid",
        duration: { weeks: 2 },
        dateIncrement: { weeks: 1 },
        dayHeaderContent: (day) => day.weekdayText,
        dayCellTopContent: (day) =>
          written(new Date(day.date.getUTCFullYear(), day.date.getUTCMonth(), day.date.getUTCDate())),
      },
      dayGridMonth: { dayMaxEvents: 4 },
    },
    listDayFormat: { weekday: "long" },
    listDayAltFormat: ({ date }) => `${two(date.day)}.${two(date.month + 1)}.${date.year}`,
    // A list has a line for each day, and would say the week's line on all seven.
    events: async (range: EventSourceFuncInfo): Promise<EventInput[]> => {
      const items = await setup.items(iso(range.start), iso(before(range.end)));

      return items
        .filter((item) => !listed || item.kind !== "week")
        .map((item) => ({
          start: item.start,
          end: item.end,
          allDay: true,
          order: item.order,
          color: "transparent",
          extendedProps: { html: item.html },
          url: item.url ?? undefined,
        }));
    },
    eventContent: ({ event }) => ({ html: String(event.extendedProps["html"]) }),
    eventClick: ({ event, jsEvent }) => {
      // With one of these keys the browser opens the session's own address, as it does for any link.
      if (event.url === "" || jsEvent.ctrlKey || jsEvent.metaKey || jsEvent.shiftKey) {
        return;
      }

      jsEvent.preventDefault();
      setup.open(event.url);
    },
    datesSet: ({ view }) => {
      if (isList(view.type) !== listed) {
        listed = !listed;
        calendar.refetchEvents();
      }

      setup.moved({ view: view.type, from: view.currentStart, until: before(view.currentEnd) });
    },
  };

  const calendar = new Calendar(element, options);
  calendar.render();

  return calendar;
}
