// The nodes that open no scope: imports and exports, declarations, members, properties, identifiers.
import { isDeclared } from "./globals.js";

const nothing = () => {};

export const simpleHandlers = {
  ImportDeclaration: nothing,
  ImportSpecifier: nothing,
  ExportAllDeclaration: nothing,
  BreakStatement: nothing,
  ContinueStatement: nothing,
  MetaProperty: nothing,
  ExportNamedDeclaration(node, scopes, w) {
    if (node.declaration) w.walk(node.declaration, scopes);
    else for (const sp of node.specifiers) if (!node.source) w.walk(sp.local, scopes);
  },
  VariableDeclaration(node, scopes, w) {
    node.declarations.forEach((d) => { w.walkPatternDefaults(d.id, scopes); w.walk(d.init, scopes); });
  },
  MemberExpression(node, scopes, w) {
    w.walk(node.object, scopes);
    if (node.computed) w.walk(node.property, scopes);
  },
  Property(node, scopes, w) {
    if (node.computed) w.walk(node.key, scopes);
    w.walk(node.value, scopes);
  },
  LabeledStatement(node, scopes, w) {
    w.walk(node.body, scopes);
  },
  Identifier(node, scopes, w) {
    if (!isDeclared(scopes, node.name)) w.missing.add(node.name);
  },
};
