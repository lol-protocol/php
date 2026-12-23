// Base de las suites manuales (las que se abren desde tests/index.html): lleva la cuenta, imprime y exporta.
// Cada suite solo define `title` y `runAll()`, y anota cada comprobación con `check()`.
class SuiteBase {
  static ICONS = { PASS: '✅', FAIL: '❌', WARN: '⚠️' };
  static ANIMATIONS_URL = '../src/animations/';

  title = 'Suite manual';
  results = { passed: 0, failed: 0, warnings: 0, tests: [] };
  ids = getAllAnimations().map(anim => anim.id); // de data/catalog.js
  #texts = new Map();

  static urlOf(id) {
    return `${SuiteBase.ANIMATIONS_URL}animacion-${id}.html`;
  }

  // El texto de un archivo; cada uno se pide una sola vez.
  text(url) {
    if (!this.#texts.has(url)) {
      this.#texts.set(url, fetch(url).then(response => {
        if (!response.ok) throw new Error(`${url} responde ${response.status}`);
        return response.text();
      }));
    }
    return this.#texts.get(url);
  }

  // Abre una página en un iframe a la vista (con display:none el navegador ni la anima), la usa y la quita.
  async withFrame(url, use) {
    const frame = document.createElement('iframe');
    frame.className = 'suite-frame';
    frame.src = url;
    const loaded = new Promise(resolve => { frame.onload = resolve; });
    document.body.appendChild(frame);
    try {
      await loaded;
      return await use(frame.contentDocument);
    } finally {
      frame.remove();
    }
  }

  // Los ids para los que `isWrong(id)` da verdadero.
  async idsWhere(isWrong) {
    const wrong = await Promise.all(this.ids.map(isWrong));
    return this.ids.filter((_, i) => wrong[i]);
  }

  record(status, category, test, message = '') {
    this.results[{ PASS: 'passed', FAIL: 'failed', WARN: 'warnings' }[status]]++;
    this.results.tests.push({ status, category, test, message });
  }

  // `findProblem` devuelve lo que está mal (texto o lista) o nada si todo va bien. Un error también es un fallo.
  async check(category, test, findProblem, severity = 'FAIL') {
    try {
      const problem = [await findProblem() ?? []].flat().join(', ');
      this.record(problem ? severity : 'PASS', category, test, problem);
    } catch (err) {
      this.record('FAIL', category, test, err.message);
    }
  }

  get successRate() {
    const total = this.results.tests.length;
    return total ? (this.results.passed / total * 100).toFixed(1) : '0.0';
  }

  printResults() {
    const { passed, failed, warnings, tests } = this.results;
    console.log(`📊 ${this.title}: ${passed} bien, ${failed} mal, ${warnings} avisos (${this.successRate}%)`);
    tests.forEach(t => console.log(`${SuiteBase.ICONS[t.status]} [${t.category}] ${t.test}${t.message ? ` — ${t.message}` : ''}`));
  }

  exportJSON() {
    return JSON.stringify({ title: this.title, ...this.results }, null, 2);
  }

  // El informe que se ve en la página; exportHTML() lo guarda como documento suelto.
  renderHTML() {
    const { passed, failed, warnings, tests } = this.results;
    const stats = [['pass', passed, 'Pasaron'], ['fail', failed, 'Fallaron'], ['warn', warnings, 'Advertencias'], ['total', `${this.successRate}%`, 'Éxito']];
    return `
      <h2>${this.title}</h2>
      <div class="stats">${stats.map(([kind, value, label]) => `
        <div class="stat-box stat-${kind}"><div class="stat-number">${value}</div><div class="stat-label">${label}</div></div>`).join('')}
      </div>
      ${tests.map(t => `
      <div class="test-result ${t.status.toLowerCase()}">
        <div class="test-icon">${SuiteBase.ICONS[t.status]}</div>
        <div>
          <span class="test-category">${t.category}</span>
          <div class="test-name">${t.test}</div>
          ${t.message ? `<div class="test-message">${t.message}</div>` : ''}
        </div>
      </div>`).join('')}
      <div class="summary">${failed ? `⚠️ Hay ${failed} problema(s) que revisar` : '✨ Ningún fallo'}</div>`;
  }

  exportHTML() {
    const css = [...document.styleSheets].flatMap(sheet => [...sheet.cssRules]).map(rule => rule.cssText).join('\n');
    return `<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><title>${this.title}</title><style>${css}</style></head>
<body><div class="container"><p>Generado: ${new Date().toLocaleString('es-ES')}</p>${this.renderHTML()}</div></body>
</html>`;
  }
}
