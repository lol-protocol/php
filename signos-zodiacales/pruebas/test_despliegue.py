"""despliegue/desplegar-vps.sh con un `ssh` de mentira que ejecuta los comandos en este equipo: ningún servidor de por medio."""
import os
import shutil

from .apoyo import *  # noqa: F401,F403


@unittest.skipUnless(os.name == "posix" and shutil.which("bash") and shutil.which("tar"), "necesita bash y tar")
class PruebasDelDespliegue(unittest.TestCase):
    def setUp(self):
        temporal = tempfile.TemporaryDirectory()
        self.addCleanup(temporal.cleanup)
        self.raiz = pathlib.Path(temporal.name).resolve()
        self.proyecto, self.destino = self.raiz / "proyecto", self.raiz / "sitio"
        (self.proyecto / "despliegue").mkdir(parents=True)
        self.guion = self.proyecto / "despliegue" / "desplegar-vps.sh"
        shutil.copy(generar.RAIZ / "despliegue" / "desplegar-vps.sh", self.guion)
        for nombre in ("despliegue/.env", "despliegue/.env.bak"):
            (self.proyecto / nombre).write_text(f"VPS_HOST=ejemplo.test\nVPS_USUARIO=ana\nVPS_RUTA={self.destino}\n", encoding="utf-8")
        (self.proyecto / "hola.txt").write_text("nuevo", encoding="utf-8")
        (self.raiz / "bin").mkdir()
        ssh = self.raiz / "bin" / "ssh"
        ssh.write_text(f'#!/usr/bin/env bash\necho llamada >> "{self.raiz}/llamadas"\nexec bash -c "${{@: -1}}"\n', encoding="utf-8")
        ssh.chmod(0o755)

    def desplegar(self, *argumentos):
        entorno = {**os.environ, "PATH": f"{self.raiz / 'bin'}{os.pathsep}{os.environ['PATH']}"}
        return subprocess.run(["bash", str(self.guion), *argumentos], capture_output=True, text=True, env=entorno)

    def respaldos(self):
        return list(self.raiz.glob("sitio.respaldo-*"))

    def test_sin_argumentos_no_llama_a_ssh_y_no_lista_ningun_secreto(self):
        r = self.desplegar()
        self.assertEqual(r.returncode, 0, r.stderr)
        self.assertFalse((self.raiz / "llamadas").exists())
        self.assertIn("Archivos a copiar: 2", r.stdout)
        self.assertNotIn(".env\n", r.stdout)

    def test_un_argumento_desconocido_no_llama_a_ssh(self):
        for argumentos in (["--aplica"], ["--aplicar", "otro"], ["", "--aplicar"]):
            self.assertEqual(self.desplegar(*argumentos).returncode, 1, argumentos)
        self.assertFalse((self.raiz / "llamadas").exists())

    def test_aplicar_respalda_y_copia_sin_borrar_ni_subir_secretos(self):
        self.destino.mkdir()
        (self.destino / "hola.txt").write_text("viejo", encoding="utf-8")
        (self.destino / ".oculto").write_text("x", encoding="utf-8")
        r = self.desplegar("--aplicar")
        self.assertEqual(r.returncode, 0, r.stderr)
        self.assertEqual((self.destino / "hola.txt").read_text(encoding="utf-8"), "nuevo")
        self.assertTrue((self.destino / ".oculto").exists())
        self.assertEqual(list(self.destino.rglob(".env*")), [])
        [respaldo] = self.respaldos()
        self.assertEqual((respaldo / "hola.txt").read_text(encoding="utf-8"), "viejo")
        self.assertTrue((respaldo / ".oculto").exists())

    def test_si_el_destino_es_un_enlace_se_respalda_su_contenido_y_no_el_enlace(self):
        real = self.raiz / "version-1"
        real.mkdir()
        (real / "hola.txt").write_text("viejo", encoding="utf-8")
        self.destino.symlink_to(real)
        self.assertEqual(self.desplegar("--aplicar").returncode, 0)
        [respaldo] = self.respaldos()
        self.assertFalse(respaldo.is_symlink())
        self.assertEqual((respaldo / "hola.txt").read_text(encoding="utf-8"), "viejo")
        self.assertEqual((real / "hola.txt").read_text(encoding="utf-8"), "nuevo")

    def test_sin_destino_no_hay_respaldo(self):
        self.assertEqual(self.desplegar("--aplicar").returncode, 0)
        self.assertEqual(self.respaldos(), [])
        self.assertTrue((self.destino / "hola.txt").exists())
