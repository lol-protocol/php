"""Pruebas de Listado-paises. Uso, desde esta carpeta: python3 -m unittest -v pruebas

Solo biblioteca estándar. Usan series sintéticas con resultado calculado a mano; no tocan los
CSV del proyecto (las pruebas de main() trabajan en una carpeta temporal). Cada módulo prueba una
parte, y `python3 -m unittest pruebas` corre los de todos los archivos de esta carpeta: uno nuevo entra solo.
`pruebas/navegador/` (Chromium con Playwright) es una subcarpeta y no se carga aquí: la corre pruebas_navegador.py.
"""
import pkgutil
import unittest


def load_tests(cargador, _pruebas, _patron):
    """Lo que llama unittest al cargar este paquete: las pruebas de cada módulo de la carpeta."""
    return unittest.TestSuite(cargador.loadTestsFromName(f"{__name__}.{modulo.name}")
                              for modulo in pkgutil.iter_modules(__path__) if not modulo.ispkg)
