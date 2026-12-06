"""Si el archivo se lee sin error de sintaxis, con la herramienta de su lenguaje (la que haya instalada)."""
import os
import shutil
import subprocess
import tempfile

COMANDOS = {
    'PHP': ['php', '-l'], 'JavaScript': ['node', '--check'], 'Shell': ['bash', '-n'],
}


def sintaxis(ruta_real, lenguaje):
    """'ok', 'error' o '' (no se comprobó: otro lenguaje o la herramienta no está)."""
    if lenguaje == 'Python':
        import ast
        try:
            with open(ruta_real, encoding='utf-8') as f:
                ast.parse(f.read())
            return 'ok'
        except (SyntaxError, ValueError, OSError):
            return 'error'
    comando = COMANDOS.get(lenguaje)
    if comando is None or shutil.which(comando[0]) is None:
        return ''
    ruta = ruta_real
    if lenguaje == 'JavaScript' and ruta_real.endswith('.js'):
        # Un .js puede ser un módulo ES o un script: se prueba como lo cargaría el proyecto, copiado a .mjs.
        copia = tempfile.NamedTemporaryFile(suffix='.mjs', delete=False)
        copia.close()
        shutil.copyfile(ruta_real, copia.name)
        ruta = copia.name
    try:
        resultado = subprocess.run(comando + [ruta], capture_output=True, timeout=30)
        return 'ok' if resultado.returncode == 0 else 'error'
    except (subprocess.TimeoutExpired, OSError):
        return ''
    finally:
        if ruta != ruta_real:
            os.unlink(ruta)
