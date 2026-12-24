# Contexto para otra IA: Listado-paises

## Qué es
Generador en Python 3.13 (solo biblioteca estándar) de una tabla de países y territorios con dos juegos de índices propios: genealogía (IG interés, IO operabilidad) y etiquetador POS (IL lectura, IP/IPL recurso de la lengua), y de los nacidos acumulados en la historia (con banda de incertidumbre). Cifras actuales: bloque «Resumen» de `README.md` (no se repiten aquí).

## Decisiones que no se cambian sin preguntar
- Los archivos que otros proyectos leen se quedan en la raíz: `paises.csv`, `codigos_iso.csv`, `priorizacion.csv` (los usan `siluetas-ancestrales/` y `mortalidad-historica/`).
- La regla vigente de prioridad y exclusión es `ESCENARIOS_GEN[0]` y `ESCENARIOS_POS[0]` (`listado/tablas/escenarios.py`); `priorizacion.csv` sale de ahí.
- Genealogía excluye con IO ≤ 1; POS, con IP local ≤ 1 solo si además IO ≤ 1 (`UMBRAL_*` en `listado/tablas/columnas.py`). Los topes de IO por internet y de IL por alfabetización están en `listado/niveles.py`.
- No se borra código sin uso: se marca `@deprecated` (`preparar_lenguas.escribir`; `leer`, `empalmar` y `EMPALME_MAXIMO` en `listado/preparacion/`; `FUENTES_RETIRADAS` en `listado/descarga/catalogo.py`).
- Los datos de personas reales no entran: solo estadística por país.

## Arquitectura
- Scripts de entrada en la raíz, cortos; la lógica está en `listado/`:
  `rutas.py` (todas las rutas, clase `Rutas`), `comun.py` (CSV y años), `niveles.py`, y los paquetes `descarga/`, `lenguas/`, `mapa/`, `poblacion/`, `preparacion/`, `sugerencias/`, `tablas/`.
- `datos/estaticos/`: lo que se decide a mano (`paises_pos.csv`, `niveles_lenguas.csv`, `fuentes.sha256`). `datos/generados/`: lo que escriben los scripts.
- `informes/`, `exportes/`, `vista.html` y el bloque «Resumen» del README son salida generada. `plantillas/` trae la estructura, estilos y script de la vista.
- Flujo: `descargar_fuentes.py --rehacer` → `preparar_datos.py`, `historia_poblacion.py`, `preparar_lenguas.py`, `preparar_mapa.py` → `generar_tabla.py`.
- Convención `--comprobar`: genera en memoria y falla si lo guardado no coincide.

## Pruebas
- `python3 generar_tabla.py --comprobar` y `python3 -m unittest pruebas` (`pruebas/` es un paquete, un módulo por tema; las de `main()` usan `Rutas` temporales).
- `python3 pruebas_navegador.py`: `vista.html` en Chromium con Playwright 1.55.0 (variable `CHROMIUM`).
- CI: `.github/workflows/pruebas-listado-paises.yml` (también importa el SQL a PostgreSQL).

## Dependencias y red
- Sin paquetes externos salvo Playwright (solo la prueba del navegador).
- Fuentes: Our World in Data, Gapminder, Banco Mundial, Natural Earth, UD, MasakhaPOS, Common Crawl; fijadas por commit salvo las de Our World in Data (el grapher) y la API del Banco Mundial, y verificadas con SHA-256 salvo la última (`SIN_HASH`).
- La web de HYDE tiene una verificación anti-bots (Anubis): no se salta.

## Despliegue
`despliegue/desplegar-vps.sh [--aplicar] [--destino RUTA]` copia `vista.html`, `priorizacion.csv` y `exportes/` a una carpeta (la ruta no está fijada: hay que darla). Sin `--aplicar` solo simula; con él respalda lo existente en `.respaldo/` y copia con `cp`, sin `--delete`.

## Para cambiar algo
Edita el CSV o el módulo, corre `python3 generar_tabla.py`, revisa el cambio de los datos y vuelve a correr `--comprobar` y las pruebas. Un PR por carpeta de proyecto, en borrador.
