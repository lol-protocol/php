# 📚 portadas-svg · léeme corto

Genera en **SVG** las piezas de la cubierta de un libro (portada, contratapa, lomo y la cubierta completa o con solapas) a partir de un archivo **JSON**, más un `medidas.txt` para la imprenta. Solo PHP: no tiene servidor, ni HTML, ni JavaScript.

## ▶️ Probarlo en un minuto
```bash
cd portadas-svg
php bin/generar.php ejemplos/entradas/platon-apologia.json
```
📂 Escribe en `salida/platon-apologia/`: `portada.svg`, `contratapa.svg`, `lomo.svg`, la cubierta y `medidas.txt`.

## 🧰 Lo que necesitas
- ✅ PHP 8.3 o más, con `ctype`, `mbstring` y `zlib`. **No hace falta `composer install`.**
- 🖼️ Opcional: la extensión `gd` (mide el contraste del texto sobre una imagen).
- 🐍 Solo si vuelves a medir fuentes o kerning: Python 3 con `pip install -r herramientas/requirements.txt`.

## 🗺️ Dónde está cada cosa
| Carpeta | Qué guarda |
|---|---|
| `src/` | el código, por responsabilidad |
| `datos/` | catálogos (a mano), tablas (generadas) y `extra/` (tuyo) |
| `fuentes/` | las fuentes y sus licencias |
| `ejemplos/` | libros de ejemplo y lo que generan (versionado) |
| `docs/` | la documentación por temas |
| `salida/` | lo que escribe el generador (fuera de git) |

## ✅ Antes de dar algo por bueno
```bash
php pruebas/ejecutar.php
php bin/generar.php --comprobar
php bin/esquema.php --comprobar
```

## 🪟 Pasos de Windows al VPS
⚠️ **FALTANTE.** No consta en el repositorio cómo se copian los cambios desde Windows ni si este proyecto se instala en un VPS. Dime cómo lo haces y lo dejo escrito aquí.

## 🔎 Más
- `00-CONTEXTO_IA.md`: el resumen técnico para otra IA.
- `02-PENDIENTES.md`: lo que queda, con prioridad.
- `README.md` y `docs/`: el detalle de cada campo, plantilla y opción.
