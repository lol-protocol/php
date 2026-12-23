// Test Suite para Validación de Animaciones
class AnimationTestSuite extends SuiteBase {
  constructor() {
    super({
      titulo: '📊 RESULTADOS DE TESTS',
      tasa: 'Tasa de éxito',
      tituloHtml: 'Test Results - Animaciones Web',
      encabezado: '🧪 Resultados de Test Suite',
      subtitulo: 'Validación de Animaciones Web'
    });
  }

  // Test 1: Verificar que todas las animaciones cargan sin errores
  async testAnimationLoad() {
    const testName = 'Load Test: Todas las animaciones cargan correctamente';
    const failedLoads = await this.rutasQueFaltan(this.animations.map(anim => `../src/animations/animacion-${anim}.html`));

    if (failedLoads.length === 0) {
      this.passed('Load', testName);
    } else {
      this.failed('Load', testName, `Páginas que no cargan: ${failedLoads.join(', ')}`);
    }
  }

  // Test 2: Verificar que cada animación tiene el DOM necesario
  async testDOMStructure() {
    const testName = 'DOM Test: Estructura de elementos requerida';
    let domErrors = [];

    for (const anim of this.animations) {
      try {
        const response = await fetch(`../src/animations/animacion-${anim}.html`);
        const html = await response.text();

        // Verificar elementos clave
        if (!html.includes('fullscreen-container') && !html.includes('class="') && !html.includes('id="')) {
          domErrors.push(`${anim}: sin estructura de contenedor`);
        }
      } catch (err) {
        domErrors.push(`${anim}: error al leer HTML`);
      }
    }

    if (domErrors.length === 0) {
      this.passed('DOM', testName);
    } else {
      this.warning('DOM', testName, `Potenciales problemas de DOM: ${domErrors.length} animaciones`);
    }
  }

  // Test 3: Verificar imports de helpers
  async testHelperImports() {
    const testName = 'Import Test: Archivos common.css y common.js importados';
    let missingImports = [];

    for (const anim of this.animations) {
      try {
        const response = await fetch(`../src/animations/animacion-${anim}.html`);
        const html = await response.text();

        const hasCommonCss = html.includes('common.css');
        const hasCommonJs = html.includes('common.js') || html.includes('animacion-' + anim + '.js');

        if (!hasCommonCss || !hasCommonJs) {
          missingImports.push(anim);
        }
      } catch (err) {
        missingImports.push(anim);
      }
    }

    if (missingImports.length === 0) {
      this.passed('Import', testName);
    } else {
      this.failed('Import', testName, `Animaciones sin imports correcto: ${missingImports.join(', ')}`);
    }
  }

  // Test 4: Verificar que index.html existe y es válido
  async testIndexPage() {
    const testName = 'Index Test: Página de galería válida';
    try {
      const response = await fetch('../src/animations/index.html');
      if (!response.ok) {
        this.failed('Index', testName, 'index.html no accesible');
        return;
      }

      const html = await response.text();
      const hasAnimationCount = html.includes('36') || html.includes('animación');
      const hasFilters = html.includes('filter') || html.includes('search');

      if (hasAnimationCount && hasFilters) {
        this.passed('Index', testName);
      } else {
        this.warning('Index', testName, 'Posible información desactualizada en index.html');
      }
    } catch (err) {
      this.failed('Index', testName, 'Error al acceder a index.html');
    }
  }

  // Test 5: Verificar existencia de archivos CSS y JS
  async testResourceFiles() {
    const testName = 'Resources Test: Archivos CSS y JS existen';
    const missingResources = await this.rutasQueFaltan([
      '../src/helpers/common.css',
      '../src/helpers/common.js',
      '../src/helpers/animation-templates.js'
    ]);

    if (missingResources.length === 0) {
      this.passed('Resources', testName);
    } else {
      this.failed('Resources', testName, `Archivos faltantes: ${missingResources.join(', ')}`);
    }
  }

  // Test 6: Validación de CSS (sin 3 decimales)
  async testCSSValidation() {
    const testName = 'CSS Test: Sin valores de 3 decimales';
    let decimalErrors = [];

    try {
      const response = await fetch('../src/helpers/common.css');
      const css = await response.text();

      // Regex para encontrar valores con 3 decimales (0.xyz)
      const threeDecimalPattern = /[\s:]\d+\.\d{3}(?:\s|;|px|em|rem|%|vh|vw)/g;
      const matches = css.match(threeDecimalPattern);

      if (matches && matches.length > 0) {
        this.warning('CSS', testName, `Se encontraron ${matches.length} valores con 3 decimales`);
      } else {
        this.passed('CSS', testName);
      }
    } catch (err) {
      this.warning('CSS', testName, 'No se pudo validar CSS');
    }
  }

  // Test 7: Verificar catalog.js
  async testDataFile() {
    const testName = 'Data Test: Archivo catalog.js contiene 36 animaciones';
    try {
      const response = await fetch('../data/catalog.js');
      if (!response.ok) {
        this.failed('Data', testName, 'catalog.js no accesible');
        return;
      }

      const js = await response.text();
      const initialCount = (js.match(/id: '/g) || []).length;

      if (initialCount >= 36) {
        this.passed('Data', testName);
      } else {
        this.failed('Data', testName, `Solo se encontraron ${initialCount} animaciones en catalog.js`);
      }
    } catch (err) {
      this.failed('Data', testName, 'Error al leer catalog.js');
    }
  }

  // Test 8: Verificar que documentación existe
  async testDocumentation() {
    const testName = 'Documentation Test: Archivos de documentación existen';
    const missingDocs = await this.rutasQueFaltan([
      '../docs/guides/dry-guide.md',
      '../docs/guides/modulos.md',
      '../docs/analysis/errors_found.md'
    ]);

    if (missingDocs.length === 0) {
      this.passed('Documentation', testName);
    } else {
      this.warning('Documentation', testName, `Documentos no encontrados: ${missingDocs.length}`);
    }
  }

  // Ejecutar todos los tests
  async runAll() {
    console.log('🧪 Iniciando Test Suite de Animaciones...\n');

    await this.testAnimationLoad();
    await this.testDOMStructure();
    await this.testHelperImports();
    await this.testIndexPage();
    await this.testResourceFiles();
    await this.testCSSValidation();
    await this.testDataFile();
    await this.testDocumentation();

    this.printResults();
    return this.results;
  }
}

// Exportar para Node.js o navegador
if (typeof module !== 'undefined' && module.exports) {
  module.exports = AnimationTestSuite;
}
