import { registerControllers, startStimulusApp } from "vite-plugin-symfony/stimulus/helpers";

// Starts Stimulus with the UX packages' controllers listed in controllers.json.
// `app` has to stay a variable at the top of this file: in development the Vite plugin appends a line that reads it by name, for hot reload.
const app = startStimulusApp();

registerControllers(
  app,
  import.meta.glob<StimulusControllerInfosImport>("./controllers/*_controller.ts", {
    query: "?stimulus",
    eager: true,
  }),
);

// The Toolkit's controllers are pulled as upstream ships them, so they keep a folder of their own.
registerControllers(
  app,
  import.meta.glob<StimulusControllerInfosImport>("./toolkit/controllers/*_controller.js", {
    query: "?stimulus",
    eager: true,
  }),
);
