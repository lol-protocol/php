// Suite manual: rendimiento medido en este equipo y este navegador.
class PerformanceTestSuite extends SuiteBase {
  title = '🚀 Rendimiento';

  static SAMPLE = ['a', 'b', 'd', 'f', 'g', 'k', 'o', 'p', 'w', 'y', 'aa', 'ae', 'ai']; // no todas, para no tardar
  static GOOD_FPS = 50;
  static MIN_FPS = 30;
  static MAX_MEMORY_GROWTH = 20; // % tras abrir y cerrar cinco veces la misma página

  async runAll({ sample = PerformanceTestSuite.SAMPLE, duration = 1000 } = {}) {
    const measured = [];
    for (const id of sample) {
      const url = SuiteBase.urlOf(id);
      const start = performance.now();
      await this.withFrame(url, async (doc) => {
        const loadMs = performance.now() - start;
        const fps = await this.measureFPS(duration);
        const clickMs = await this.measureClick(doc.querySelector('.control-btn'));
        measured.push({ id, fps, loadMs, clickMs });
        this.recordFPS(`animacion-${id}`, fps, `carga ${loadMs.toFixed(0)} ms, respuesta al botón ${clickMs.toFixed(0)} ms`);
      });
    }

    const alone = await this.measureFPS(duration);
    const together = await this.withFrames(sample.slice(0, 5), () => this.measureFPS(duration));
    const drop = Math.max(0, (alone - together) / alone * 100);
    this.recordFPS('Varias animaciones a la vez', together, `${drop.toFixed(0)}% menos que sin ninguna (${alone.toFixed(0)} FPS)`);

    await this.check('Memoria', 'Abrir y cerrar una animación no la acumula', () => this.memoryGrowth(sample[0]), 'WARN');

    const by = (key) => [...measured].sort((a, b) => b[key] - a[key]);
    this.results.summary = {
      avgFps: +(measured.reduce((sum, m) => sum + m.fps, 0) / measured.length).toFixed(1),
      slowestAnimation: by('fps').at(-1).id,
      slowestLoad: by('loadMs')[0].id,
    };
    this.results.measurements = measured;
    this.printResults();
    return this.results;
  }

  recordFPS(test, fps, detail) {
    const { GOOD_FPS, MIN_FPS } = PerformanceTestSuite;
    this.record(fps >= GOOD_FPS ? 'PASS' : fps >= MIN_FPS ? 'WARN' : 'FAIL', 'FPS', test, `${fps.toFixed(0)} FPS, ${detail}`);
  }

  nextFrame() {
    return new Promise(resolve => requestAnimationFrame(resolve));
  }

  // Cuadros por segundo durante `duration` ms. Los iframes comparten hilo con esta página: si ellos se atrasan, ella también.
  async measureFPS(duration) {
    const start = await this.nextFrame();
    let frames = 0;
    let now = start;
    while (now - start < duration) {
      now = await this.nextFrame();
      frames++;
    }
    return frames * 1000 / (now - start);
  }

  // Desde el clic hasta que el cambio se ha pintado.
  async measureClick(button) {
    const start = performance.now();
    button.click();
    await this.nextFrame();
    await this.nextFrame();
    return performance.now() - start;
  }

  // Abre todas a la vez, anidando un withFrame dentro de otro.
  withFrames([id, ...rest], use) {
    return id ? this.withFrame(SuiteBase.urlOf(id), () => this.withFrames(rest, use)) : use();
  }

  async memoryGrowth(id) {
    if (!performance.memory) return 'este navegador no da la memoria (solo Chromium)';
    const before = performance.memory.usedJSHeapSize;
    for (let i = 0; i < 5; i++) await this.withFrame(SuiteBase.urlOf(id), () => this.nextFrame());
    window.gc?.(); // solo si Chromium se abrió con --js-flags=--expose-gc
    const growth = (performance.memory.usedJSHeapSize - before) / before * 100;
    return growth > PerformanceTestSuite.MAX_MEMORY_GROWTH ? `creció ${growth.toFixed(0)}%` : '';
  }
}
