// Declarations that belong to a scope.
import { patternNames } from "./patterns.js";

/** Declarations that belong to this scope: its own let/const/class/function/import, plus var of the function. */
export function declare(scope, statements, { isFunctionBody }) {
  const visitVar = (node) => {
    if (!node || typeof node.type !== "string") return;
    if (/Function/.test(node.type)) return; // another function has its own vars
    if (node.type === "VariableDeclaration" && node.kind === "var") for (const d of node.declarations) patternNames(d.id).forEach((n) => scope.add(n));
    for (const key of Object.keys(node)) {
      const child = node[key];
      if (Array.isArray(child)) child.forEach(visitVar);
      else if (child && typeof child.type === "string") visitVar(child);
    }
  };
  for (const s of statements) {
    if (s.type === "VariableDeclaration" && s.kind !== "var") for (const d of s.declarations) patternNames(d.id).forEach((n) => scope.add(n));
    else if (s.type === "FunctionDeclaration" || s.type === "ClassDeclaration") scope.add(s.id.name);
    else if (s.type === "ImportDeclaration") for (const sp of s.specifiers) scope.add(sp.local.name);
    else if ((s.type === "ExportNamedDeclaration" || s.type === "ExportDefaultDeclaration") && s.declaration) declare(scope, [s.declaration], { isFunctionBody: false });
  }
  if (isFunctionBody) statements.forEach(visitVar);
}
