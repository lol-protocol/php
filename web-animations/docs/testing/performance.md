# 🚀 Performance Testing Guide - Animaciones Web

Documentación de validaciones y optimización de performance para el proyecto de 36 animaciones.

## 📊 Métricas de Performance

La suite (`tests/performance-tests.js`) mide, en el equipo donde se abre:

| Medida | Bien | Aviso | Mal |
|---|---|---|---|
| FPS de cada animación de la muestra | ≥ 50 | 30-49 | < 30 |
| FPS con cinco animaciones a la vez | ≥ 50 | 30-49 | < 30 |
| Memoria tras abrir y cerrar una animación cinco veces (solo Chromium) | crece ≤ 20 % | crece más | |

De cada animación anota además cuánto tarda en cargar y en responder al botón de pausa.

---

## 🧪 Ejecutar Performance Tests

### Opción 1: Interfaz Web (Recomendado)

```bash
# desde web-animations/ (la suite lee también src/ y data/)
python3 -m http.server 8000
```

Luego:
1. Abre `http://localhost:8000/tests/`
2. Haz clic en **"🚀 Rendimiento"**
3. Espera a que se completen (unos 20 segundos)
4. Ver resultados

### Opción 2: Consola del Navegador

```javascript
const suite = new PerformanceTestSuite();
suite.runAll({ sample: ['a', 'g'], duration: 2000 }).then(results => {
  console.log('Performance tests completados:', results);
});
```

### Opción 3: Exportar Resultados

```javascript
const suite = new PerformanceTestSuite();
const results = await suite.runAll();

// HTML
const html = suite.exportHTML();

// JSON
const json = suite.exportJSON();
```

---

## 📋 Qué animaciones se miden

Una muestra de 13, para no tardar (`PerformanceTestSuite.SAMPLE`): A, B, D, F, G, K, O, P, W, Y, AA, AE y AI.
Los nombres están en la [tabla del README](../../README.md#animaciones).

No hay una tabla de resultados aquí: los FPS dependen del equipo y del navegador, así que los que valen son
los que acabas de medir. Se guardan con «Exportar HTML» o «Exportar JSON».

---

## 🔍 Debugging Performance

### Si FPS es bajo

1. **Revisar en DevTools**:
   - Abre F12 → Performance tab
   - Graba 3-5 segundos
   - Busca "long tasks" (>50ms)

2. **Causas comunes**:
   - CSS animations sin `will-change`
   - Demasiados DOM elements
   - JavaScript heavy en event listeners
   - Gradientes complejos

3. **Soluciones**:
   ```css
   /* Optimizar con will-change */
   .animated {
     will-change: transform;
     transform: translateZ(0);
   }
   ```

### Si Memory es alta

1. **Revisar en DevTools**:
   - Abre F12 → Memory tab
   - Toma "Heap Snapshot"
   - Busca objetos que no se limpian

2. **Causas comunes**:
   - Timers sin cleanup
   - Event listeners acumuladas
   - Grandes arrays en memoria

3. **Soluciones**:
   ```javascript
   // Siempre limpiar
   class AnimationToggle {
     pause() {
       if (this.intervalId) {
         clearInterval(this.intervalId);
         this.intervalId = null;
       }
     }
   }
   ```

### Si Load Time es alto

1. **Revisar Network tab**:
   - F12 → Network tab
   - Mira qué archivo es el más grande
   - Verifica que no hay recursos bloqueantes

2. **Optimizar**:
   - Minificar CSS/JS
   - Comprimir imágenes
   - Usar CSS en lugar de imágenes donde sea posible

---

## 🛠️ Optimización de Animaciones

### CSS Optimizations

```css
/* ❌ LENTO */
.slow-animation {
  animation: moveBox 2s ease-in-out infinite;
}

/* ✅ RÁPIDO */
.fast-animation {
  will-change: transform;
  animation: moveBox 2s ease-in-out infinite;
}

@keyframes moveBox {
  /* ❌ Animar top/left (reflow) */
  from { left: 0; top: 0; }
  to { left: 100px; top: 100px; }

  /* ✅ Animar transform (compositing) */
  /* from { transform: translate(0, 0); } */
  /* to { transform: translate(100px, 100px); } */
}
```

### JavaScript Optimizations

```javascript
/* ❌ LENTO - Repaint en cada frame */
setInterval(() => {
  element.style.left = Math.random() * 100 + 'px';
}, 1000 / 60);

/* ✅ RÁPIDO - CSS animation */
// Dejar que CSS maneje la animación

/* ✅ RÁPIDO - RequestAnimationFrame */
function animate() {
  element.style.transform = `translateX(${x}px)`;
  x += speed;
  requestAnimationFrame(animate);
}
```

---

## 🎯 Targets de Optimización

### Corto Plazo (Próximas mejoras)
- [ ] Animar solo `transform` y `opacity`
- [ ] Agregar `will-change` a elementos animados
- [ ] Optimizar cascadas con delay calculado

### Mediano Plazo
- [ ] Implementar virtualization para partículas
- [ ] Lazy load de iframes en galería
- [ ] Code splitting por categoría

### Largo Plazo
- [ ] WebGL para animaciones complejas
- [ ] Web Workers para physics calculations
- [ ] Service Worker caching

---

## 📚 Recursos

- [Web.dev Performance](https://web.dev/performance/)
- [Chrome DevTools Performance](https://developer.chrome.com/docs/devtools/performance/)
- [MDN: Performance API](https://developer.mozilla.org/en-US/docs/Web/API/Performance)

---

**Última actualización**: 2026-12-23  
**Objetivo**: 60 FPS
