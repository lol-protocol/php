# API web del etiquetador

[`app.py`](app.py) pone el etiquetador detrás de HTTP: recibe un texto y devuelve cada palabra con su UPOS, igual que `etiquetar.py --formato json`. Es una aplicación WSGI con solo la biblioteca estándar, así que corre con el servidor de prueba de Python o con gunicorn detrás de Nginx, sin instalar nada más.

No guarda ni registra el texto que recibe: los registros traen solo el método, la ruta y el estado.

## Probarla en tu máquina

Desde esta carpeta:

```sh
python3 app.py                    # http://127.0.0.1:8000 (--puerto y --host para cambiarlo)
```

```sh
curl -s http://127.0.0.1:8000/etiquetar \
     -H 'Content-Type: application/json' \
     -d '{"texto": "Del cielo azul cayó una rosa.", "idioma": "spa"}'

# o el texto tal cual, con las opciones en la URL
curl -s 'http://127.0.0.1:8000/etiquetar?idioma=eng' \
     -H 'Content-Type: text/plain' --data-binary @texto.txt
```

El servidor de prueba no es para producción: en el VPS va gunicorn (ver más abajo).

## Rutas

| Ruta | Qué devuelve |
|---|---|
| `GET /` | Las rutas que hay. |
| `GET /salud` | `{"estado": "ok"}`, para comprobar que el servicio responde. |
| `GET /idiomas` | Los idiomas que se pueden pedir, el predeterminado y, de cada uno, el corpus, la licencia y a quién atribuirlo. |
| `POST /etiquetar` | El texto etiquetado. |

### `POST /etiquetar`

Con `Content-Type: application/json`, un objeto con estos campos:

| Campo | Obligatorio | Qué es |
|---|---|---|
| `texto` | sí | El texto, como cadena. |
| `idioma` | no | `spa` (por omisión), `eng`, `fra`, `por` o `deu`: códigos ISO 639-3, de tres letras, como en el resto del repositorio. |
| `lexico` | no | `false` para no usar el léxico de colores (como `--sin-lexico`). Por omisión, `true`. |
| `formato` | no | `json` (por omisión) o `conllu`, que devuelve CoNLL-U como texto plano. |

Con `Content-Type: text/plain`, el cuerpo es el texto y `idioma`, `lexico` y `formato` van en la URL (`?idioma=fra&lexico=false`). El texto nunca va en la URL, porque quedaría en los registros de Nginx.

La respuesta:

```json
{
  "idioma": "spa",
  "modelo": {"corpus": "UD_Spanish-AnCora", "licencia": "CC BY 4.0", "atribucion": "Taulé, Martí y Recasens, …"},
  "lexico_colores": true,
  "palabras": 8,
  "oraciones": [[
    {"texto": "Del", "inicio": 0, "fin": 3, "palabras": [
      {"forma": "De", "upos": "ADP", "origen": "diccionario"},
      {"forma": "el", "upos": "DET", "origen": "diccionario"}]},
    {"texto": "cielo", "inicio": 4, "fin": 9, "palabras": [{"forma": "cielo", "upos": "NOUN", "origen": "modelo"}]}
  ]]
}
```

`oraciones` es lo mismo que da `etiquetar.py --formato json` (ver el [README](README.md#cómo-se-usa)). `inicio` y `fin` cuentan caracteres del texto recibido (puntos de código de Unicode), no bytes. En JavaScript, `texto.slice(inicio, fin)` coincide mientras el texto no traiga caracteres fuera del plano básico, como los emoji; para esos casos, `Array.from(texto).slice(inicio, fin).join("")`.

`modelo.atribucion` está ahí porque los modelos son obras derivadas de corpus CC BY y CC BY-SA: si una página muestra las etiquetas, tiene que mostrar también esa atribución (ver [«Corpus y licencia»](README.md#corpus-y-licencia) e [`idiomas.md`](idiomas.md)).

### Errores

Siempre en JSON, `{"error": "…"}`, con el estado HTTP:

- **400**: falta `texto`, un campo no es del tipo esperado, el idioma no está, sobra un campo, el JSON está roto o el cuerpo no es UTF-8.
- **404** y **405**: la ruta no existe o no acepta ese método.
- **413**: el cuerpo pasa del máximo (100.000 bytes por omisión).
- **415**: el `Content-Type` no es `application/json` ni `text/plain`.
- **500**: error interno. La traza va al registro del servicio, sin el texto.

## Configuración

Variables de entorno, todas opcionales:

| Variable | Por omisión | Qué hace |
|---|---|---|
| `ETIQUETADOR_IDIOMAS` | todos los que tienen modelo | Los idiomas que se ofrecen, separados por comas (`spa,eng`). |
| `ETIQUETADOR_MAX_BYTES` | `100000` | Tamaño máximo del cuerpo de una petición. |
| `ETIQUETADOR_ORIGENES` | ninguno | Sitios que pueden llamarla desde el navegador (CORS), separados por comas (`https://contrastocolor.cl`), o `*` para cualquiera. Sin esto, solo se puede llamar desde el servidor o desde el mismo dominio. |

Cada modelo se carga la primera vez que se pide y queda en memoria, una sola vez por idioma (con `"lexico": false` se usa el mismo modelo): unos 70 MB el español y hasta unos 50 MB cada uno de los otros, por cada proceso de gunicorn. Con los cinco idiomas, un proceso llega a unos 280 MB. En un VPS de 1 o 2 GB, deja solo los idiomas que uses con `ETIQUETADOR_IDIOMAS` o baja los procesos con `GUNICORN_WORKERS=2` al correr `06_B`.

## Servirla en el VPS

Con los scripts de [`vps-setup/`](../vps-setup/README.md) (Ubuntu 24.04, Nginx, Certbot, sin Docker), que ya montan una app Python con gunicorn, su usuario de sistema y su servicio systemd. En el ejemplo la app se llama `etiquetador`, el dominio es `api.ejemplo.cl` y el puerto local es `8010`; cambia los tres por los tuyos. Desde la carpeta `vps-setup/` del servidor:

1. **Crea la app.** `APP_DB=0` porque no usa base de datos, `MAX_UPLOAD=1M` porque no necesita subidas grandes y `RATE_LIMIT=2r/s` porque cada petición puede ocupar cerca de un segundo de CPU (ver «Si queda abierta a internet»):

   ```sh
   APP_DB=0 MAX_UPLOAD=1M RATE_LIMIT=2r/s ./06_B-setup-python-app.sh etiquetador api.ejemplo.cl 8010
   ./04-setup-ssl.sh api.ejemplo.cl tu-correo@ejemplo.cl
   ```

   Eso deja el usuario `app-etiquetador`, la carpeta `/var/www/etiquetador` con su entorno virtual y gunicorn, el servicio `etiquetador` y Nginx reenviando `api.ejemplo.cl` a `127.0.0.1:8010` con HTTPS.

2. **Dile a gunicorn dónde está la API.** El servicio de `06_B` corre `gunicorn app:app` en la carpeta de la app, y el repositorio trae la API en `etiquetador-pos/`. `--chdir` en el `.env` de la app lo resuelve sin tocar el servicio, y sobrevive a volver a correr `06_B`:

   ```sh
   sudo -u app-etiquetador sh -c 'umask 077; cat >> /var/www/etiquetador/.env' <<'FIN'
   GUNICORN_CMD_ARGS=--chdir /var/www/etiquetador/etiquetador-pos
   ETIQUETADOR_IDIOMAS=spa,eng
   FIN
   ```

   La segunda línea es opcional (ver «Configuración»); agrega ahí también `ETIQUETADOR_ORIGENES` si la vas a llamar desde el navegador.

3. **Baja el código y arráncala.** `10_C` clona el repositorio en `/var/www/etiquetador` como el usuario de la app, aparta la app de ejemplo y reinicia el servicio:

   ```sh
   ./10_C-deploy-app.sh etiquetador --repo https://github.com/lol-protocol/php.git --branch master
   curl -s https://api.ejemplo.cl/salud
   ```

   Para actualizar después, basta `./10_C-deploy-app.sh etiquetador`.

Si algo falla, `sudo journalctl -u etiquetador -n 50` muestra el registro del servicio.

### Si queda abierta a internet

La API no pide clave: cualquiera que conozca el dominio puede usarla, y cada petición ocupa CPU (un texto de 100 KB, cerca de un segundo). Si no la vas a abrir al público, lo más simple es no publicar el dominio o llamarla solo desde tus otras apps del mismo servidor, por `http://127.0.0.1:8010`.

Si la abres, `06_B` ya limita cuántas peticiones acepta Nginx por dirección IP: con `RATE_LIMIT=2r/s`, como en el paso 1, son 2 por segundo, con una ráfaga de 20 (`RATE_BURST`), y lo que pasa recibe un 429. Las demás apps Python se quedan en el valor por omisión de `vps-setup/`, 10 por segundo. Para cambiar el límite, vuelve a correr el paso 1 con otro `RATE_LIMIT`: el límite vive en el sitio de Nginx que escribe `06_B`, así que correr `06_B` sin él lo deja en 10.

## Pruebas

`pruebas/test_api.py` llama a la aplicación directamente y también por HTTP con el servidor de prueba, sin red ni dependencias. Corre con el resto:

```sh
python3 -m unittest -v pruebas
```
