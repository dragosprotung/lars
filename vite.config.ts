import tailwindcss from "@tailwindcss/vite";
import { defineConfig } from "vite";
import symfonyPlugin from "vite-plugin-symfony";

export default defineConfig({
  plugins: [
    tailwindcss(),
    symfonyPlugin({
      stimulus: true,
      // In development the browser reaches Vite through Caddy, on the app's own origin.
      originOverride: "https://lares.local",
      refresh: ["src/**/*.twig"],
    }),
  ],
  build: {
    rolldownOptions: {
      input: {
        app: "./assets/app.ts",
        // An entry of its own, so the page links the stylesheet and waits for it.
        // Imported from app.ts, Vite's dev server would add it by script, after the first paint.
        styles: "./assets/styles/app.css",
      },
    },
  },
  server: {
    host: "0.0.0.0",
    port: 5173,
    strictPort: true,
    allowedHosts: ["lares.local", "node"],
    hmr: {
      host: "lares.local",
      protocol: "wss",
      clientPort: 443,
    },
  },
});
