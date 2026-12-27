# Pendientes · citas-pos

## 🔴 Alta
- **Martí (`spa-c2`).** Conseguir una edición de *Versos sencillos* anterior a 1926 que se pueda leer; cargarla con `bin/bajar-fuente.php` y verificar como las otras cinco.
- **Firma de una persona.** Ninguna cita se publica hasta que alguien firme `datos/dinamicos/revisiones.csv`. Hoy las cinco filas de alcance `cita` están en `dudoso`: falta el extracto de la segunda fuente.

## 🟠 Media
- **Código marcado `@deprecated` (desde 2026-12-26, decisión tuya):** el subsistema del prototipo (~570 líneas), el segundo etiquetador (~480) y `docs/IDEAS.md` (~59). No se borró nada y la CI lo sigue comprobando; si algún día se retira, hay que quitar también sus pasos del workflow y sus pruebas, y el revisor automático dejaría de medir el acuerdo entre etiquetadores. La clave `"version": 1` de `paleta.json` y las claves de metadatos `etiquetado`/`notas`/`descripcion` siguen como candidatas sin marcar.
- **Módulos leídos en busca de fallos:** todos los de `src/` y `bin/`, y `web/juego.js`. Cada archivo de datos que leen los scripts (`citas.json`, `ejemplos.json`, `idiomas.json`, `paleta.json`, `segundo-etiquetador.json`, `revisiones.csv`) tiene un lector que comprueba su forma y se probó con un fuzz campo a campo. El método sigue sirviendo para lo que se añada: cambiar campo por campo valores de otro tipo (`null`, `0`, `""`, `[]`, un objeto) y buscar avisos de PHP, trazas o un código de salida mayor que 2.

## 🟡 Baja
- **Medición (clics y aperturas).** Pospuesta: aún no hay audiencia ni herramienta de correo. Sin ella no se sabe si la cita coloreada sirve.
- **Más idiomas.** Los otros 29 quedan como borrador interno hasta que haya revisores que hablen cada idioma.

## ❓ Faltante (no inventado)
- **Despliegue al VPS:** el repo no dice dónde ni cómo se publica `citas-pos/`.
- **Ubuntu 24.04 / 26.04:** no se puede probar desde el contenedor de trabajo (solo PHP 8.3 sobre otra Linux). La CI corre en el runner de GitHub.
