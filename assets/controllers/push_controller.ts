import { Controller } from "@hotwired/stimulus";

type State = "unsupported" | "blocked" | "off" | "on";

/*
 * Notifications on this device: asks the browser for its permission and its address at the push service,
 * and tells Lares. The browser's word counts: when it and Lares disagree on whether this device takes
 * notifications, Lares is told what the browser says.
 */
export default class extends Controller<HTMLElement> {
  static override targets = ["state"];
  static override values = {
    key: String,
    token: String,
    known: Boolean,
    allowUrl: String,
    stopUrl: String,
    testUrl: String,
    said: Object,
  };

  declare readonly stateTargets: HTMLElement[];
  declare readonly keyValue: string;
  declare readonly tokenValue: string;
  declare readonly knownValue: boolean;
  declare readonly allowUrlValue: string;
  declare readonly stopUrlValue: string;
  declare readonly testUrlValue: string;
  declare readonly saidValue: Record<string, string>;

  override connect(): void {
    void this.look();
  }

  allow(): void {
    void this.busyWith(this.subscribe());
  }

  stop(): void {
    void this.busyWith(this.unsubscribe());
  }

  test(): void {
    void this.busyWith(
      this.post(this.testUrlValue, {}).then((answer) => {
        const outcome = answer["outcome"];

        this.say(typeof outcome === "string" ? outcome : "failed");
      }),
    );
  }

  // A browser can take its time, the first time above all, when it has to make itself known to the push service.
  // Until it has answered, the buttons can not be pressed again.
  private async busyWith(work: Promise<void>): Promise<void> {
    const buttons = [...this.element.querySelectorAll("button")];

    this.element.setAttribute("aria-busy", "true");
    for (const button of buttons) {
      button.disabled = true;
    }

    try {
      await work;
    } finally {
      this.element.removeAttribute("aria-busy");
      for (const button of buttons) {
        button.disabled = false;
      }
    }
  }

  private async look(): Promise<void> {
    const registration = await this.registration();

    if (registration === null) {
      this.show("unsupported");

      return;
    }

    if (Notification.permission === "denied") {
      this.show("blocked");

      return;
    }

    const subscription = await registration.pushManager.getSubscription();

    if (subscription !== null && Notification.permission === "granted") {
      if (!this.knownValue) {
        await this.post(this.allowUrlValue, subscription.toJSON());
      }

      this.show("on");

      return;
    }

    if (this.knownValue) {
      await this.post(this.stopUrlValue, {});
    }

    this.show("off");
  }

  private async subscribe(): Promise<void> {
    const registration = await this.registration();

    if (registration === null) {
      this.show("unsupported");

      return;
    }

    const permission = await Notification.requestPermission();

    if (permission !== "granted") {
      this.show(permission === "denied" ? "blocked" : "off");

      return;
    }

    try {
      const subscription = await this.subscription(registration);
      const answer = await this.post(this.allowUrlValue, subscription.toJSON());

      this.show(answer["state"] === "on" ? "on" : "off");
      this.say(answer["state"] === "on" ? "allowed" : "failed");
    } catch {
      this.show("off");
      this.say("failed");
    }
  }

  // A subscription made with another key than today's can not be used: it is given up and made anew.
  private async subscription(registration: ServiceWorkerRegistration): Promise<PushSubscription> {
    const options = { userVisibleOnly: true, applicationServerKey: this.keyValue };

    try {
      return await registration.pushManager.subscribe(options);
    } catch {
      const stale = await registration.pushManager.getSubscription();
      await stale?.unsubscribe();

      return registration.pushManager.subscribe(options);
    }
  }

  private async unsubscribe(): Promise<void> {
    const registration = await this.registration();
    const subscription = await registration?.pushManager.getSubscription();

    await subscription?.unsubscribe();
    await this.post(this.stopUrlValue, {});
    this.show("off");
    this.say("stopped");
  }

  // The installed app's worker is what receives a notification: without one, as in development, there are none.
  private async registration(): Promise<ServiceWorkerRegistration | null> {
    if (!("serviceWorker" in navigator) || !("PushManager" in window) || !("Notification" in window)) {
      return null;
    }

    return (await navigator.serviceWorker.getRegistration()) ?? null;
  }

  private async post(url: string, body: object): Promise<Record<string, unknown>> {
    try {
      const response = await fetch(url, {
        method: "POST",
        headers: { "Content-Type": "application/json", Accept: "application/json" },
        body: JSON.stringify({ ...body, _token: this.tokenValue }),
      });
      const answer: unknown = await response.json();

      return typeof answer === "object" && answer !== null ? { ...answer } : {};
    } catch {
      return {};
    }
  }

  private show(state: State): void {
    for (const part of this.stateTargets) {
      part.hidden = part.dataset["state"] !== state;
    }
  }

  private say(what: string): void {
    const text = this.saidValue[what] ?? "";

    window.dispatchEvent(new CustomEvent("message:show", { detail: { text } }));
  }
}
