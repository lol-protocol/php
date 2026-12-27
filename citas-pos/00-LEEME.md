# 🎨 citas-pos · léeme rápido

Citas célebres de dominio público, con cada palabra en el color de su categoría gramatical (POS), para el sitio y el correo de **Contrastocolor**. PHP 8.3, sin dependencias.

## 🚦 Dónde estamos
- ✅ 5 citas verificadas: Bécquer, Sor Juana, Darío, Quevedo y Calderón.
- ⏳ 1 pendiente: Martí (`spa-c2`). Falta una edición de *Versos sencillos* anterior a 1926 que se pueda leer.
- 🔒 Ninguna cita se publica hasta que una persona firme `datos/dinamicos/revisiones.csv`.

## ▶️ Probar todo
Desde la raíz del repositorio, con PHP 8.3 (la CI también prueba 8.4):

```
php citas-pos/pruebas/ejecutar.php
php citas-pos/bin/comprobar-paleta.php
php citas-pos/bin/prototipo.php --comprobar
php citas-pos/bin/render.php --comprobar
php citas-pos/bin/comprobar-citas.php
php citas-pos/bin/comprobar-revisiones.php
php citas-pos/bin/segundo-etiquetador.php --comprobar
php citas-pos/bin/revisar-auto.php --comprobar
(cd citas-pos && phpstan analyse --no-progress)   # nivel 6
```

Todo debe salir con código 0. Las pruebas de navegador (solo si tocas JS) están en `pruebas/navegador/`.

## 👀 Qué mirar
- 🖼️ `generado/prototipo.html`: la paleta en una página, sin servidor. Ábrelo con el navegador.
- 📧 `generado/piezas/`: los fragmentos para el correo (`*.correo.html`) y para el sitio.
- 📚 `README.md` y `docs/`: criterios, plan y guía de revisión.

## 🖥️ De Windows al VPS
⚠️ **Faltante.** Ningún archivo del repositorio dice que `citas-pos/` se despliegue a un VPS, ni a dónde (`vps-setup/` no lo menciona). No inventé pasos. Dime el destino y cómo se publica, y los escribo.

## 🆘 Si algo falla
- `render.php --comprobar` o `prototipo.php --comprobar` falla: lo generado quedó viejo. Corre el mismo comando sin `--comprobar` y commitea lo que cambie.
- `segundo-etiquetador.php --comprobar` falla: cambió el etiquetador de `etiquetador-pos/`. Corre `php citas-pos/bin/segundo-etiquetador.php` (necesita Python 3.10 o más).
- Una cita nueva sale `dudoso`: falta un extracto guardado de dos sitios distintos (`bin/bajar-fuente.php`).
