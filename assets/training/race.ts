// The sums of the race calculator. Every time is in seconds.

// "1:55" or "5:00:00". Undefined when it is neither.
export function parseClock(text: string): number | undefined {
  if (!/^\d{1,3}(:[0-5]\d){1,2}$/.test(text.trim())) {
    return undefined;
  }

  return text
    .trim()
    .split(":")
    .reduce((seconds, part) => seconds * 60 + Number(part), 0);
}

// "34", "34.5" or "34,5". Undefined when it is no speed.
export function parseSpeed(text: string): number | undefined {
  const speed = Number(text.trim().replace(",", "."));

  return Number.isFinite(speed) && speed > 0 ? speed : undefined;
}

// Swimming goes by the time for 100 m, cycling by km/h, running by the time for a kilometre.
export function legTime(sport: string, km: number, typed: string): number | undefined {
  if (sport === "bike") {
    const speed = parseSpeed(typed);

    return speed === undefined ? undefined : Math.round((km / speed) * 3600);
  }

  const pace = parseClock(typed);

  return pace === undefined || pace === 0 ? undefined : Math.round((sport === "swim" ? km * 10 : km) * pace);
}

const two = (number: number): string => String(number).padStart(2, "0");

// "5:00:00", or "4:30" under an hour.
export function written(seconds: number): string {
  const all = Math.round(Math.abs(seconds));
  const minutes = Math.floor(all / 60);

  return minutes < 60
    ? `${minutes}:${two(all % 60)}`
    : `${Math.floor(minutes / 60)}:${two(minutes % 60)}:${two(all % 60)}`;
}

// What the clocks show that long after the start, which is written 07:00.
export function clockAfter(start: string, seconds: number): string {
  const [hours = 0, minutes = 0] = start.split(":").map(Number);
  const all = Math.round((hours * 3600 + minutes * 60 + seconds) / 60) % 1440;

  return `${two(Math.floor(all / 60))}:${two(all % 60)}`;
}
