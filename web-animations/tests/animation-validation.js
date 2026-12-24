// Suite manual: los archivos de las animaciones, los compartidos y la documentación están y se enlazan bien.
class AnimationTestSuite extends SuiteBase {
  title = '🧪 Validación de animaciones';

  static SHARED_FILES = ['common.css', 'common.js', 'animation-templates.js'].map(file => `../src/helpers/${file}`);
  static DOCS = ['guides/dry-guide.md', 'guides/modules.md', 'analysis/errors-found.md'].map(file => `../docs/${file}`);

  async runAll() {
    const page = (id) => this.text(SuiteBase.urlOf(id));

    await this.check('Datos', 'catalog.js no repite ids', () => this.ids.filter((id, i) => this.ids.indexOf(id) !== i));
    await this.check('Carga', `Las ${this.ids.length} animaciones cargan`, () => this.idsWhere(id => page(id).then(() => false, () => true)));
    await this.check('DOM', 'Todas tienen panel de información y botón de pausa',
      () => this.idsWhere(async id => !/class="info-panel"/.test(await page(id)) || !/class="control-btn"/.test(await page(id))));
    await this.check('Imports', 'Todas cargan common.css, common.js y su propio script', () => this.idsWhere(async id => {
      const html = await page(id);
      return !['common.css', 'common.js', `animacion-${id}.js`].every(file => html.includes(file));
    }));
    await this.check('Galería', 'index.html muestra una tarjeta por animación', () => this.withFrame(`${SuiteBase.ANIMATIONS_URL}index.html`, (doc) => {
      const cards = doc.querySelectorAll('[data-anim-id]').length;
      return cards === this.ids.length ? '' : `${cards} tarjetas para ${this.ids.length} animaciones`;
    }));
    await this.check('Recursos', 'Están los archivos compartidos', () => this.missing(AnimationTestSuite.SHARED_FILES));
    await this.check('CSS', 'common.css no tiene valores con 3 decimales', async () =>
      (await this.text('../src/helpers/common.css')).match(/\d*\.\d{3,}(?=\s|[;,)%]|px|r?em|v[hw]|m?s\b)/g));
    await this.check('Documentación', 'Están las guías', () => this.missing(AnimationTestSuite.DOCS));

    this.printResults();
    return this.results;
  }

  async missing(files) {
    const absent = await Promise.all(files.map(file => this.text(file).then(() => false, () => true)));
    return files.filter((_, i) => absent[i]);
  }
}
