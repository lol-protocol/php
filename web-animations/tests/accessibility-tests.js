// Suite manual: accesibilidad (WCAG 2.1 AA) medida sobre las páginas abiertas, no sobre su texto.
class AccessibilityTestSuite extends SuiteBase {
  title = '🎯 Accesibilidad';

  static MIN_CONTRAST = 4.5; // WCAG AA para texto normal

  async runAll() {
    const css = await this.text('../src/helpers/common.css');
    const pages = {}; // id → lo que se mide con la página abierta
    await Promise.all(this.ids.map(async id => {
      pages[id] = await this.withFrame(SuiteBase.urlOf(id), doc => ({
        lang: doc.documentElement.lang,
        viewport: Boolean(doc.querySelector('meta[name="viewport"]')),
        pausable: this.changesOnClick(doc.querySelector('.control-btn')),
        contrast: Math.min(...['.info-panel', '.control-btn'].map(s => AccessibilityTestSuite.contrastOf(doc.querySelector(s)))),
      }));
    }));
    const idsWith = (isWrong) => this.ids.filter(id => isWrong(pages[id]));

    await this.check('Movimiento', 'common.css respeta prefers-reduced-motion', () => css.includes('prefers-reduced-motion') ? '' : 'sin @media (prefers-reduced-motion)');
    await this.check('Movimiento', 'Todas se pueden pausar', () => idsWith(p => !p.pausable));
    await this.check('Teclado', 'El botón de pausa muestra el foco', () => css.includes('.control-btn:focus-visible') ? '' : 'sin .control-btn:focus-visible');
    await this.check('Contraste', `Panel y botón llegan a ${AccessibilityTestSuite.MIN_CONTRAST}:1`,
      () => idsWith(p => p.contrast < AccessibilityTestSuite.MIN_CONTRAST).map(id => `${id} (${pages[id].contrast.toFixed(2)})`));
    await this.check('Página', 'Todas declaran su idioma', () => idsWith(p => !p.lang));
    await this.check('Página', 'Todas declaran el viewport', () => idsWith(p => !p.viewport));

    await this.withFrame(`${SuiteBase.ANIMATIONS_URL}index.html`, async (doc) => {
      await this.check('Galería', 'Todos los botones tienen nombre', () => [...doc.querySelectorAll('button')]
        .filter(b => !b.getAttribute('aria-label') && !/[\p{L}\p{N}]/u.test(b.textContent)).map(b => b.className));
      await this.check('Galería', 'Usa etiquetas semánticas', () => ['header', 'main', 'section', 'footer'].filter(tag => !doc.querySelector(tag)));
      await this.check('Galería', `Los textos, también los del modal, llegan a ${AccessibilityTestSuite.MIN_CONTRAST}:1`, async () => {
        doc.querySelector('.view-details-btn').click();
        await new Promise(resolve => setTimeout(resolve, 500)); // el modal aparece poco a poco
        const texts = [...doc.querySelectorAll('body :not(script, .card-letter)')].filter(el => [...el.childNodes].some(n => n.nodeType === Node.TEXT_NODE && n.data.trim()));
        const low = texts.filter(el => AccessibilityTestSuite.contrastOf(el) < AccessibilityTestSuite.MIN_CONTRAST);
        return [...new Set(low.map(el => el.className || el.tagName.toLowerCase()))];
      });
    });

    this.printResults();
    return this.results;
  }

  changesOnClick(button) {
    const before = button?.textContent;
    button?.click();
    return Boolean(button) && button.textContent !== before;
  }

  // El peor contraste entre el texto de un elemento y los fondos (color o degradado) que tiene detrás.
  static contrastOf(element) {
    const view = element.ownerDocument.defaultView;
    const layers = [];
    for (let el = element; el; el = el.parentElement) layers.unshift(view.getComputedStyle(el));
    const colorsIn = (text) => (text.match(/rgba?\([^)]*\)/g) ?? []).map(c => c.match(/[\d.]+/g).map(Number));
    const over = ([r, g, b, alpha = 1], base) => [r, g, b].map((channel, i) => channel * alpha + base[i] * (1 - alpha));

    let backgrounds = [[255, 255, 255]];
    for (const style of layers) {
      for (const colors of [colorsIn(style.backgroundColor), colorsIn(style.backgroundImage)]) {
        if (colors.length) backgrounds = backgrounds.flatMap(base => colors.map(color => over(color, base)));
      }
    }
    const opacity = layers.slice(1).reduce((total, style) => total * style.opacity, 1);
    const luminance = (rgb) => {
      const [r, g, b] = rgb.map(v => v / 255).map(v => v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4);
      return 0.2126 * r + 0.7152 * g + 0.0722 * b;
    };
    return Math.min(...backgrounds.map(background => {
      const [r, g, b, alpha = 1] = colorsIn(layers.at(-1).color)[0];
      const text = over([r, g, b, alpha * opacity], background);
      const [light, dark] = [luminance(text), luminance(background)].sort((a, b) => b - a);
      return (light + 0.05) / (dark + 0.05);
    }));
  }
}
