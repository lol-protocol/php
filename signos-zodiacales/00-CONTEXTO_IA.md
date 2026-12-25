# 🤖 Contexto para otra IA · signos-zodiacales

Carpeta `signos-zodiacales/` del monorepo `lol-protocol/php`. Versión de los datos: la de `datos/signos.json`. Responde y documenta en **español**.

## Qué es
Datos y consultas sobre los 12 signos occidentales y los 12 animales chinos en 30 idiomas, con ilustraciones SVG, y extras de cultura popular (72 ángeles y 72 demonios, tres sistemas de árboles, numerología). Es referencia cultural, sin respaldo científico: las fichas lo dicen.

## Stack
- **Python 3, solo biblioteca estándar** (probado con 3.11, 3.12, 3.13 y 3.14). Playwright 1.55.0 solo para la prueba de la galería.
- **PHP 8.1 o más**, sin Composer, con la extensión `mbstring` (obligatoria) e `intl` (opcional, para quitar acentos).
- Sin base de datos, sin servidor y sin secretos.

## Arquitectura
- `datos/*.json` es la **fuente de verdad**: `signos`, `anio-nuevo-lunar`, `espiritus`, `arboles` y `numerologia`.
- `zodiaco.py` son las consultas (signo de una fecha, animal de un año, decanatos, los 72, árboles, Luna y numerología): es la fachada de `zodiaco_nucleo/`, un módulo por tema, los mismos de `php/src/Nucleo/`.
- `generar.py` es la fachada de 17 módulos `generar_*.py`: valida los datos y escribe `constelaciones/`, `constelaciones-sin-fondo/`, `por-idioma/`, `revision/`, `galeria.html` y `datos/vectores.json`.
- `datos/vectores.json` son las respuestas de `zodiaco.py` a entradas fijas: **Python manda** y el port `php/src/Zodiaco.php` (la API) y `php/src/Nucleo/` (una clase por tema: `Occidental`, `Chino`, `Espiritus`, `Arboles`, `Luna`, `Numerologia`…) se prueba contra ellas.
- `manifiesto.tsv` lo escribe el script común del repo (`.github/scripts/manifiesto.py`) y no entra en la CI.

## Decisiones (no las cambies sin preguntar)
- **Husos:** cada tradición cuenta el día como ella lo define (el año chino a la hora de China, la Luna en UTC). No se unificó en UTC porque rompe el año chino.
- **Tramos** (decanatos y los 72): un año de 365 días; el 29/02 cuenta con el 28/02.
- **Legiones** de los demonios: las cifras de Wikipedia, aunque las ediciones de la *Goetia* y de Weyer no coinciden.
- **Revisión nativa de los idiomas: no habrá.** Los 30 siguen en `sin_revisar` y las fichas lo avisan. Los paquetes de `revision/` se conservan como referencia.
- **Árboles:** el horóscopo y los nakshatras se contrastaron con dos listas cada uno (README, «Los árboles»); los 12 nakshatras en que las fuentes no coinciden llevan `"variable": true`.
- Una ficha no puede decir dos veces la misma palabra en un idioma (lo comprueba el validador).
- Nada de código sin uso se borra: se marca `@deprecated`.

## Comandos (desde la carpeta)
- Todo: `python3 generar.py --comprobar && python3 -m unittest pruebas && python3 -m doctest zodiaco.py && php php/pruebas/ejecutar.php`
- Regenerar lo generado: `python3 generar.py`
- Navegador (solo en la CI o con Playwright): `python3 pruebas_navegador.py`
- Manifiesto (desde la raíz del repo): `python3 .github/scripts/manifiesto.py signos-zodiacales`
- Despliegue a un VPS: `./despliegue/desplegar-vps.sh` simula y con `--aplicar` respalda y copia por SSH + tar (nunca borra en el servidor). Los datos del servidor van en `despliegue/.env` (plantilla: `despliegue/.env.ejemplo`; el `.env` no se sube).

## Reglas del repo
- Un PR por carpeta, abierto **en borrador**; cuándo se fusiona lo dice el `CLAUDE.md` de la raíz (hoy: lo fusiona quien lo abrió, cuando todos los checks están en verde).
- Antes de empezar: `git fetch origin`, mirar los PR abiertos y trabajar contra `origin/master`.
- Cambios en archivos compartidos (README raíz, `CLAUDE.md`…) van en un PR chico aparte.
- Nunca fuerces un push. Rama de trabajo de esta sesión: `ccr-8804f7dd-pba2rj`.
- Espera a que terminen todos los checks de la CI antes de decir que está en verde.

## Versionado
`datos/signos.json` lleva `version`; la primera entrada de `CHANGELOG.md` tiene que coincidir (lo comprueba el generador). Mayor: cambia el esquema o lo que devuelven las consultas. Menor: datos, campos o funciones nuevos. Parche: un texto, una fecha o una figura corregidos.
