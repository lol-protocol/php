# Contexto de `portadas-svg/` para otra IA

Solo lo que consta en el repositorio. Si algo no está aquí, está sin comprobar.

## Qué es
Generador en PHP, sin dependencias de Composer, de las piezas SVG de la cubierta de un libro: portada, contratapa, lomo y la cubierta (`cubierta-completa.svg` sin solapas, `sobrelomo.svg` con ellas), más `medidas.txt`. Entrada: un JSON por libro o un CSV con muchos (`--lista`). Salida: una carpeta por libro.

## Stack y dependencias
- PHP **8.3 o más**; `composer.json` exige `ext-ctype`, `ext-json`, `ext-mbstring` y `ext-zlib` (en desarrollo, `ext-dom`). `ext-gd` es opcional: sin ella el generador avisa de que no pudo medir el contraste.
- Sin paquetes de Composer. PHPStan en nivel `max` (`phpstan.neon.dist`).
- Python 3 **solo** para `herramientas/` (kerning, fuentes, glifos extra y regresión visual), con versiones fijas en `herramientas/requirements.txt`.
- Carpeta hermana opcional: `--interruptores=carpeta` lee el interruptor `pos.portadas` de `interruptores/`.

## Arquitectura de una ejecución
1. `bin/generar.php` solo llama a `src/Cli/Cli.php` (opciones, ayuda, manifiesto, índice).
2. `src/Libro/` lee y valida el JSON o el CSV (`Libro`, `Formato`, `Ficha`, `Catalogo`, `Isbn`…). Los límites viven aquí.
3. `src/Texto/` mide y parte el texto (anchos reales, kerning en `ParesDeKerning`, fuentes, `--trazos`).
4. `src/Dibujo/` dibuja: siete plantillas (`Plantillas/`), adornos por tradición (`Adornos/Tradiciones/`, registrados en su `Registro`) y motivos por categoría (`Adornos/`), degradado, EAN-13.
5. `src/Salida/` escribe los archivos, los avisos y la huella de cada libro (`--incremental`).
`src/Apoyo/Rutas` es el único que conoce las carpetas del proyecto.

## Carpetas por naturaleza
- `datos/catalogos/`: estáticos, escritos a mano. `datos/tablas/`: estáticos, **generados** por `herramientas/`. `datos/extra/`: dinámicos, de quien usa el generador.
- `fuentes/`: binarios estáticos (WOFF2, contornos, `cjk/`, licencias).
- `ejemplos/entradas/` y `ejemplos/salidas/` (versionado y comprobado por la CI). `salida/` es dinámica y está fuera de git.

## Decisiones que no se cambian sin preguntar
- Solo PHP y SVG: no hay HTML ni JavaScript, y una prueba lo comprueba.
- Las fuentes van **dentro** del SVG; con `--trazos` el texto sale como contornos.
- `datos/catalogos/categorias.json` es copia de las categorías de `marcalibros-plataforma-pos-brand-identity/catalog/`: una prueba las compara.
- Un cambio visual intencional exige actualizar `pruebas/referencias/` (huellas y PNG) y `ejemplos/salidas/`.
- Reglas del repositorio (`CLAUDE.md` de la raíz): un PR por carpeta, en borrador; no se borra código sin uso (se marca `@deprecated`).

## Comandos
```bash
php bin/generar.php libro.json [--salida=carpeta] [--trazos] [--extra=carpeta]
php bin/generar.php --lista=libros.csv [--omitir-errores] [--incremental] [--manifiesto] [--indice]
php pruebas/ejecutar.php
php bin/generar.php --comprobar          # ejemplos/salidas al día
php bin/esquema.php --comprobar          # datos/esquema/libro.schema.json al día
phpstan analyse --no-progress
python3 herramientas/pruebas/visual.py   # regresión visual (pip install -r herramientas/requirements.txt)
```
La CI corre estos pasos en PHP 8.3, 8.4 y 8.5 (`.github/workflows/pruebas-portadas-svg.yml`).

## Límites conocidos
No genera PDF; el chino tradicional y las letras raras no salen a trazos; el bidi es reducido. Detalle en «Limitaciones» del `README.md`.
