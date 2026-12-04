// The nodes that open a scope: the program, functions, blocks, loops, catch, switch and classes.
// Each handler is called as handler(node, scopes, walker) and walks what is inside.
import { declare } from "./declare.js";
import { patternNames } from "./patterns.js";

export const scopeHandlers = {
  Program(node, scopes, w) {
    const scope = new Set();
    declare(scope, node.body, { isFunctionBody: true });
    w.visitAll(node.body, [...scopes, scope]);
  },
  FunctionDeclaration: functionNode,
  FunctionExpression: functionNode,
  ArrowFunctionExpression: functionNode,
  BlockStatement: blockNode,
  StaticBlock: blockNode,
  ForStatement: loopNode,
  ForInStatement: loopNode,
  ForOfStatement: loopNode,
  CatchClause(node, scopes, w) {
    const scope = new Set(patternNames(node.param));
    w.walk(node.body, [...scopes, scope]);
  },
  SwitchStatement(node, scopes, w) {
    w.walk(node.discriminant, scopes);
    const scope = new Set();
    declare(scope, node.cases.flatMap((c) => c.consequent), { isFunctionBody: false });
    node.cases.forEach((c) => { w.walk(c.test, [...scopes, scope]); w.visitAll(c.consequent, [...scopes, scope]); });
  },
  ClassDeclaration: classNode,
  ClassExpression: classNode,
};

function functionNode(node, scopes, w) {
  const scope = new Set(node.params.flatMap((p) => patternNames(p)));
  if (node.type === "FunctionExpression" && node.id) scope.add(node.id.name);
  const inner = [...scopes, scope];
  node.params.forEach((p) => { if (p.type === "AssignmentPattern") w.walk(p.right, inner); if (p.type !== "Identifier") w.walkPatternDefaults(p, inner); });
  if (node.body.type === "BlockStatement") {
    declare(scope, node.body.body, { isFunctionBody: true });
    w.visitAll(node.body.body, inner);
  } else w.walk(node.body, inner);
}

function blockNode(node, scopes, w) {
  const scope = new Set();
  declare(scope, node.body, { isFunctionBody: false });
  w.visitAll(node.body, [...scopes, scope]);
}

function loopNode(node, scopes, w) {
  const scope = new Set();
  const head = node.type === "ForStatement" ? node.init : node.left;
  if (head && head.type === "VariableDeclaration") for (const d of head.declarations) patternNames(d.id).forEach((n) => scope.add(n));
  const inner = [...scopes, scope];
  for (const key of ["init", "test", "update", "left", "right", "body"]) {
    const child = node[key];
    if (!child) continue;
    if (child.type === "VariableDeclaration") child.declarations.forEach((d) => { w.walkPatternDefaults(d.id, inner); w.walk(d.init, inner); });
    else w.walk(child, inner);
  }
}

function classNode(node, scopes, w) {
  const scope = new Set(node.id ? [node.id.name] : []);
  const inner = [...scopes, scope];
  w.walk(node.superClass, inner);
  node.body.body.forEach((m) => { if (m.computed) w.walk(m.key, inner); w.walk(m.value, inner); if (m.type === "StaticBlock") w.walk(m, inner); });
}
