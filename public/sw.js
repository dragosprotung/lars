// @ts-check

/*
 * The worker of the installed app. It has two jobs. When a page of Lares can not be fetched, which is what
 * happens away from home and off the VPN, it answers with the "not at home" page it kept beforehand.
 * And it shows the notifications Lares sends, and opens the screen one is about when it is pressed.
 * It keeps no other page and no data, and it leaves every request that is not the opening of a page alone.
 */

const worker = /** @type {ServiceWorkerGlobalScope} */ (/** @type {unknown} */ (self));

const KEPT = "lares-offline";
const PAGE = "/offline";

// A request that neither answers nor fails is given up on after this long.
const PATIENCE = 8_000;

// The kept page is fetched anew once it is this old, so a changed text arrives without a new worker.
const FRESH_FOR = 24 * 60 * 60 * 1_000;

const keep = async () => {
  const cache = await caches.open(KEPT);
  await cache.add(new Request(PAGE, { cache: "reload" }));
};

const keepFresh = async () => {
  const kept = await caches.match(PAGE);
  const age = Date.now() - Date.parse(kept?.headers.get("date") ?? "");

  // No copy, or one without a date, gives no number, and no number is not "fresh".
  if (!(age < FRESH_FOR)) {
    await keep().catch(() => undefined);
  }
};

/** @returns {Promise<never>} */
const patience = () =>
  new Promise((_resolve, reject) => {
    setTimeout(() => reject(new Error("Lares did not answer in time.")), PATIENCE);
  });

/** @param {FetchEvent} event */
const answer = async (event) => {
  try {
    // The request is passed on as it is: one that opens a page can not be made anew with a limit of its own.
    const response = await Promise.race([fetch(event.request), patience()]);
    event.waitUntil(keepFresh());

    return response;
  } catch (failure) {
    const kept = await caches.match(PAGE);

    if (kept === undefined) {
      throw failure;
    }

    return kept;
  }
};

worker.addEventListener("install", (event) => {
  event.waitUntil(keep().then(() => worker.skipWaiting()));
});

worker.addEventListener("activate", (event) => {
  event.waitUntil(worker.clients.claim());
});

worker.addEventListener("fetch", (event) => {
  // Only a page that someone opens. A form that is sent is left alone: sent twice, it would be done twice.
  if (event.request.mode !== "navigate" || event.request.method !== "GET") {
    return;
  }

  event.respondWith(answer(event));
});

/**
 * What Lares sent, as far as it can be read. Something is shown in any case:
 * a browser that is handed a message and shows nothing puts up a notice of its own.
 *
 * @param {PushMessageData | null} data
 * @returns {{ title: string, text: string, address: string, tag: string }}
 */
const said = (data) => {
  /** @type {unknown} */
  let sent = null;

  try {
    sent = data?.json() ?? null;
  } catch {
    sent = null;
  }

  const read = (/** @type {string} */ field, /** @type {string} */ otherwise) => {
    const value = typeof sent === "object" && sent !== null ? Reflect.get(sent, field) : undefined;

    return typeof value === "string" && value !== "" ? value : otherwise;
  };

  return { title: read("title", "Lares"), text: read("text", ""), address: read("address", "/"), tag: read("tag", "") };
};

worker.addEventListener("push", (event) => {
  const { title, text, address, tag } = said(event.data);

  event.waitUntil(
    worker.registration.showNotification(title, {
      body: text,
      icon: "/icon-192.png",
      badge: "/icon-192.png",
      data: { address },
      ...(tag === "" ? {} : { tag }),
    }),
  );
});

/** @param {string} address */
const lead = async (address) => {
  const wanted = new URL(address, worker.location.origin).href;
  const windows = await worker.clients.matchAll({ type: "window", includeUncontrolled: true });
  const [first] = windows;

  // A window of Lares that is open already is brought forward and taken there, so the app is not opened twice.
  if (first !== undefined) {
    await first.focus();
    await first.navigate(wanted).catch(() => undefined);

    return;
  }

  await worker.clients.openWindow(wanted);
};

worker.addEventListener("notificationclick", (event) => {
  /** @type {unknown} */
  const data = event.notification.data;
  const address = typeof data === "object" && data !== null ? Reflect.get(data, "address") : undefined;

  event.notification.close();
  event.waitUntil(lead(typeof address === "string" ? address : "/"));
});
