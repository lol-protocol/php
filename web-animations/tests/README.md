# 🧪 Test Suite - Animaciones Web

Suite completa de tests automáticos para validación de calidad del proyecto.

## 📂 Estructura

```
tests/
├── index.html                  # Interfaz web para ejecutar las suites manuales
├── suite-base.js               # Lo que comparten las dos suites de abajo (conteo, resumen y exportes)
├── animation-validation.js     # Suite manual de validación de animaciones
├── accessibility-tests.js      # Suite manual de tests de accesibilidad
├── performance-tests.js        # Suite manual de rendimiento
├── gallery-metadata.mjs        # Automático (npm test): galería, páginas y README cuentan lo mismo
├── smoke.mjs                   # Automático: abre cada animación en Chromium
├── particles-in-bounds.mjs     # Automático: las partículas de G no salen de la ventana
├── matrix-rain.mjs             # Automático: la lluvia de código de R cae por todo el ancho
├── physics-object.mjs          # Automático: PhysicsObject
├── toggles-y-red.mjs           # Automático: alternadores, red radial, plantilla y AnimationManager
├── dashboard-modal.mjs         # Automático: el modal de la galería
├── gallery-controls.mjs        # Automático: filtros, búsqueda, enlaces y código copiado de la galería
├── pause-freezes.mjs           # Automático: «Pausar» congela por completo las 36 animaciones
├── test-results.html           # Resultados generados al correr las suites manuales
├── test-results.json           # Resultados en JSON (también generados)
└── README.md                   # Este archivo
```

## 🚀 Inicio Rápido

### 1. Abrir Tests en el Navegador

```bash
cd tests/
# Usar cualquier servidor local:
python -m http.server 8000
# o
php -S localhost:8000
```

Luego abre `http://localhost:8000/` en tu navegador.

### 2. Ejecutar Tests

1. Haz clic en **"▶️ Ejecutar Tests"**
2. Espera a que se completen (10-15 segundos)
3. Ver resultados detallados

### 3. Exportar Resultados

- **📄 Exportar HTML**: Descarga reporte visual
- **📋 Exportar JSON**: Descarga datos estructurados

## 📊 Suites de Testing

### AnimationTestSuite

Valida los 36 archivos de animaciones:

| Test | Descripción | Status |
|------|-------------|--------|
| Load Test | Carga de archivos HTML | ✅ |
| DOM Test | Estructura de elementos | ✅ |
| Import Test | Importación de helpers | ✅ |
| Index Test | Página de galería | ✅ |
| Resources Test | Archivos CSS/JS | ✅ |
| CSS Test | Validación de CSS | ✅ |
| Data Test | Archivo catalog.js | ✅ |
| Documentation Test | Documentos | ✅ |

**Archivo**: `animation-validation.js`  
**Ejecutar**: `new AnimationTestSuite().runAll()`

---

### AccessibilityTestSuite

Valida accesibilidad (WCAG 2.1 AA):

| Test | Descripción | Status |
|------|-------------|--------|
| prefers-reduced-motion | Respeto a preferencias de movimiento | ⚠️ |
| ARIA Labels | Etiquetas accesibles | ✅ |
| Color Contrast | WCAG AA ratio | ✅ |
| Viewport Meta | Responsive meta tag | ✅ |
| Language Attribute | Atributo lang | ✅ |
| Animation Pausable | Animaciones pausables | ✅ |
| Focus States | Estados de enfoque | ⚠️ |
| Semantic HTML | Etiquetas semánticas | ✅ |

**Archivo**: `accessibility-tests.js`  
**Ejecutar**: `new AccessibilityTestSuite().runAll()`

## 📈 Métricas de Éxito

### Target de Calidad

- **Tasa de Éxito**: ≥ 90% de tests pasados
- **Cero Fallos**: No se aceptan tests con status FAIL
- **Advertencias**: Documentar y mitigar

### Interpretación

```
✅ PASS     → Test cumple completamente
❌ FAIL     → Problema crítico (revisar)
⚠️ WARN     → Advertencia (mejora recomendada)

Tasa de Éxito = Passed / Total × 100
```

**Ejemplo**:
```
Tests: 16 totales
- Passed: 14 ✅
- Failed: 0 ❌
- Warnings: 2 ⚠️
Tasa: 87.5% (≥ 90% recomendado)
```

## 🔍 Verificación Manual

### Checklist de Calidad

```
❏ Todos los tests PASS o WARN
❏ Cero tests FAIL
❏ Tasa de éxito ≥ 90%
❏ Accesibilidad ≥ 80%
❏ Documentación actualizada
❏ Manual testing en navegador
```

### Testing Manual en Navegador

1. **Navega a cada animación**
   ```
   src/animations/
   - animacion-a.html hasta animacion-aj.html
   ```

2. **Verifica**:
   - ✅ Animación se ejecuta
   - ✅ Botón pause/resume funciona
   - ✅ Sin errores en consola (F12)
   - ✅ Responsive en móvil

3. **Accesibilidad**:
   - ✅ Puedo navegar con TAB
   - ✅ Puedo pausar animación
   - ✅ Contraste visible

## 🛠️ Uso Programático

### En el Navegador

```javascript
// Ejecutar suite completa
const suite = new AnimationTestSuite();
const results = await suite.runAll();

// Acceder a resultados
console.log(results.passed);      // Número de tests pasados
console.log(results.failed);      // Número de tests fallidos
console.log(results.tests);       // Array de todos los tests

// Exportar
const html = suite.exportHTML();
const json = suite.exportJSON();
```

### Tests Específicos

```javascript
const suite = new AnimationTestSuite();

// Ejecutar un test específico
await suite.testAnimationLoad();

// Ver resultados
suite.printResults();

// Exportar solamente
console.log(suite.exportJSON());
```

## 📋 Documentación Relacionada

- **[test-guide.md](../docs/testing/test-guide.md)** - Guía completa de testing
- **[accessibility.md](../docs/testing/accessibility.md)** - Estándares de accesibilidad
- **[dry-guide.md](../docs/guides/dry-guide.md)** - Patrones DRY
- **[README.md](../README.md)** - Documentación general

## 🚨 Troubleshooting

### Los tests no cargan

**Problema**: "AnimationTestSuite is not defined"

**Solución**:
```html
<!-- Verifica que suite-base.js está cargado, y antes que animation-validation.js -->
<script src="suite-base.js"></script>
<script src="animation-validation.js"></script>
```

### Errores de CORS

**Problema**: "CORS policy: No 'Access-Control-Allow-Origin'"

**Solución**:
- Usa un servidor local (no abrir directamente con `file://`)
- `python -m http.server 8000`
- O `php -S localhost:8000`

### Tests lentos

**Problema**: Tests tardan > 30 segundos

**Causa**: Múltiples fetch requests

**Solución**: Normal, cargando 36 animaciones en paralelo

## 🔄 Integración continua

Las pruebas automáticas (`npm test`, los `.mjs` de esta carpeta) corren en CI con Playwright en cada push
(`.github/workflows/pruebas-web-animations.yml`). Las suites de esta carpeta que se abren desde `index.html` son
manuales y no corren en CI.

## 💡 Tips y Trucos

### Ejecutar en Headless

```javascript
// Ideal para CI/CD
const suite = new AnimationTestSuite();
await suite.runAll();
process.exit(suite.results.failed > 0 ? 1 : 0);
```

### Monitorear Cambios

```bash
# Watch para cambios
watch -n 2 'curl http://localhost:8000/test-results.json | jq'
```

### Debug Individual

```javascript
// Pausar en un test
const suite = new AnimationTestSuite();
await suite.testAnimationLoad();
console.log(suite.results);
debugger;  // Pausa aquí
```

## 📞 Soporte

Para problemas o sugerencias:
1. Revisa la documentación de testing
2. Verifica los logs en consola (F12)
3. Intenta en otro navegador
4. Revisa issues en GitHub

---

**Última actualización**: 2026-09-24  
**Versión**: 1.0  
**Status**: ✅ Producción-ready
