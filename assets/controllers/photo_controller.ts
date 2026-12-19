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
export default class extends Controller<HTMLElement> {
  static override targets = ["backdrop", "meta", "caption", "another"];
  static override values = { url: String };

  declare readonly backdropTarget: HTMLElement;
  declare readonly metaTarget: HTMLElement;
  declare readonly captionTarget: HTMLElement;
  declare readonly anotherTarget: HTMLButtonElement;
  declare readonly urlValue: string;

  private current: string | null = null;
  private loading = false;

  override connect(): void {
    void this.load();
  }

  another(): void {
    void this.load();
  }

  // N shows another photo, when there is one.
  key(event: KeyboardEvent): void {
    if (event.code !== "KeyN" || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey || event.repeat) {
      return;
    }

    if (event.target instanceof HTMLElement && event.target.closest("input, textarea, select, [contenteditable]")) {
      return;
    }

    if (this.anotherTarget.hidden || document.querySelector("dialog[open]") !== null) {
      return;
    }

    event.preventDefault();
    void this.load();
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
      this.captionTarget.textContent = photo.caption;
      this.anotherTarget.hidden = !photo.more;
      this.metaTarget.hidden = false;
    } catch {
      // Without a photo for today Home keeps its own picture; after a first one, that one stays.
      if (this.current === null) {
        this.metaTarget.hidden = true;
        this.clear();
      }
    } finally {
      this.loading = false;
      this.anotherTarget.classList.remove("is-busy");
    }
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
