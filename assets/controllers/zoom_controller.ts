import { Controller } from "@hotwired/stimulus";

interface Point {
  x: number;
  y: number;
}

// How many times its size a picture can be made.
const MOST = 4;

// What a double tap zooms to, and how soon the second tap has to follow the first.
const TAP_ZOOM = 2.5;
const DOUBLE_TAP = 300;

// A finger that moved less than this has tapped, not dragged.
const STILL = 8;

/**
 * Zooming a picture by hand, where the browser's own zoom is off, as it is in full screen.
 * Two fingers pinch it larger and smaller, one finger moves it while it is larger, a double tap zooms in and out again.
 */
export default class extends Controller<HTMLElement> {
  static override targets = ["picture"];

  declare readonly pictureTarget: HTMLImageElement;

  private scale = 1;
  private shift: Point = { x: 0, y: 0 };
  private readonly fingers = new Map<number, Point>();

  // What a pinch started from: how far apart the fingers were, the size then, and the spot of the picture between them.
  private pinch: { apart: number; scale: number; spot: Point } | null = null;

  private travelled = 0;
  private lastTap = 0;

  // A pinch, a drag or a double tap ends with a click the browser adds, which is not a press on anything.
  private gestured = false;

  down(event: PointerEvent): void {
    if (event.target instanceof Element && event.target.closest("button") !== null) {
      return;
    }

    if (this.fingers.size === 0) {
      this.gestured = false;
      this.travelled = 0;
    }

    // The pointer is not captured: a captured press would be reported as one on this element, not on the picture under it.
    this.fingers.set(event.pointerId, { x: event.clientX, y: event.clientY });

    if (this.fingers.size === 2) {
      this.startPinch();
    }
  }

  move(event: PointerEvent): void {
    const before = this.fingers.get(event.pointerId);
    if (before === undefined) {
      return;
    }

    const now = { x: event.clientX, y: event.clientY };
    this.fingers.set(event.pointerId, now);

    if (this.pinch !== null && this.fingers.size === 2) {
      const [one, other] = [...this.fingers.values()];
      if (one === undefined || other === undefined) {
        return;
      }

      const between = { x: (one.x + other.x) / 2, y: (one.y + other.y) / 2 };
      const centre = this.centre();
      this.scale = Math.min(
        MOST,
        Math.max(1, (this.pinch.scale * Math.hypot(one.x - other.x, one.y - other.y)) / this.pinch.apart),
      );
      // The spot that was between the fingers stays between them.
      this.shift = {
        x: between.x - centre.x - this.pinch.spot.x * this.scale,
        y: between.y - centre.y - this.pinch.spot.y * this.scale,
      };
      this.draw();

      return;
    }

    this.travelled += Math.hypot(now.x - before.x, now.y - before.y);
    if (this.travelled > STILL) {
      this.gestured = true;
    }

    if (this.fingers.size === 1 && this.scale > 1) {
      this.shift = { x: this.shift.x + now.x - before.x, y: this.shift.y + now.y - before.y };
      this.draw();
    }
  }

  up(event: PointerEvent): void {
    if (!this.fingers.delete(event.pointerId)) {
      return;
    }

    this.pinch = null;

    if (this.fingers.size > 0 || this.gestured || event.type !== "pointerup") {
      return;
    }

    if (event.timeStamp - this.lastTap > DOUBLE_TAP) {
      this.lastTap = event.timeStamp;

      return;
    }

    this.lastTap = 0;
    this.gestured = true;
    this.tapTo({ x: event.clientX, y: event.clientY });
  }

  // Placed before whatever a click on the picture would do.
  swallow(event: MouseEvent): void {
    if (this.gestured) {
      this.gestured = false;
      event.stopImmediatePropagation();
    }
  }

  // Another picture, or the picture was closed: it starts at its own size again.
  reset(): void {
    this.scale = 1;
    this.shift = { x: 0, y: 0 };
    this.fingers.clear();
    this.pinch = null;
    this.draw();
  }

  private startPinch(): void {
    const [one, other] = [...this.fingers.values()];
    if (one === undefined || other === undefined) {
      return;
    }

    const centre = this.centre();
    this.gestured = true;
    this.pinch = {
      apart: Math.max(1, Math.hypot(one.x - other.x, one.y - other.y)),
      scale: this.scale,
      spot: {
        x: ((one.x + other.x) / 2 - centre.x - this.shift.x) / this.scale,
        y: ((one.y + other.y) / 2 - centre.y - this.shift.y) / this.scale,
      },
    };
  }

  // A double tap zooms in on the spot that was tapped, and out again from anywhere.
  private tapTo(point: Point): void {
    if (this.scale > 1) {
      this.scale = 1;
      this.shift = { x: 0, y: 0 };
    } else {
      const centre = this.centre();
      this.scale = TAP_ZOOM;
      this.shift = { x: (point.x - centre.x) * (1 - TAP_ZOOM), y: (point.y - centre.y) * (1 - TAP_ZOOM) };
    }

    this.draw();
  }

  // The middle of the picture as it lies when it is not zoomed, which is what it grows from.
  private centre(): Point {
    const box = this.element.getBoundingClientRect();

    return {
      x: box.left + this.pictureTarget.offsetLeft + this.pictureTarget.offsetWidth / 2,
      y: box.top + this.pictureTarget.offsetTop + this.pictureTarget.offsetHeight / 2,
    };
  }

  private draw(): void {
    // The picture is never moved further than it has grown past its place, so an edge of it never comes into view.
    const picture = this.pictureTarget;
    const fit = Math.min(picture.offsetWidth / picture.naturalWidth, picture.offsetHeight / picture.naturalHeight);
    const most = {
      x: Math.max(0, (picture.naturalWidth * fit * this.scale - picture.offsetWidth) / 2),
      y: Math.max(0, (picture.naturalHeight * fit * this.scale - picture.offsetHeight) / 2),
    };
    this.shift = {
      x: Math.min(most.x, Math.max(-most.x, this.shift.x)),
      y: Math.min(most.y, Math.max(-most.y, this.shift.y)),
    };

    picture.style.transform =
      this.scale === 1 ? "" : `translate(${this.shift.x}px, ${this.shift.y}px) scale(${this.scale})`;
  }
}
