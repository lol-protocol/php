"""El hash de la caché cubre lo que dibuja las piezas y nada más (rápido, sin Chromium)."""
import ast
import shutil
import sys

from nucleo.rutas import RAIZ  # noqa: E402, F401

from construccion import ajustes  # noqa: E402
from construccion.claves import MODULOS_DE_RENDER, archivos_de_modulo, hash_generador  # noqa: E402

GENERADOR = RAIZ / "generator"


def _importados(modulo):
    """Módulos locales (de generator/) que importa un módulo o un paquete. Los imports relativos son internos
    del paquete y no cuentan."""
    nombres = set()
    for archivo in archivos_de_modulo(modulo):
        for nodo in ast.walk(ast.parse(archivo.read_text(encoding="utf-8"))):
            if isinstance(nodo, ast.Import):
                nombres |= {a.name.split(".")[0] for a in nodo.names}
            elif isinstance(nodo, ast.ImportFrom) and nodo.module and not nodo.level:
                nombres.add(nodo.module.split(".")[0])
    return {n for n in nombres - {modulo.split("/")[-1]} if (GENERADOR / f"{n}.py").exists() or (GENERADOR / n / "__init__.py").exists()}


def test_la_lista_cubre_todo_lo_que_construir_importa():
    visto, pendientes = set(), ["bin/construir"]
    while pendientes:
        m = pendientes.pop()
        if m not in visto:
            visto.add(m)
            pendientes += sorted(_importados(m))
    assert visto == set(MODULOS_DE_RENDER), (
        f"MODULOS_DE_RENDER no coincide con lo que bin/construir.py importa: sobran {set(MODULOS_DE_RENDER) - visto}, faltan {visto - set(MODULOS_DE_RENDER)}")


def test_solo_los_modulos_de_render_cambian_el_hash(tmp_path, monkeypatch):
    shutil.copytree(GENERADOR, tmp_path / "generator", ignore=shutil.ignore_patterns("__pycache__"))
    (tmp_path / "catalog").mkdir()
    for nombre in ("animos.yaml", "motivos.yaml", "frases.yaml", "escrituras.yaml", "regiones.yaml"):
        shutil.copy(RAIZ / "catalog" / nombre, tmp_path / "catalog" / nombre)
    monkeypatch.setattr(ajustes, "RAIZ", tmp_path)
    monkeypatch.setattr(ajustes, "CATALOGO", tmp_path / "catalog")
    base = hash_generador()
    for ajeno in ("editor/__init__", "modelo/__init__", "bin/marca", "bin/gutenberg_manual", "bin/revision_web", "bin/verificar_gutenberg"):
        with open(tmp_path / "generator" / f"{ajeno}.py", "a", encoding="utf-8") as f:
            f.write("\n# cambio sin efecto en las piezas\n")
    assert hash_generador() == base
    for propio in MODULOS_DE_RENDER:
        for ruta in archivos_de_modulo(propio):  # cada archivo de un paquete cuenta
            antes = ruta.read_text(encoding="utf-8")
            ruta.write_text(antes + "\n# cambio\n", encoding="utf-8")
            assert hash_generador() != base, ruta.relative_to(tmp_path)
            ruta.write_text(antes, encoding="utf-8")


def test_la_clave_de_cache_del_workflow_cubre_lo_que_dibuja_las_piezas():
    """La clave exacta de la caché de la CI usa un hashFiles con una lista a mano. Si falta un módulo de render (o un
    tipo de fuente), cambiarlo no cambia la clave: actions/cache no guarda otra y cada ejecución restaura la vieja y
    rehace esas piezas de nuevo."""
    import re
    flujo = (RAIZ.parent / ".github" / "workflows" / "marcalibros-b.yml").read_text(encoding="utf-8")
    clave = re.search(r"hashFiles\((.*?)\) \}\}", flujo).group(1)
    faltan = [m for m in MODULOS_DE_RENDER
              if f"marcalibros_b/generator/{m}.py" not in clave and f"marcalibros_b/generator/{m}/**/*.py" not in clave]
    assert not faltan, f"faltan en la clave de caché de marcalibros-b.yml: {faltan}"
    for extension in sorted({f.suffix for f in (GENERADOR / "fuentes").glob("*") if f.suffix in (".ttf", ".otf")}):
        assert f"fuentes/*{extension}" in clave, f"la clave no cubre las fuentes {extension}"
    assert "marcalibros_b/catalog/*.yaml" in clave
