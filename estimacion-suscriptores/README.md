# 📚🌳 estimacion-suscriptores

Estima, por país, cuántas personas podrían suscribirse a una **biblioteca virtual** y a una **plataforma de genealogía**.

> ⚠️ **Son techos, no previsiones.** El modelo calibra la conversión para reproducir a un líder conocido en sus mercados y la extrapola al resto.

## 📁 Archivos

| Archivo | Qué hace |
|---|---|
| `descarga-wb.py` | 🌐 Baja los datos del Banco Mundial y escribe el listado por país y los deciles de ingreso |
| `estimar.py` | 🎯 Genera la estimación; con `--comprobar` falla si no está al día |
| `velocidad.py` | 🚀 Velocidad de internet por país (opcional; su salida no se versiona) |
| `_entradas.py`, `_wb_api.py`, `_derivar.py`, `_calidad.py`, `_ingreso.py`, `_modelo.py` | 🧩 Módulos de lectura, descarga y cálculo |
| `_mapa.py`, `_parquet.py` | 🗺️ Módulos de `velocidad.py`; solo `_parquet.py` usa una librería externa |
| `_test_modelo.py`, `_test_reglas.py`, `_test_integracion.py` | 🧪 Pruebas propias, sin librerías |
| `datos/supuestos.tsv` | ⚙️ Precios, factores y anclas |
| `datos/variantes.tsv` | 🔀 Cambios de supuestos que forman el mínimo y el máximo |
| `datos/configuracion.tsv`, `datos/indicadores.tsv` | 🔧 Umbrales de calidad e indicadores que se piden |
| `datos/diccionario-variables.tsv` | 📖 Qué es cada columna y de dónde sale |
| `datos/generados/` | 📊 `estimacion-suscriptores.tsv` (ordenado por genealogía), `listado-paises-suscripciones.tsv` e `ingreso-deciles.tsv` |

## ▶️ Uso

Python 3.11 o más, sin dependencias. Desde esta carpeta:

```bash
python3 estimar.py                      # recalcula tras editar datos/supuestos.tsv o datos/variantes.tsv
python3 -m unittest discover -p "_test_*.py"
python3 descarga-wb.py                  # actualiza los datos (unos 10 minutos); luego corre estimar.py
```

Usa los índices de `../Listado-paises/` (genealogía, lectura y operabilidad). Si cambian, corre `python3 estimar.py`.

## 🧮 Cómo se calcula

1. 👥 Adultos (15 años o más).
2. 💳 Pueden pagar en línea: el menor entre internet y la tarjeta (crédito o débito) más extendida.
3. 💵 Les alcanza: el precio no supera `umbral_gasto_pct` de su ingreso (distribución por decil).
4. 📈 Interés (lectura o genealogía) y operabilidad del país; con operabilidad 1 se excluye.
5. ⚓ Conversión calibrada con `ancla_*` de `datos/supuestos.tsv`.

`_mercado_min`, `_mercado_base` y `_mercado_max` son el mercado si se rindiera como el líder. `_tus_suscriptores` aplica `cuota_captura_pct`, que es un **supuesto**.

## ⚠️ Límites

- ⚓ Las anclas salen de resúmenes de búsqueda: ni [Ancestry](https://www.accessnewswire.com/newsroom/en/publishing-and-media/for-generations-to-come-ancestry-publishes-2025-impact-report-1162370) ni [Everand/Scribd](https://blog.everand.com/scribd-grows-catalog-and-gives-readers-access-to-1000-magazines) se abrieron en la fuente. La de Scribd incluye documentos y presentaciones, y es la que más pesa en la biblioteca.
- 📚 Con [Storytel en los países nórdicos](https://www.inderes.dk/en/releases/storytel-group-reports-accelerating-growth-the-largest-subscriber-increase-since-2023-and-continued-expansion-of-the-adjusted-ebitda-margin-on-a-rolling-twelve-month-basis-full-year-guidance-confirmed) como ancla, el mercado de la biblioteca es unas diez veces mayor: es el máximo.
- 💳 Tener tarjeta no es pagar: donde hay dato (`compro_online_pago_pct`), la mediana de quienes pueden y además han pagado ronda el 28 %.
- 🕳️ Sin fuente: potencia de los dispositivos, porcentaje del sueldo en suscripciones y frecuencia de compra. Taiwán no está.

## 🚀 Velocidad de internet (opcional)

Datos abiertos de [Ookla](https://github.com/teamookla/ookla-open-data) con licencia **CC BY-NC-SA 4.0: no permite uso comercial**. Por eso ni las entradas ni la salida se versionan, y no intervienen en la estimación. No es comparable con el Speedtest Global Index.

```bash
python3 -m venv venv && ./venv/bin/pip install -r requisitos-velocidad.txt
mkdir -p datos/descargas/atlas datos/descargas/paises && cd datos/descargas
B=https://ookla-open-data.s3.amazonaws.com/parquet/performance
curl -o fija.parquet "$B/type=fixed/year=2026/quarter=3/2026-07-01_performance_fixed_tiles.parquet"
curl -o movil.parquet "$B/type=mobile/year=2026/quarter=3/2026-07-01_performance_mobile_tiles.parquet"
npm pack world-atlas@2.0.2 world-countries@5.1.0
tar -xzf world-atlas-2.0.2.tgz -C atlas && tar -xzf world-countries-5.1.0.tgz -C paises && cd ../..
./venv/bin/python velocidad.py datos/descargas/atlas/package/countries-10m.json \
	datos/descargas/paises/package/countries.json datos/descargas/fija.parquet datos/descargas/movil.parquet
```

## 📜 Fuentes y licencias

- [Banco Mundial](https://data.worldbank.org) (WDI, Global Findex, PIP, indicadores de empleo): CC BY 4.0.
- `Listado-paises/`: índices propios del repositorio.
