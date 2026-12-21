/// <reference types="vite-plugin-symfony/stimulus/env" />

// Turbo ships no types of its own. This is the one thing of it a script here calls.
declare module "@hotwired/turbo" {
  export function visit(location: string, options?: { action?: "advance" | "replace"; frame?: string }): void;
}
