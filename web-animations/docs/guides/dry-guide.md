# 📐 Guía DRY - Reduciendo Duplicación de Código

## Cambios Realizados para Mayor DRY

### 1. Variables CSS Estándar en common.css
```css
--duration-fast: 0.5s;
--duration-normal: 2s;
--duration-slow: 4s;
--duration-very-slow: 6s;

--ease-in: ease-in;
--ease-out: ease-out;
--ease-in-out: ease-in-out;
--ease-linear: linear;
```

**Antes:**
```css
animation: rotate 4s linear infinite;
animation: pulse 2s ease-in-out infinite;
```

**Después:**
```css
animation: rotate var(--duration-slow) var(--ease-linear) infinite;
animation: pulse var(--duration-normal) var(--ease-in-out) infinite;
```

---

### 2. Clases de Utilidad de Animación

Usar clases en lugar de crear @keyframes personalizados:

```html
<!-- Elemento que rota -->
<div class="animate-rotate"></div>

<!-- Elemento que pulsa -->
<div class="animate-pulse"></div>

<!-- Elemento con brillo -->
<div class="animate-glow"></div>
```

---

### 3. Helpers JavaScript Reutilizables

#### createAnimatedElements()
```javascript
// Antes: Crear 30 elementos manualmente
for (let i = 0; i < 30; i++) {
    const star = createDiv('star');
    container.appendChild(star);
}

// Después: Una sola línea
const stars = createAnimatedElements(30, 'star', '#container');
```

#### Effects - Helpers de Efectos
```javascript
// Posición aleatoria
element.style.left = Effects.randomBetween(0, 400) + 'px';
element.style.top = Effects.randomBetween(0, 400) + 'px';

// Delays aleatorios
element.style.animationDelay = Effects.randomBetween(0, 1) + 's';

// Duración aleatoria
element.style.animationDuration = Effects.randomBetween(1, 3) + 's';

// Convertir polar a cartesiano
const point = Effects.polarToCartesian(100, Math.PI / 4);
```

#### Patterns - Generador de Patrones
```javascript
// Crear patrón radial
const points = Patterns.createRadial(8, 100);
points.forEach((p, i) => {
    const el = createDiv('point');
    el.style.left = (100 + p.x) + 'px';
    el.style.top = (100 + p.y) + 'px';
});
```

---

### 4. Plantillas de Código (animation-templates.js)

Para futuras animaciones, usar las plantillas:

```javascript
// Generar HTML base
const html = AnimationTemplate.htmlBase(
    'ak',
    'Mi Animación',
    'Descripción aquí',
    '<div class="container"></div>'
);

// Generar CSS para rotación
const css = AnimationTemplate.cssRotate('.elemento', '3s');

// Generar JS simple
const js = AnimationTemplate.jsToggleSimple('.elemento');

// Generar JS con elementos dinámicos
const jsComplex = AnimationTemplate.jsCreateElements(10, 'item', 'container');
```

---

## Patrones CSS Reutilizables

```css
/* En lugar de crear nuevos @keyframes, usar estos patrones */

.animate-rotate { animation: rotate var(--duration-slow) var(--ease-linear) infinite; }
.animate-pulse { animation: pulse var(--duration-normal) var(--ease-in-out) infinite; }
.animate-bounce { animation: bounce var(--duration-normal) var(--ease-in-out) infinite; }
.animate-scale-pulse { animation: scalePulse var(--duration-normal) var(--ease-in-out) infinite; }
.animate-glow { animation: glow var(--duration-normal) var(--ease-in-out) infinite; }
```

---

## Antes vs Después

### Ejemplo: Animación con 10 elementos

**ANTES (con duplicación):**

```html
<!-- animacion-x.html -->
<div class="element element-1"></div>
<div class="element element-2"></div>
<!-- ... 8 más ... -->

<style>
.element-1 { animation-delay: 0s; }
.element-2 { animation-delay: 0.1s; }
<!-- ... 8 más ... -->
</style>

<script>
let isAnimating = true;
function toggle() { /* ... */ }
</script>
```

**DESPUÉS (DRY):**

```html
<!-- animacion-x.html -->
<div id="container"></div>

<style>
.element { animation: rotate var(--duration-slow) var(--ease-linear) infinite; }
</style>

<script>
const elements = createAnimatedElements(10, 'element', '#container');
elements.forEach((el, i) => {
    el.style.animationDelay = generateCascadeDelay(i);
});
const toggle = new AnimationToggle('.element');
</script>
```

**Reducción: ~60% menos código**

---

## Recomendaciones

1. **Reutiliza variables CSS** - No escribas valores hardcoded
2. **Usa clases de utilidad** - `.animate-*` en lugar de crear nuevos @keyframes
3. **Aprovecha helpers** - Effects y Patterns hacen la lógica más simple
4. **Genera elementos dinámicamente** - Usa `createAnimatedElements()` y `Patterns.create*()`
5. **Template literals** - Usa AnimationTemplate para nuevas animaciones

---

---

## Nuevos Patrones DRY (Fase 2)

### 1. Clases Base para Física

#### PhysicsObject
La bola que rebota sin perder velocidad ya está en `common.js` (`BouncingBall`, usada por B):
```javascript
const ball = new BouncingBall(element, { width: 400, height: 300 }, 20);
```
Para otro comportamiento, hereda de `PhysicsObject` como hace `Particle` en `animacion-g.js`.

**Ventajas:**
- Elimina duplicación de código de física
- update(), checkBounds(), render() automáticos
- Herencia reutilizable

**Opciones de `config`** (todas opcionales, y un `0` se respeta: `bounceCoeff: 0` es «sin rebote»):
- `bounds`: el rectángulo contra el que rebota (`{ width, height }`). Sin él usa el tamaño de la
  ventana, que `Physics.viewportBounds()` mantiene al día con `resize`; si pasas el tuyo (como el
  contenedor de B), te encargas de actualizarlo.
- `bounceMode`: `'clamp'` (por defecto) recorta contra el borde y rebota con `bounceCoeff`;
  `'reflect'` refleja lo que atravesó la pared y no pierde velocidad (la bola de B).

#### AnimationManager
```javascript
const manager = new AnimationManager(objects);
manager.start();  // Inicia el loop
manager.pause();  // Pausa
manager.resume(); // Continúa
```

### 2. Generador SVG Patterns

#### SVGPatterns.createRadialWeb()
```javascript
// Antes: 40+ líneas de código
for (let layer = 1; layer <= layers; layer++) {
    const radius = (layer / layers) * 100;
    for (let i = 0; i < pointsPerLayer; i++) {
        const angle = (i / pointsPerLayer) * Math.PI * 2;
        const x = center.x + Math.cos(angle) * radius;
        // ... 20 más líneas
    }
}

// Después: Una sola línea
SVGPatterns.createRadialWeb(svg, centerX, centerY, layers, pointsPerLayer);
```

### 3. Clases Extendidas de AnimationToggle

#### SequenceToggle
Para animaciones que se repiten en secuencias:
```javascript
const toggle = new SequenceToggle(() => buildPyramid(), 4000);
toggle.scheduleNext();
```

Automáticamente maneja pausar/reanudar la secuencia.

---

## Consolidación de Patrones Comunes

### Antes: 3 implementaciones diferentes de toggle
```javascript
// animacion-c.js - Custom function
let isAnimating = true;
function toggleAnimation() { /* 10 líneas */ }

// animacion-e.js - Custom class
class PyramidToggle { /* 20 líneas */ }

// animacion-a.js - AnimationToggle
const toggle = new AnimationToggle('.element');
```

### Después: Una sola implementación
- `AnimationToggle` - Para clases CSS
- `SequenceToggle` - Para secuencias timed
- `ParticleEmitterToggle` - Para emisores de partículas
- `PhysicsObject + AnimationManager + ManagerToggle` - Para física

**Reducción: ~70% en código de control**

---

## Refactorización de Animaciones Existentes

### Animacion B (DVD bouncing)
La clase `Ball` propia pasó a `common.js` como `BouncingBall`, sobre `PhysicsObject`.

### Animacion G (Particles)
```javascript
// Antes: Custom Particle class con Physics inline
class Particle { /* 30 líneas */ }

// Después: Particle extends PhysicsObject
class Particle extends PhysicsObject {
    constructor() {
        super(el, { /* configuración */ });
    }
}
```

### Animacion AI (SVG Web)
```javascript
// Antes: 40+ líneas de generación de SVG
for (let layer = 1; layer <= layers; layer++) {
    // ... nested loops ...
}

// Después: Una línea
SVGPatterns.createRadialWeb(svg, 200, 200, 5, 8);
```

---

## Archivos Relevantes

- `common.css` - Variables y clases base
- `common.js` - Clases y helpers (ahora con PhysicsObject, AnimationManager, SVGPatterns, SequenceToggle)
- `animation-templates.js` - Plantillas incluyendo física, SVG, secuencias
- `dry-guide.md` - Esta guía

---

**Resultado Final:** 
- Fase 1: ~40-50% reducción
- Fase 2: +30-40% reducción adicional (total ~60-70%)
- Código mantenible, escalable, reutilizable
