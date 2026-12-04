// Names that are used but declared nowhere in a module's source.
import { scopeHandlers } from "./handlers-scope.js";
import { simpleHandlers } from "./handlers-simple.js";

const HANDLERS = { ...scopeHandlers, ...simpleHandlers };

/** `parse` is acorn's: this folder has no packages of its own, each module passes the one it installed. */
export function undefinedNames(source, parse) {
  const ast = parse(source, { ecmaVersion: "latest", sourceType: "module", allowHashBang: true });
  const w = { missing: new Set() };

  w.walk = (node, scopes) => {
    if (!node || typeof node.type !== "string") return;
    const handler = HANDLERS[node.type];
    if (handler) return handler(node, scopes, w);
    for (const key of Object.keys(node)) {
      const child = node[key];
      if (Array.isArray(child)) child.forEach((c) => w.walk(c, scopes));
      else if (child && typeof child.type === "string") w.walk(child, scopes);
    }
  };
  w.visitAll = (list, scopes) => list.forEach((n) => w.walk(n, scopes));

  /** Default values inside a binding pattern are expressions that use names. */
  w.walkPatternDefaults = (pattern, scopes) => {
    if (!pattern) return;
    if (pattern.type === "AssignmentPattern") { w.walk(pattern.right, scopes); w.walkPatternDefaults(pattern.left, scopes); }
    else if (pattern.type === "ObjectPattern") pattern.properties.forEach((p) => { if (p.computed) w.walk(p.key, scopes); w.walkPatternDefaults(p.type === "RestElement" ? p.argument : p.value, scopes); });
    else if (pattern.type === "ArrayPattern") pattern.elements.forEach((e) => w.walkPatternDefaults(e, scopes));
    else if (pattern.type === "RestElement") w.walkPatternDefaults(pattern.argument, scopes);
  };

  w.walk(ast, []);
  return [...w.missing].sort();
}
