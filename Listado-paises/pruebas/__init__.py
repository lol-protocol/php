"""Pruebas de Listado-paises. Uso, desde esta carpeta: python3 -m unittest -v pruebas

Solo biblioteca estándar. Usan series sintéticas con resultado calculado a mano; no tocan los
CSV del proyecto (las pruebas de main() trabajan en una carpeta temporal). Cada módulo prueba una
parte; este archivo los reúne para que `python3 -m unittest pruebas` los corra todos.
`pruebas/navegador/` (Chromium con Playwright) no se importa aquí: lo corre pruebas_navegador.py.
"""
from pruebas.calculo import CalculoPorPais
from pruebas.catalogo import Catalogo
from pruebas.comun import AyudantesComunes
from pruebas.descarga import Descarga, Reintentos
from pruebas.despliegue import ArgumentosDelDespliegue
from pruebas.documentos import Documentos
from pruebas.exportes import Exportes
from pruebas.generador import GeneradorDeTablas
from pruebas.lenguas import MedirLenguas, PonerIp
from pruebas.mapa import Geometria, Proyeccion, Trazados
from pruebas.natalidad_regional import NatalidadRegional
from pruebas.niveles import ReglasDeNivel
from pruebas.poblacion import CargaYCalculo, InterpolacionYNacimientos
from pruebas.preparacion_columnas import ColumnasPreparadas
from pruebas.preparacion_series import SeriesDePoblacion
from pruebas.punta_a_punta_datos import PrepararDatosDePuntaAPunta
from pruebas.punta_a_punta_lenguas import PrepararLenguasDePuntaAPunta
from pruebas.resumen import ResumenDelReadme
from pruebas.sugerencias import Sugerencias
from pruebas.validacion import ErroresDeEdicion, OrdenYTextos, ReglasEntreArchivos, ValidacionDeFilas

__all__ = [
    "CalculoPorPais",
    "Catalogo",
    "AyudantesComunes",
    "Descarga",
    "Reintentos",
    "ArgumentosDelDespliegue",
    "Documentos",
    "Exportes",
    "GeneradorDeTablas",
    "MedirLenguas",
    "PonerIp",
    "Geometria",
    "Proyeccion",
    "Trazados",
    "NatalidadRegional",
    "ReglasDeNivel",
    "CargaYCalculo",
    "InterpolacionYNacimientos",
    "ColumnasPreparadas",
    "SeriesDePoblacion",
    "PrepararDatosDePuntaAPunta",
    "PrepararLenguasDePuntaAPunta",
    "ResumenDelReadme",
    "Sugerencias",
    "ErroresDeEdicion",
    "OrdenYTextos",
    "ReglasEntreArchivos",
    "ValidacionDeFilas",
]
