// Pure filtering engine (no DOM): tokenised multi-field search + faceted filters. The code lives in filters/.
// A module config describes what can be searched and filtered (see filters/search.js and filters/state.js).
export * from "./filters/search.js";
export * from "./filters/facets.js";
export * from "./filters/state.js";
