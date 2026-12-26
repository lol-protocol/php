# 🤖 Contexto para otra IA: `etiquetador-pos/`

Etiquetador de categorías gramaticales (UPOS de Universal Dependencies). Lee antes el `CLAUDE.md` de la raíz. El detalle está en `README.md`, `api.md` e `idiomas.md`.

## Stack
Python 3.10 o más, solo biblioteca estándar. En el VPS, gunicorn detrás de Nginx.

## Arquitectura
- `etiquetar.py`: línea de comandos. `app.py`: API web (WSGI).
- `etiquetador/`: tokenizador, perceptrón promediado, léxico de colores, idiomas, configuración y lectura de peticiones.
- `modelo/<código>.json.gz`: los modelos ya entrenados, generados por `entrenar.py`.
- `evaluacion*.md`: los informes, generados por `evaluar.py` y `evaluar_literario.py`.
- `oro/`: oraciones anotadas para medir fuera de la prensa.

## Dependencias con otras carpetas
- Lee `../Listado-colores/exportes/lexico-ud.tsv`.
- `citas-pos/` guarda lo que da este etiquetador: si cambias el modelo, el tokenizador o el léxico, corre desde la raíz `php citas-pos/bin/segundo-etiquetador.php` y sube lo que cambie, o su CI falla.

## Decisiones (no las cambies sin preguntar)
- Modelo propio en vez de spaCy o Stanza: sin dependencias, pequeño y con el mismo resultado en cualquier máquina.
- El entrenamiento es determinista: el mismo corpus y código dan el mismo archivo, byte a byte.
- Códigos de idioma de tres letras (ISO 639-3).
- El corpus no se guarda en el repositorio: se baja en una versión fija y se compara con `fuentes.sha256`.
- Cada modelo hereda la licencia de su corpus (ver `idiomas.md`). La atribución tiene que acompañarlo.
- La API no guarda ni registra el texto que recibe.

## Variables de entorno (todas opcionales)
`ETIQUETADOR_IDIOMAS`, `ETIQUETADOR_MAX_BYTES` y `ETIQUETADOR_ORIGENES` (ver `api.md`).

## Comandos (desde esta carpeta)
- `python3 -m unittest -v pruebas`
- `python3 descargar_corpus.py --destino /tmp/ancora`
- `python3 entrenar.py --corpus /tmp/ancora --comprobar`
- `python3 evaluar.py --corpus /tmp/ancora --comprobar --minimo 97.5`
