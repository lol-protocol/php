// Lo que comparten las suites manuales AnimationTestSuite y AccessibilityTestSuite: el conteo de resultados, el
// resumen en consola y los exportes. Se carga antes que ellas (ver index.html).

const ICONOS_DE_ESTADO = { PASS: '✅', FAIL: '❌', WARN: '⚠️' };

class SuiteBase {
  /** textos: titulo y tasa (consola), tituloHtml, encabezado y subtitulo (exporte HTML). */
  constructor(textos) {
    this.textos = textos;
    this.results = {
      passed: 0,
      failed: 0,
      warnings: 0,
      tests: []
    };
    this.animations = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j', 'k', 'l', 'm', 'n', 'o', 'p', 'q', 'r', 's', 't', 'u', 'v', 'w', 'x', 'y', 'z', 'aa', 'ab', 'ac', 'ad', 'ae', 'af', 'ag', 'ah', 'ai', 'aj'];
  }

  passed(category, test) {
    this.results.passed++;
    this.results.tests.push({ status: 'PASS', category, test, message: '✅' });
  }

  failed(category, test, reason = '') {
    this.results.failed++;
    this.results.tests.push({ status: 'FAIL', category, test, message: `❌ ${reason}` });
  }

  warning(category, test, reason = '') {
    this.results.warnings++;
    this.results.tests.push({ status: 'WARN', category, test, message: `⚠️ ${reason}` });
  }

  /** Las rutas que no responden bien, en el mismo orden. */
  async rutasQueFaltan(rutas) {
    const faltan = [];
    for (const ruta of rutas) {
      try {
        const response = await fetch(ruta);
        if (!response.ok) faltan.push(ruta);
      } catch (err) {
        faltan.push(ruta);
      }
    }
    return faltan;
  }

  tasaDeExito(decimales) {
    return ((this.results.passed / this.results.tests.length) * 100).toFixed(decimales);
  }

  printResults() {
    console.log('\n' + '='.repeat(70));
    console.log(this.textos.titulo);
    console.log('='.repeat(70));

    console.log(`\n✅ Pasaron: ${this.results.passed}`);
    console.log(`❌ Fallaron: ${this.results.failed}`);
    console.log(`⚠️ Advertencias: ${this.results.warnings}`);
    console.log(`📈 Total: ${this.results.tests.length} tests\n`);

    console.log('DETALLES:');
    console.log('-'.repeat(70));

    this.results.tests.forEach(test => {
      console.log(`${ICONOS_DE_ESTADO[test.status]} [${test.category}] ${test.test}`);
      if (test.message !== '✅') {
        console.log(`   ${test.message}`);
      }
    });

    console.log('\n' + '='.repeat(70));
    console.log(`🎯 ${this.textos.tasa}: ${this.tasaDeExito(1)}%\n`);
    console.log(this.results.failed === 0
      ? '✨ Ningún test falló\n'
      : `⚠️ Se encontraron ${this.results.failed} problemas que revisar.\n`);
  }

  exportJSON() {
    return JSON.stringify(this.results, null, 2);
  }

  // Exportar resultados como HTML
  exportHTML() {
    return `
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>${this.textos.tituloHtml}</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; padding: 30px; }
            .container { max-width: 1000px; margin: 0 auto; background: white; border-radius: 8px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            h1 { color: #333; margin-bottom: 10px; }
            .subtitle { color: #666; margin-bottom: 30px; }
            .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 40px; }
            .stat-card { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px; text-align: center; }
            .stat-value { font-size: 2.5em; font-weight: bold; }
            .stat-label { font-size: 0.9em; opacity: 0.9; margin-top: 5px; }
            .tests-list { margin-top: 40px; }
            .test-item { display: flex; align-items: center; padding: 12px; border-left: 4px solid #ddd; margin-bottom: 10px; border-radius: 4px; }
            .test-item.pass { background: #f0f9ff; border-left-color: #4CAF50; }
            .test-item.fail { background: #fff0f0; border-left-color: #f44336; }
            .test-item.warn { background: #fff9f0; border-left-color: #ff9800; }
            .test-icon { font-size: 1.5em; margin-right: 15px; min-width: 30px; }
            .test-content { flex-grow: 1; }
            .test-category { color: #667eea; font-weight: 600; font-size: 0.85em; display: inline-block; background: rgba(102, 126, 234, 0.1); padding: 4px 8px; border-radius: 4px; margin-right: 10px; }
            .test-name { color: #333; margin-bottom: 4px; }
            .test-message { color: #666; font-size: 0.9em; margin-top: 6px; }
            .footer { margin-top: 40px; padding-top: 20px; border-top: 1px solid #ddd; text-align: center; color: #999; font-size: 0.9em; }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>${this.textos.encabezado}</h1>
            <p class="subtitle">${this.textos.subtitulo} - ${new Date().toLocaleString('es-ES')}</p>

            <div class="stats">
                <div class="stat-card" style="background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);">
                    <div class="stat-value">${this.results.passed}</div>
                    <div class="stat-label">Pasaron</div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #f44336 0%, #da190b 100%);">
                    <div class="stat-value">${this.results.failed}</div>
                    <div class="stat-label">Fallaron</div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #ff9800 0%, #e65100 100%);">
                    <div class="stat-value">${this.results.warnings}</div>
                    <div class="stat-label">Advertencias</div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #2196F3 0%, #0b7dda 100%);">
                    <div class="stat-value">${this.tasaDeExito(0)}%</div>
                    <div class="stat-label">Éxito</div>
                </div>
            </div>

            <div class="tests-list">
                <h2>Detalles de Tests</h2>
                ${this.results.tests.map(test => {
                    return `
                    <div class="test-item ${test.status.toLowerCase()}">
                        <div class="test-icon">${ICONOS_DE_ESTADO[test.status]}</div>
                        <div class="test-content">
                            <span class="test-category">${test.category}</span>
                            <div class="test-name">${test.test}</div>
                            ${test.message !== '✅' ? `<div class="test-message">${test.message}</div>` : ''}
                        </div>
                    </div>
                    `;
                }).join('')}
            </div>

            <div class="footer">
                <p>✨ Test Suite para Animaciones Web | Generado automáticamente</p>
            </div>
        </div>
    </body>
    </html>
    `;
  }
}
