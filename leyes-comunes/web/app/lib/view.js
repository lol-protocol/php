// Pieces of the view that privacy-laws/ and copyright-laws/ share as identical copies (leyes-comunes/comprobar-copias.js
// keeps them equal). What differs between the two modules (columns, filters, cards, figure texts) stays in each
// module's main file and in lib/domain.js. The code lives in lib/view/; this file only gathers it.
export * from "./view/state.js";
export * from "./view/values.js";
export * from "./view/source.js";
export * from "./view/history.js";
export * from "./view/details.js";
export * from "./view/selection.js";
export * from "./view/chips.js";
export * from "./view/comparison.js";
