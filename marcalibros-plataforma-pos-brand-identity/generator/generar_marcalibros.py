#!/usr/bin/env python3
"""Genera el catálogo de marcalibros y los paisajes JPG de la marca.

Cada marcalibro se define como una lista de figuras (ver `motivos/`). Esa
misma lista se escribe como SVG y se rasteriza como vista previa JPG, así
ambas versiones siempre coinciden.

Hay 27 categorías: 11 movimientos literarios y 16 tipos de texto. Cada una tiene
4 motivos visuales y se reparte en variantes (50 por categoría dan 1350
marcalibros). Cada variante depende solo de su categoría y su número, así que
agregar categorías no cambia las que ya existen.

Uso:
    python3 generator/generar_marcalibros.py                      # 1350 marcalibros
    python3 generator/generar_marcalibros.py --por-categoria 10   # 270 marcalibros

Las versiones PNG no se guardan en el repositorio: se generan con
`generator/exportar_png.py`.

El script termina con error si algún SVG pesa más de 10 KB o si dos marcalibros
salen idénticos.
"""
import argparse
import hashlib
import json
import sys
from pathlib import Path

from azar import rng
from catalogo import CATEGORIAS, PALETA, SIN_ESPEJO
from dibujo import CALIDAD_JPG, compactar, rasterizar, svg_marcalibro
from motivos import MOTIVOS, NOMBRES_MOTIVO
from motivos.trazos import H, W, espejar
from paisajes import generar_paisajes

VISTA_PREVIA = (700, 100)  # la mitad del lienzo: basta para galerías y pesa unos 11 KB
LIMITE_SVG = 10 * 1024    # bytes


def jpg_marcalibro(grupos, ruta):
    rasterizar(grupos, VISTA_PREVIA[0]).save(ruta, "JPEG", quality=CALIDAD_JPG, optimize=True)


def figuras_variante(cat, i):
    """Devuelve las figuras agrupadas y los datos de la variante i de una categoría."""
    r = rng(cat["slug"], i)
    motivo = cat["motivos"][(i - 1) % len(cat["motivos"])]
    fondo = r.choice(["papel", "papel", "papel", "tinta", "tinta"])
    # El color principal siempre contrasta bien con el fondo (razón mayor a 5:1).
    if fondo == "papel":
        c1 = r.choice(["tinta", "verde"])
        c2 = r.choice([c for c in ("ocre", "niebla", "verde", "tinta") if c != c1])
    else:
        c1 = r.choice(["papel", "ocre"])
        c2 = r.choice([c for c in ("niebla", "ocre", "papel") if c != c1])
    figuras = MOTIVOS[motivo](r, c1, c2, fondo)
    espejado = motivo not in SIN_ESPEJO and rng(cat["slug"], i, "espejo").random() < 0.5
    if espejado:
        figuras = espejar(figuras)
    figuras = [("rect", 0, 0, W, H, fondo)] + figuras
    return compactar(figuras), {"fondo": fondo, "acentos": [c1, c2], "motivo": motivo}


def generar_marcalibros(raiz, por_categoria):
    """Escribe SVG, vista previa y manifiesto. Devuelve (total, pesos, excedidos, repetidos)."""
    carpeta_svg = raiz / "catalog" / "svg"
    carpeta_prev = raiz / "catalog" / "preview"
    carpeta_svg.mkdir(parents=True, exist_ok=True)
    carpeta_prev.mkdir(parents=True, exist_ok=True)
    for carpeta, ext in ((carpeta_svg, "*.svg"), (carpeta_prev, "*.jpg")):   # sin restos de ejecuciones anteriores
        for viejo in carpeta.glob(ext):
            viejo.unlink()

    digitos = max(2, len(str(por_categoria)))
    entradas, pesos, excedidos, vistos, repetidos = [], [], [], {}, []
    for cat in CATEGORIAS:
        for i in range(1, por_categoria + 1):
            id_ = f"mb-{cat['slug']}-{i:0{digitos}d}"
            grupos, datos = figuras_variante(cat, i)
            svg = svg_marcalibro(grupos, f"Marcalibro {cat['nombre']} {i:0{digitos}d}")
            huella = hashlib.sha256(svg.split("</title>", 1)[1].encode("utf-8")).hexdigest()
            if huella in vistos:
                repetidos.append((id_, vistos[huella]))
            vistos[huella] = id_
            (carpeta_svg / f"{id_}.svg").write_text(svg, encoding="utf-8")
            jpg_marcalibro(grupos, carpeta_prev / f"{id_}.jpg")
            peso = len(svg.encode("utf-8"))
            pesos.append(peso)
            if peso > LIMITE_SVG:
                excedidos.append((id_, peso))
            entrada = {
                "id": id_,
                "categoria": cat["nombre"],
                "categoria_slug": cat["slug"],
                "familia": cat["familia"],
                "motivo": datos["motivo"],
                "fondo": PALETA[datos["fondo"]],
                "colores": [PALETA[c] for c in datos["acentos"]],
            }
            if "autores" in cat:
                entrada["autores_inspiracion"] = cat["autores"]
            entrada["svg"] = f"catalog/svg/{id_}.svg"
            entrada["vista_previa"] = f"catalog/preview/{id_}.jpg"
            entradas.append(entrada)

    manifest = {
        "total": len(entradas),
        "tamano": {"ancho": W, "alto": H},
        "vista_previa": {"ancho": VISTA_PREVIA[0], "alto": VISTA_PREVIA[1]},
        "motivos": NOMBRES_MOTIVO,
        "categorias": [{"slug": c["slug"], "nombre": c["nombre"], "familia": c["familia"],
                        "motivos": c["motivos"], "total": por_categoria} for c in CATEGORIAS],
        "marcalibros": entradas,
    }
    (raiz / "catalog" / "manifest.json").write_text(
        json.dumps(manifest, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    return len(entradas), pesos, excedidos, repetidos


def main():
    ap = argparse.ArgumentParser(description="Genera marcalibros y paisajes de la marca.")
    ap.add_argument("--por-categoria", type=int, default=50,
                    help=f"variantes por categoría (hay {len(CATEGORIAS)}: 50 da {50 * len(CATEGORIAS)} marcalibros)")
    ap.add_argument("--salida", type=Path,
                    help="carpeta donde escribir catalog/ e images/ (por defecto, la del proyecto: reescribe lo versionado)")
    args = ap.parse_args()
    if args.por_categoria < 1:
        ap.error("--por-categoria debe ser 1 o más")

    raiz = args.salida or Path(__file__).resolve().parent.parent
    total, pesos, excedidos, repetidos = generar_marcalibros(raiz, args.por_categoria)
    paisajes = generar_paisajes(raiz)
    print(f"Marcalibros generados: {total} ({len(CATEGORIAS)} categorías x {args.por_categoria})")
    print(f"Paisajes generados: {len(paisajes)}")
    print(f"Peso de los SVG: máximo {max(pesos) / 1024:.1f} KB, mediana {sorted(pesos)[len(pesos) // 2] / 1024:.1f} KB "
          f"(límite {LIMITE_SVG // 1024} KB)")
    error = False
    if excedidos:
        error = True
        print(f"ERROR: {len(excedidos)} SVG superan el límite:", file=sys.stderr)
        for id_, peso in excedidos[:15]:
            print(f"  {id_}: {peso / 1024:.1f} KB", file=sys.stderr)
    if repetidos:
        error = True
        print(f"ERROR: {len(repetidos)} marcalibros son idénticos a otro:", file=sys.stderr)
        for id_, otro in repetidos[:15]:
            print(f"  {id_} = {otro}", file=sys.stderr)
    if error:
        sys.exit(1)


if __name__ == "__main__":
    main()
