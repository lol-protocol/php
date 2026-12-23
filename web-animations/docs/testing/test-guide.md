# 🧪 Guía de Testing - Animaciones Web

Hay dos clases de pruebas. La lista de archivos está en [`tests/README.md`](../../tests/README.md).

## 🤖 Automáticas (`npm test`)

Corren en CI en cada push (`.github/workflows/pruebas-web-animations.yml`). Qué comprueba cada una está en el
[README](../../README.md#tests).

```bash
npm ci && npm test                          # todas
CHROMIUM=/ruta/al/chromium node tests/smoke.mjs   # una sola, con un Chromium ya instalado
```

Para agregar una, `tests/support.mjs` trae lo que comparten:

```javascript
import { ANIMACIONES, Informe, abrirNavegador, urlDe } from './support.mjs';

const informe = new Informe();
const browser = await abrirNavegador();
const page = await browser.newPage();
informe.vigilar(page);                       // los errores de la consola cuentan como fallos
await page.goto(urlDe(ANIMACIONES, 'animacion-a.html'));
informe.igual('título', await page.title(), 'Animación A - Vuelo 3D');
await browser.close();
informe.terminar('mi prueba', 'qué se comprobó');
```

Después, súmala al script `test` de `package.json`.

## 🖐️ Manuales (`tests/index.html`)

Necesitan un servidor local, porque leen los demás archivos con `fetch`:

```bash
# desde web-animations/
python3 -m http.server 8000                  # y abre http://localhost:8000/tests/
```

| Botón | Suite | Qué comprueba |
|---|---|---|
| ▶️ Validación | `AnimationTestSuite` | Las 36 cargan, tienen panel, botón y scripts; la galería tiene una tarjeta de cada una; están los archivos compartidos y las guías |
| 🎯 Accesibilidad | `AccessibilityTestSuite` | Movimiento reducido, pausa, foco, contraste medido, idioma, viewport, nombres de los botones y etiquetas semánticas |
| 🚀 Rendimiento | `PerformanceTestSuite` | FPS, carga, respuesta al botón y memoria: ver [performance.md](./performance.md) |

✅ `PASS` está bien, ❌ `FAIL` hay que arreglarlo y ⚠️ `WARN` conviene mirarlo.

Desde la consola de esa página:

```javascript
const suite = new AccessibilityTestSuite();
await suite.runAll();
console.table(suite.results.tests);
suite.exportJSON();                          // o exportHTML()
```

Para agregar una suite, hereda de `SuiteBase` (`tests/suite-base.js`) y anota cada comprobación con `check()`,
que recibe una función que devuelve lo que está mal, o nada:

```javascript
class MiSuite extends SuiteBase {
  title = 'Mi suite';

  async runAll() {
    await this.check('Página', 'Todas tienen título', () =>
      this.idsWhere(async id => !(await this.text(SuiteBase.urlOf(id))).includes('<title>')));
    this.printResults();
    return this.results;
  }
}
```

## 👀 Revisión a mano

- [ ] La animación se ve y se entiende
- [ ] Se puede pausar y reanudar con el teclado
- [ ] Se ve bien en móvil
