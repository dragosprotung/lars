// @ts-check

/*
 * The worker of the installed app. It has one job: when a page of Lares can not be fetched, which is what
 * happens away from home and off the VPN, it answers with the "not at home" page it kept beforehand.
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
