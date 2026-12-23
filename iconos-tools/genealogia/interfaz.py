"""ui_: piezas de la interfaz."""
import math

from kit import badge, catalog, tile
from lib import Block, Disc, fmt, Icon

from .nodos import node

ICONS, reg, new = catalog()

reg(badge('ui_verified', 'green', lambda ic: ic.check(31, 30, 8, w=3.6)))  # con la marca: el disco lleno ya es status_available en biblioteca
reg(badge('ui_unverified', 'slate', lambda ic: ic.ring(31, 30, 11, w=2.6, dash='3 3.5')))

reg(tile('ui_notes', 'amber', lambda ic, x, y: ic.bars(x - 11, y - 9.5, [22, 15, 19], 9.5, w=3.2)))


def _privacy(ic, x, y):
    ic.poly([(x - 12, y - 12), (x + 12, y - 12), (x + 12, y + 12), (x - 12, y + 12)], True, w=3)
    ic.dot(x, y, 4.6)


reg(tile('ui_privacy', 'ink', _privacy))


def _photo(ic, x, y):
    ic.poly([(x - 11, y - 10), (x + 11, y - 10), (x + 11, y + 10), (x - 11, y + 10)], True, w=2.2)
    ic.poly([(x - 8, y + 7), (x - 3, y), (x + 2, y + 7)], True, filled=True)
    ic.dot(x + 5.5, y - 4.5, 2.4)


reg(tile('ui_photo', 'sky', _photo))

ic = new('ui_place')
ic.ring(31, 40, 14, tone='green', ink='green', w=3.4)
ic.solid(Disc(31, 24, 9.5), 'green', d=3)


def _helix(ic, x, y):
    for ph in (0, math.pi):
        pts = [(x + 8 * math.sin(2 * math.pi * t / 24 + ph), y - 14 + 28 * t / 24) for t in range(25)]
        ic.poly(pts, w=2.6)
    ic.mark(f'M{fmt(x - 8)} {fmt(y - 7)}h16M{fmt(x - 8)} {fmt(y + 7)}h16', w=2)


reg(tile('ui_dna', 'violet', _helix))

ic = new('ui_source')
for x, y in ((9, 38), (16, 26), (23, 14)):
    ic.solid(Block(x, y, 30, 10, r=5), 'brown', d=2.4)

# un suceso: un punto destacado entre otros sobre una línea de tiempo
ic = new('ui_event')
ic.link([(6, 46), (56, 46)])
ic.link([(31, 30), (31, 46)], w=2.4)
for x in (13, 49):
    ic.solid(Disc(x, 46, 3.6), 'mist', d=1.6)
ic.solid(Disc(31, 46, 4.4), 'orange', d=1.8)
ic.solid(Disc(31, 20, 11), 'orange', d=3.2)

# organización: bloques en jerarquía (los nodos son personas; los bloques, entidades)
ic = new('ui_organization')
ic.link([(32, 19), (32, 29), (17, 29), (17, 38)], w=2.2)
ic.link([(32, 29), (47, 29), (47, 38)], w=2.2)
ic.solid(Block(19.5, 8, 25, 11, r=5.5), 'indigo', d=3)
for x in (7, 37):
    ic.solid(Block(x, 38, 20, 11, r=5.5), 'slate', d=2.6)

# miembros: personas dentro de una organización
ic = new('ui_members')
ic.solid(Block(6, 17, 52, 28, r=14), 'teal', d=3.4)
for x, role in ((19, 'other'), (32, 'rel'), (45, 'other')):
    node(ic, 'ci', x, 31, role, r=5.6, d=2)


def _records(ic, x, y):
    for dy in (-9, 0, 9):
        ic.dot(x - 10, y + dy, 2.4)
        ic.line(x - 3.5, y + dy, x + 12, y + dy, w=3.2)


reg(tile('ui_records', 'blue', _records))

# vínculos de una persona: ella y dos parientes, unidos por tres tipos de enlace distintos
ic = new('ui_links')
ic.link([(31, 15), (13, 46)], 'double')
ic.link([(31, 15), (49, 46)], w=2.4)
ic.link([(13, 46), (49, 46)], 'tie', w=2.4)
node(ic, 'ci', 31, 15, 'self', r=6.6, d=2.6)
node(ic, 'di', 13, 46, 'rel', r=6.2, d=2.6)
node(ic, 'sq', 49, 46, 'other', r=5.6, d=2.4)

# colecciones de la cuenta: varios árboles, cada uno con su nodo, dentro de un marco discontinuo
ic = new('ui_collections')
ic.poly([(6, 8), (58, 8), (58, 56), (6, 56)], True, tone='slate', ink='slate', w=2.2, dash='3.5 3.8', behind=True)
for x, y, kind in ((12, 14, 'ci'), (34, 14, 'di'), (12, 35, 'sq'), (34, 35, 'ci')):
    ic.solid(Block(x, y, 18, 17, r=4.5), 'mist', d=2.4)
    node(ic, kind, x + 9, y + 8.5, 'self' if kind == 'ci' else 'rel', r=4.6, d=1.4)

# aportes: quien aporta (el nodo propio) y lo que aportó
ic = new('ui_contribution')
ic.link([(14, 31), (27, 31), (27, 17), (33, 17)], w=2.2)
ic.link([(27, 31), (33, 31)], w=2.2)
ic.link([(27, 31), (27, 45), (33, 45)], w=2.2)
for y in (12, 26, 40):
    ic.solid(Block(33, y, 22, 10, r=5), 'green', d=2.4)
node(ic, 'ci', 14, 31, 'self', r=8, d=3)


def _doc(stem, hue, mark):
    ic = Icon(stem)
    ic.solid(Block(10, 8, 40, 42, r=8), hue, d=4)
    mark(ic)
    ic.solid(Disc(48, 47, 8.5), 'indigo', d=2.4)
    ic.dot(48, 47, 2.8)
    return reg(ic)


_doc('ui_export_pdf', 'red', lambda ic: ic.bars(19, 20, [22, 22, 12], 9.5, w=3.2))
_doc('ui_export_csv', 'green', lambda ic: ic.mark('M19 22H41M19 31H41M19 40H41M24.5 17V44M35.5 17V44', w=2))
_doc('ui_export_gedcom', 'violet', lambda ic: (ic.mark('M28 21V27M18 27H38M18 27V32M38 27V32', w=2),
                                                ic.dot(28, 18, 3.4), ic.dot(18, 35, 3.4), ic.dot(38, 35, 3.4)))
