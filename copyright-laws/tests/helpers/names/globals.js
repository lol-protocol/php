
// What a browser module can use without importing it, beyond what Node already has in globalThis.
export const BROWSER_GLOBALS = new Set([
  "document", "window", "location", "navigator", "history", "matchMedia", "alert", "confirm", "localStorage",
  "sessionStorage", "requestAnimationFrame", "cancelAnimationFrame", "getComputedStyle", "HTMLElement",
  "Element", "Node", "DOMParser", "CSS", "ResizeObserver", "IntersectionObserver", "MutationObserver",
  "Option", "requestIdleCallback", "scrollTo", "innerWidth", "innerHeight",
]);

/** Declared in one of the scopes, a Node or browser global, or one of the two names every function has. */
export const isDeclared = (scopes, name) =>
  scopes.some((s) => s.has(name)) || name in globalThis || BROWSER_GLOBALS.has(name) || name === "undefined" || name === "arguments";
