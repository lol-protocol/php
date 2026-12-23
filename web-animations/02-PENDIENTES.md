# Pendientes de web-animations/

Prioridad: 🔴 alta · 🟡 media · 🟢 baja.

## 🟡 Despliegue
- 🟡 `despliegue/desplegar-vps.sh` no se probó contra un VPS real: no sé el servidor ni la ruta.
  Prueba primero la simulación (sin argumentos) en el servidor.
- 🟢 Falta decidir si `vps-setup/` debe servir esta carpeta; hoy no la menciona, y esta galería
  tampoco aparece en ningún otro lugar del repo con una URL pública.

## 🟡 Contraste de la galería
Con los colores actuales, varios textos de `src/animations/index.html` no llegan al mínimo de 4,5:1 (WCAG AA):
blanco sobre `#667eea` da 3,66, los filtros 2,76 y la insignia de dificultad del modal 2,16. Arreglarlo cambia los
colores de la marca (por ejemplo, oscurecer `--accent` en `gallery.css`), así que lo decides tú. La suite de
accesibilidad lo muestra como aviso.

## 🟢 Animación F: cambia de forma de golpe
El catálogo dice que «se transforma fluidamente», pero el salto entre figuras es instantáneo: los trazados tienen
distinto número de puntos y no se pueden interpolar. Falta decidir si se redibujan o se cambia la descripción.

## 🟢 Cobertura de pruebas
Unas 10-12 `animacion-<id>.js` con lógica propia (no solo `AnimationToggle` básico) no están
referenciadas por ninguna prueba (columna `pruebas` de `manifiesto.tsv` en `n/a`). Es la razón de la
nota de calidad baja de esos archivos en el manifiesto: no es un error, es la fórmula del manifiesto
penalizando la falta de cobertura.
