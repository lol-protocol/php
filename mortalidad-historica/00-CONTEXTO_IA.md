# Contexto para otra IA: mortalidad-historica

Carpeta de un monorepo (`lol-protocol/php`). Lee antes el `CLAUDE.md` de la raíz: manda sobre este archivo. Se responde y documenta en español.

## Qué es
Datos y consultas sobre esperanza de vida (1800-2009 por país, década, sexo y edad), epidemias, un glosario de causas de defunción históricas en 20 idiomas (ISO 639-3), series de Londres (1629-1902) y de Inglaterra y Gales (1541-2015), hereditarias y registro civil. **Solo estadística y vocabulario: nunca datos de personas reales** ni funciones que reciban una persona (ver `PRIVACIDAD.md`).

## Stack
- Python 3.10+ solo con biblioteca estándar (`*.py` en la raíz de la carpeta) y `pruebas/` con unittest.
- Port a PHP 8.1+ (`php/src/`, necesita intl y mbstring) y a JavaScript (`js/mortalidad.js` y `js/mortalidad/`, un módulo por tema).
- Sin dependencias externas ni Composer.

## Arquitectura
- Datos en `datos/*.csv`; `preparar_*.py` los arma desde fuentes fijadas por SHA-256 (`fuentes.sha256`, `descargar_fuentes.py`).
- `validacion*.py` valida los CSV; `consultas_*.py` (fachada `consultas.py`) son las consultas; `textos.py` los ayudantes de texto; `comun.py` constantes y lectura de CSV; `modelo.py` el modelo log-cuadrático.
- Lo generado (`por-idioma/`, `epidemias.md`, `revisiones.md`, `vista.html`, `datos/vectores.json`, el «Resumen» del README) lo escribe `generar_tabla.py` y `--comprobar` falla si no está al día. No se edita a mano.
- `datos/vectores.json` lo genera Python y PHP y JS se prueban contra él (también las listas que repiten a mano: idiomas, regiones, sexos, confianzas y los grupos de edad del modelo, bajo `constantes`): **si cambias una consulta, regenera y sigue el cambio** en la clase de `php/src/` que le corresponde (`Mortalidad.php` y sus traits `ConsultasDe*.php` solo delegan en `Causas`, `Epidemias`, `Esperanza`, `EdadesDeMuerte`, `Londres` e `Inglaterra`) y en `js/mortalidad.js`.
- `vista.html` = `vista_plantilla.html` + `js/mortalidad/*.js` y `js/mortalidad.js` + `js/vista/*.js` y `js/vista.js` + tablas + idiomas (`vista_html.py`; el orden de cada carpeta está en su `modulos.json`).
- Archivos de unas cien líneas, modularizados por tema (no recortados): helpers en `comun.py`, `md.py`, `textos.py`, `validacion_base.py` (`recorrer_filas`, `Errores.en`), `validacion_campos.py` (reglas por campo con un `aviso` ya atado a su fila) y `js/mortalidad/base.js`.

## Decisiones que no se cambian sin preguntar
- Códigos de idioma ISO 639-3 de tres letras.
- Sin revisión de hablantes nativos del glosario; no se tocan términos étnicos, religiosos ni de discapacidad.
- No se borra código sin uso: se marca `@deprecated`.
- Los PR van en borrador, y cada sesión fusiona los suyos cuando están en verde (regla del `CLAUDE.md` raíz).

## Comandos
- `python3 generar_tabla.py --comprobar` · `python3 -m unittest pruebas`
- `php php/pruebas/ejecutar.php` (casos en `php/pruebas/casos/`) · desde `php/`: `phpstan analyse` (nivel max)
- `node --test 'js/*.test.js'`
- `python3 descargar_fuentes.py --destino <carpeta> --rehacer` (necesita red y `Listado-paises/` al lado)
- `despliegue/desplegar-vps.sh [--aplicar]`: copia al VPS (simula sin argumentos).
