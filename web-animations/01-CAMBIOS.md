# Cambios de este pulido

- ✅ `src/animations/gallery-controller.js` · 🐛 bug real: los botones de grupo (Iniciales/Extended/
  Complex) marcaban "activo" pero no filtraban nada — `renderGroup()` nunca miraba
  `this.currentFilter`. Ahora oculta la sección y no renderiza tarjetas del grupo que no coincide.
  **+5 líneas.**
- ✅ `src/animations/dashboard-interactive.js` · 📝 comentario desactualizado: decía que los estilos
  del modal viven en el `<style>` de `index.html`; desde el PR #922 viven en `gallery.css`.
  **0 líneas netas** (2 reemplazadas por 2).
- ✅ `src/animations/gallery.css` · 🎨 DRY: los colores `#667eea`/`#764ba2` estaban repetidos a mano
  14 veces; ahora son `var(--accent)`/`var(--accent-2)`, definidos una sola vez. **+3 líneas** (el
  bloque `:root` pasó de 1 a 4 líneas; los 14 reemplazos no cambian el total de líneas).
