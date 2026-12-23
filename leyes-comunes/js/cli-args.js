// Lectura de la línea de comandos que comparten los scripts: opciones `--nombre=valor`, banderas `--nombre` y
// posicionales. Dos formas: `cliArgs` (suelta: lo desconocido se ignora) y `parseStrict` (falla ante lo desconocido).

/**
 * Lectura suelta de `argv`.
 * @returns {{positional: string[], option: (name: string) => string | undefined, list: (name: string) => string[], has: (flag: string) => boolean, dry: boolean}}
 */
export function cliArgs(argv) {
  const positional = argv.filter((a) => !a.startsWith("--"));
  const option = (name) => argv.find((a) => a.startsWith(`--${name}=`))?.slice(name.length + 3);
  /** `--only=us, CA` → ["us", "ca"] (en minúsculas, sin vacíos). */
  const list = (name) => splitList(option(name));
  const has = (flag) => argv.includes(`--${flag}`);
  /** Solo contar o informar, sin escribir. Vale `--dry-run`, como en cache-texts: ignorarla escribía los archivos. */
  const dry = has("dry") || has("dry-run");
  return { positional, option, list, has, dry };
}

/** `"us, CA,,"` → ["us", "ca"]; sin valor, []. */
export function splitList(text) {
  return (text ?? "").split(",").map((s) => s.trim().toLowerCase()).filter(Boolean);
}

/**
 * Lectura estricta: cada argumento tiene que coincidir con una regla, o se lanza `unknown option`.
 * @param {string[]} argv
 * @param {object} defaults valores iniciales de las opciones
 * @param {Array<[string | RegExp, (options: object, match: string[]) => void]>} rules
 *   una cadena coincide con el argumento entero; una expresión regular recibe su resultado (`match[1]`…)
 */
export function parseStrict(argv, defaults, rules) {
  const options = { ...defaults };
  for (const arg of argv) {
    const hit = rules.find(([pattern]) => (typeof pattern === "string" ? pattern === arg : pattern.test(arg)));
    if (!hit) throw new Error(`unknown option ${arg}`);
    const [pattern, apply] = hit;
    apply(options, typeof pattern === "string" ? [arg] : arg.match(pattern));
  }
  return options;
}
