"""Las fuentes mínimas e inventadas con las que se prueba preparar_datos de punta a punta."""
import json

from listado.comun import ANIO_EMIGRANTES, ANIO_IDH, ANIO_PIB_NOMINAL, ANIO_PIB_PPA, escribir_dicts
from listado.tablas.columnas import COLUMNAS_PAISES
from pruebas.ayudas import escribir_serie


def csv_en(carpeta, nombre, columnas, filas):
    escribir_serie(carpeta / nombre, filas, columnas)
    return str(carpeta / nombre)


def escribir_fuentes(carpeta):
    """Los CSV de entrada de preparar_datos y el diccionario de argumentos que los nombra."""
    escribir_dicts(carpeta / "paises.csv", COLUMNAS_PAISES, [
        {**dict.fromkeys(COLUMNAS_PAISES, ""), "codigo": codigo, "pais": codigo, "region": "Europa"}
        for codigo in ("AA", "BB", "CC", "DD", "EE", "FF")])
    csv_en(carpeta, "codigos_iso.csv", ("codigo", "codigo_owid", "nombre_iso"),
           [("AA", "AAA", "A"), ("BB", "BBB", "B"), ("CC", "CCC", "C"),
            ("DD", "DDD", "D"), ("EE", "EEE", "E"), ("FF", "FFF", "F")])
    hyde = "Global Population by Region (HYDE (2016) and UN (2017))"
    a = {
        "--co2": csv_en(carpeta, "co2.csv", ("iso_code", "country", "year", "population"),
                          [("AAA", "Aland", 1850, 1_000_000), ("AAA", "Aland", 2024, 4_000_000),
                           ("FFF", "Fland", 2024, 2_000_000),
                           ("", "Europe", 2010, 1e8), ("", "Europe", 2024, 1.2e8)]),
        # DD empieza en 1600 con 500 personas (su poblamiento); EE en 1800, con un hueco antes.
        "--poblacion-owid": csv_en(carpeta, "owid.csv", ("entity", "code", "year", "population_historical"),
                                     [("D", "DDD", 1600, 500), ("D", "DDD", 2023, 50_000),
                                      ("E", "EEE", 1800, 10_000), ("E", "EEE", 2023, 30_000)]),
        "--maddison": csv_en(carpeta, "mad.csv", ("Entity", "Year", "Population"),
                               [("Aland", 1700, 800_000), ("D", 1000, 100)]),
        "--hyde": csv_en(carpeta, "hyde.csv", ("Entity", "Year", hyde), [("Europe", -10000, 1e6), ("Europe", 1500, 1e8)]),
        "--clio": csv_en(carpeta, "clio.csv", ("Entity", "Year", "Population (Clio)"),
                           [("Aland", 1500, 300_000), ("Aland", 1700, 640_000)]),
        "--natalidad-gapminder": csv_en(carpeta, "cbr.csv", ("geo", "time", "cbr"), [("aaa", 2015, 30.0)]),
        "--fecundidad-gapminder": csv_en(carpeta, "tfr.csv", ("country", "time", "tfr"),
                                           [("aaa", 2015, 3.0), ("aaa", 2016, 1.5)]),
        "--idh": csv_en(carpeta, "idh.csv", ("entity", "code", "year", "hdi__sex_total", "owid_region"),
                        [("A", "AAA", ANIO_IDH, 0.8, ""), ("A", "AAA", ANIO_IDH - 1, 0.7, ""), ("F", "FFF", ANIO_IDH, 0.0, "")]),
        "--alfabetizacion": csv_en(carpeta, "alf.csv", ("geo", "time", "lit"), [("aaa", 2009, 90.0), ("bbb", 2020, 70.0)]),
        "--internet": csv_en(carpeta, "net.csv", ("geo", "time", "net"), [("aaa", 2024, 80.0)]),
        "--emigrantes": csv_en(carpeta, "emi.csv", ("country", "time", "emigrant_n"), [("aaa", ANIO_EMIGRANTES, 400_000), ("fff", ANIO_EMIGRANTES, 0)]),
        "--poblacion-gapminder": csv_en(carpeta, "popg.csv", ("geo", "time", "pop"),
                                          [("ccc", 1800, 1000), ("ccc", 2010, 5000), ("ccc", 2030, 9000)]),
        "--libertad": csv_en(carpeta, "fh.csv", ("country", "time", "freedstatus_fh"),
                               [("aaa", 2022, "PF"), ("bbb", 2010, "F")]),
        "--democracia": csv_en(carpeta, "eiu.csv", ("country", "time", "demox_eiu"), [("aaa", 2020, 61.5)]),
        "--corrupcion": csv_en(carpeta, "cpi.csv", ("entity", "code", "year", "cpi_score", "owid_region"),
                                 [("A", "AAA", 2024, 45.0, ""), ("A", "AAA", 2018, 99.0, ""),
                                  ("Sin código", "", 2024, 70.0, "")]),
        "--pib-ppa": csv_en(carpeta, "ppa.csv", ("country", "time", "gdp_pcap"), [("aaa", ANIO_PIB_PPA, 30000.4), ("fff", ANIO_PIB_PPA, 0.0)]),
        "--pib-pc-bm": csv_en(carpeta, "gdp.csv", ("Country Name", "Country Code", "Year", "Value"),
                                [("A", "AAA", ANIO_PIB_NOMINAL, 20000.4),
                                 ("B", "BBB", ANIO_PIB_NOMINAL - 2, 10000)]),
        "--poblacion-bm": csv_en(carpeta, "pop.csv", ("Country Name", "Country Code", "Year", "Value"),
                                   [("A", "AAA", 2023, 4e6), ("B", "BBB", 1960, 1e5), ("B", "BBB", 2022, 2e5),
                                    ("B", "BBB", 2024, 2.5e5)]),
    }
    bm = carpeta / "cbr-bm.json"
    bm.write_text(json.dumps([{"page": 1}, [
        {"countryiso3code": "AAA", "date": "2017", "value": 10.0},
        {"countryiso3code": "AAA", "date": "2014", "value": 99.0},  # antes de 2016 manda Gapminder
        {"countryiso3code": "EEE", "date": "2020", "value": 12.0},
        {"countryiso3code": "", "date": "2020", "value": 5.0}]]), encoding="utf-8")
    a["--natalidad-bm"] = str(bm)
    alfabetizacion = carpeta / "alf-bm.json"
    alfabetizacion.write_text(json.dumps([{"page": 1}, [
        {"countryiso3code": "BBB", "date": "2023", "value": 75.0},  # BB ya la tiene en Gapminder
        {"countryiso3code": "EEE", "date": "2015", "value": 60.0},
        {"countryiso3code": "EEE", "date": "2021", "value": 65.0},
        {"countryiso3code": "FFF", "date": "2009", "value": 50.0}]]), encoding="utf-8")
    a["--alfabetizacion-bm"] = str(alfabetizacion)
    return a
