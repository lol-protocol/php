# Esquema JSON del libro

`datos/esquema/libro.schema.json` describe, en JSON Schema (draft 2020-12), el archivo de un libro: sus campos, el largo máximo de cada texto, los límites de las medidas, las plantillas, el tema, el degradado y los colores. Un editor que lo conozca autocompleta los campos y marca el error mientras escribes, sin correr el generador.

## Usarlo

En VS Code, en el JSON del libro:

```json
{
  "$schema": "../../datos/esquema/libro.schema.json",
  "titulo": "…",
  "autor": "…"
}
```

(la ruta es respecto a la carpeta del archivo; el generador ignora `$schema`). O en `.vscode/settings.json`:

```json
{ "json.schemas": [{ "fileMatch": ["ejemplos/entradas/*.json"], "url": "./portadas-svg/datos/esquema/libro.schema.json" }] }
```

## Qué dice y qué no

Dice lo que se puede ver sin leer el libro: tipos, largos máximos, rangos, listas cerradas (`plantilla`, `tema`, `lomo_direccion`, formatos con nombre) y que `titulo` y `autor` son obligatorios. Rechaza campos que no existen (un `isbm` mal escrito). `tradicion` y `categoria` traen sus claves como ejemplos, no como lista cerrada: el generador también acepta el nombre.

No dice lo que depende del contenido: que el dígito de control de un ISBN o un ISSN cuadre, que `solapas_mm` quepa en la portada, que el texto contraste con el fondo, que la imagen exista. Eso lo sigue revisando el generador, que avisa o falla con el id del libro.

## Mantenerlo

No se escribe a mano: lo arma `src/Libro/EsquemaJson.php` con las mismas constantes que usan los lectores (largos, límites, plantillas, catálogos). Si cambias un límite o agregas un campo:

```bash
php bin/esquema.php              # reescribe datos/esquema/libro.schema.json
php bin/esquema.php --comprobar  # sale con 1 si no está al día (lo corre la CI)
```

Un campo nuevo del libro entra en `EsquemaJson`; una prueba falla si alguna columna de la lista de libros no está en el esquema.
