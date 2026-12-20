const noteLanguage = (): void => {
  try {
    localStorage.setItem("lares.language", document.documentElement.lang);
  } catch {
    // A browser that keeps nothing: the "not at home" page then goes by the browser's own language.
  }
};

// What the installed app needs from every page: the worker that answers when Lares can not be reached
// (`public/sw.js`), and the language of this page, which the "not at home" page speaks later.
export const install = (): void => {
  noteLanguage();
  document.addEventListener("turbo:load", noteLanguage);

  // Not in development: Vite reloads the page there by itself, and a worker in between serves stale pages.
  if (import.meta.env.PROD && "serviceWorker" in navigator) {
    void navigator.serviceWorker.register("/sw.js");
  }
};
