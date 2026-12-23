"""Pruebas de los argumentos de despliegue/desplegar-vps.sh."""
import os
import subprocess
import unittest

from pruebas.ayudas import RUTAS


@unittest.skipIf(os.name == "nt", "el script es de bash, para el servidor")
class ArgumentosDelDespliegue(unittest.TestCase):
    def correr(self, *argumentos):
        return subprocess.run(["bash", "despliegue/desplegar-vps.sh", *argumentos], cwd=RUTAS.raiz,
                              capture_output=True, text=True, encoding="utf-8")

    def test_destino_sin_ruta_se_rechaza_en_vez_de_tomar_la_opcion_siguiente_como_carpeta(self):
        for argumentos in (("--destino",), ("--destino", "--aplicar"), ("--destino", "")):
            corrida = self.correr(*argumentos)
            self.assertEqual((corrida.returncode, corrida.stdout), (2, ""), argumentos)
            self.assertIn("Falta la ruta tras --destino", corrida.stderr)

    def test_la_ayuda_muestra_solo_la_cabecera(self):
        ayuda = self.correr("--help").stdout
        self.assertIn("Uso: despliegue/desplegar-vps.sh", ayuda)
        self.assertTrue(ayuda.rstrip().endswith("monta el destino con sshfs."), ayuda)
