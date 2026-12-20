import { Controller } from "@hotwired/stimulus";

interface Photo {
  id: string;
  src: string;
  caption: string;
  portrait: boolean;
  more: boolean;
}

function isPhoto(value: unknown): value is Photo {
  return (
    typeof value === "object" &&
    value !== null &&
    "id" in value &&
    typeof value.id === "string" &&
    "src" in value &&
    typeof value.src === "string" &&
    "caption" in value &&
    typeof value.caption === "string" &&
    "portrait" in value &&
    typeof value.portrait === "boolean" &&
    "more" in value &&
    typeof value.more === "boolean"
  );
}

// Lays a photo of the day over Home's own picture, once the page has drawn: the page never waits for the library.
// The photo can be opened whole, on black over everything. The keys: N for another photo, F for the whole of it, Esc to close.
export default class extends Controller<HTMLElement> {
  static override targets = [
    "backdrop",
    "meta",
    "caption",
    "another",
    "keys",
    "viewer",
    "whole",
    "wholeCaption",
    "close",
  ];
  static override values = { url: String };

  declare readonly backdropTarget: HTMLElement;
  declare readonly metaTarget: HTMLElement;
  declare readonly captionTarget: HTMLElement;
  declare readonly anotherTarget: HTMLButtonElement;
  declare readonly keysTarget: HTMLElement;
  declare readonly viewerTarget: HTMLElement;
  declare readonly wholeTarget: HTMLImageElement;
  declare readonly wholeCaptionTarget: HTMLElement;
  declare readonly closeTarget: HTMLButtonElement;
  declare readonly urlValue: string;

  private current: string | null = null;
  private shown: { src: string; caption: string } | null = null;
  private opener: HTMLElement | null = null;
  private loading = false;

  override connect(): void {
    void this.load();
  }

  another(): void {
    void this.load();
  }

  // N shows another photo, when there is one. F opens the photo whole and closes it again, and so does Esc.
  key(event: KeyboardEvent): void {
    if (event.ctrlKey || event.metaKey || event.altKey || event.shiftKey || event.repeat) {
      return;
    }

    if (event.target instanceof HTMLElement && event.target.closest("input, textarea, select, [contenteditable]")) {
      return;
    }

    if (this.isOpen() && this.whileOpen(event)) {
      return;
    }

    if (document.querySelector("dialog[open]") !== null) {
      return;
    }

    if (event.code === "KeyF" && this.shown !== null) {
      event.preventDefault();
      this.toggle();
    }

    if (event.code === "KeyN" && !this.anotherTarget.hidden) {
      event.preventDefault();
      void this.load();
    }
  }

  open(): void {
    if (this.shown === null || this.isOpen()) {
      return;
    }

    this.wholeTarget.src = this.shown.src;
    this.wholeCaptionTarget.textContent = this.shown.caption;
    this.opener = document.activeElement instanceof HTMLElement ? document.activeElement : null;
    this.viewerTarget.hidden = false;
    this.closeTarget.focus();

    // The browser's own full screen, where it has one and lets us; without it the photo fills the window.
    const viewer: { requestFullscreen?: () => Promise<void> } = this.viewerTarget;
    void viewer.requestFullscreen?.().catch(() => undefined);
  }

  close(): void {
    if (!this.isOpen()) {
      return;
    }

    this.viewerTarget.hidden = true;
    if (document.fullscreenElement === this.viewerTarget) {
      void document.exitFullscreen();
    }
    this.dispatch("closed");

    this.opener?.focus();
    this.opener = null;
  }

  // A press on the black beside the photo. The picture's box is the whole screen, so what counts is where the photo is drawn in it.
  closeBeside(event: MouseEvent): void {
    if (event.target === this.viewerTarget || (event.target === this.wholeTarget && !this.isOnThePhoto(event))) {
      this.close();
    }
  }

  // Esc in full screen is the browser's: it leaves full screen, and the photo closes with it.
  left(): void {
    if (document.fullscreenElement === null) {
      this.close();
    }
  }

  // A new day has new photos, and yesterday's are no longer served.
  renew(): void {
    this.current = null;
    void this.load();
  }

  private async load(): Promise<void> {
    if (this.loading) {
      return;
    }

    this.loading = true;
    this.anotherTarget.classList.add("is-busy");

    try {
      const url = new URL(this.urlValue, window.location.href);
      if (this.current !== null) {
        url.searchParams.set("not", this.current);
      }

      const response = await fetch(url, { cache: "no-store", headers: { Accept: "application/json" } });
      const photo: unknown = response.status === 200 ? await response.json() : null;
      if (!isPhoto(photo)) {
        throw new Error(`No photo: ${response.status}`);
      }

      this.show(await this.decoded(photo.src), photo.portrait);
      this.current = photo.id;
      this.shown = { src: photo.src, caption: photo.caption };
      this.captionTarget.textContent = photo.caption;
      this.anotherTarget.hidden = !photo.more;
      this.metaTarget.hidden = false;
      this.keysTarget.hidden = false;

      if (this.isOpen()) {
        this.wholeTarget.src = photo.src;
        this.wholeCaptionTarget.textContent = photo.caption;
      }
    } catch {
      // Without a photo for today Home keeps its own picture; after a first one, that one stays.
      if (this.current === null) {
        this.shown = null;
        this.metaTarget.hidden = true;
        this.keysTarget.hidden = true;
        this.clear();
      }
    } finally {
      this.loading = false;
      this.anotherTarget.classList.remove("is-busy");
    }
  }

  private isOpen(): boolean {
    return !this.viewerTarget.hidden;
  }

  private isOnThePhoto(event: MouseEvent): boolean {
    const box = this.wholeTarget.getBoundingClientRect();
    const scale = Math.min(box.width / this.wholeTarget.naturalWidth, box.height / this.wholeTarget.naturalHeight);
    const width = this.wholeTarget.naturalWidth * scale;
    const height = this.wholeTarget.naturalHeight * scale;
    const left = box.left + (box.width - width) / 2;
    const top = box.top + (box.height - height) / 2;

    return (
      event.clientX >= left && event.clientX <= left + width && event.clientY >= top && event.clientY <= top + height
    );
  }

  private toggle(): void {
    if (this.isOpen()) {
      this.close();
    } else {
      this.open();
    }
  }

  // What a key does while the photo is open. True when that was all it does: only N goes on to its usual work.
  private whileOpen(event: KeyboardEvent): boolean {
    if (event.code === "Escape") {
      event.preventDefault();
      this.close();
    }

    // The only thing to reach by keyboard is the button that closes, so Tab stays on it.
    if (event.code === "Tab") {
      event.preventDefault();
      this.closeTarget.focus();
    }

    return event.code !== "KeyF" && event.code !== "KeyN";
  }

  // Decoded before it is shown, so the photo appears whole and not line by line.
  private async decoded(src: string): Promise<HTMLImageElement> {
    const image = new Image();
    image.src = src;
    await image.decode();

    return image;
  }

  // Each photo is a new layer faded in over the last; anything older than that is dropped.
  private show(image: HTMLImageElement, portrait: boolean): void {
    const layers = this.layers();
    for (const old of layers.slice(0, -1)) {
      old.remove();
    }

    const layer = document.createElement("div");
    layer.className = "home-photo";
    layer.dataset.shape = portrait ? "portrait" : "landscape";
    layer.style.setProperty("--aspect", String(image.naturalWidth / image.naturalHeight));

    for (const kind of ["home-shot-soft", "home-shot-sharp"]) {
      const copy = new Image();
      copy.className = `home-shot ${kind}`;
      copy.alt = "";
      copy.src = image.src;
      layer.append(copy);
    }

    this.backdropTarget.append(layer);
    // The layer has to be drawn once at nothing before it can fade in.
    layer.getBoundingClientRect();
    layer.classList.add("is-in");
  }

  private clear(): void {
    for (const layer of this.layers()) {
      layer.remove();
    }
  }

  private layers(): HTMLElement[] {
    return [...this.backdropTarget.querySelectorAll<HTMLElement>(".home-photo")];
  }
}
