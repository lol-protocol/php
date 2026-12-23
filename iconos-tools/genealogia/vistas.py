"""view_: las formas de ver un árbol."""
import math

from kit import catalog
from lib import Block, Disc, Icon

from .nodos import arc_pts, node

ICONS, reg, _ = catalog()


def tree_icon(stem, ys, levels, radii, kinds=None, role0='self'):
    ic = Icon(stem)
    for i in range(1, len(levels)):
        for x in levels[i]:
            parent = min(levels[i - 1], key=lambda px: abs(px - x))
            ym = (ys[i - 1] + ys[i]) / 2
            ic.link([(parent, ys[i - 1]), (parent, ym), (x, ym), (x, ys[i])], w=2.2)
    for i, lvl in enumerate(levels):
        for j, x in enumerate(lvl):
            node(ic, kinds[i][j] if kinds else 'ci', x, ys[i], role0 if i == 0 else 'other', r=radii[i], d=2)
    return reg(ic)


ic = reg(Icon('view_tree'))
ic.link([(31, 12), (31, 21)])
ic.link([(17, 21), (45, 21)])
ic.link([(17, 21), (17, 30)])
ic.link([(45, 21), (45, 30)])
for cx, bx in ((17, (10, 24)), (45, (38, 52))):
    ic.link([(cx, 30), (cx, 40)])
    ic.link([(bx[0], 40), (bx[1], 40)])
    ic.link([(bx[0], 40), (bx[0], 49)])
    ic.link([(bx[1], 40), (bx[1], 49)])
node(ic, 'ci', 31, 12, 'rel', r=4.6, d=2.2)
for x in (17, 45):
    node(ic, 'ci', x, 30, 'other', r=4.2, d=2)
for x in (10, 24, 38, 52):
    node(ic, 'ci', x, 49, 'other', r=3.6, d=1.8)

tree_icon('view_descendants', (12, 30, 48), [[31], [12, 31, 50], [7, 17, 50]], [5.2, 4.6, 3.8])
tree_icon('view_ancestors', (50, 32, 14), [[31], [17, 45], [10, 24, 38, 52]], [5.2, 4.6, 3.8], kinds=[['ci'], ['di', 'di'], ['di'] * 4])

ic = reg(Icon('view_hourglass'))
for x in (19, 43):
    ic.link([(x, 12), (x, 20), (31, 20), (31, 30)], w=2.2)
    ic.link([(31, 30), (31, 40), (x, 40), (x, 48)], w=2.2)
for x in (19, 43):
    node(ic, 'di', x, 12, 'other', r=4.8, d=2)
    node(ic, 'di', x, 48, 'other', r=4.8, d=2)
node(ic, 'ci', 31, 30, 'self', r=6, d=2.6)

tree_icon('view_pedigree', (50, 32, 14), [[31], [17, 45], [10, 24, 38, 52]], [5.2, 4.6, 3.8],
          kinds=[['ci'], ['sq', 'ci'], ['sq', 'ci', 'sq', 'ci']])

ic = reg(Icon('view_fan'))
for rad in (10, 19, 28):
    ic.link(arc_pts(31, 50, rad, 200, 340), w=2.2)
ic.link([(31, 50), (31, 22)], w=2)
ic.link([(31, 50), (13, 29)], w=2)
ic.link([(31, 50), (49, 29)], w=2)
node(ic, 'ci', 31, 50, 'self', r=5.0, d=2)
for x, y in ((31, 22), (13, 29), (49, 29)):
    node(ic, 'di', x, y, 'other', r=3.8, d=1.8)
for x, y in ((21, 40), (41, 40)):
    node(ic, 'di', x, y, 'rel', r=3.4, d=1.6)

ic = reg(Icon('view_circular'))
ic.link(arc_pts(31, 30, 11, 0, 360), w=2)
ic.link(arc_pts(31, 30, 21, 0, 360), w=2)
for k in range(4):
    a = math.radians(45 + 90 * k)
    node(ic, 'ci', 31 + 11 * math.cos(a), 30 + 11 * math.sin(a), 'other', r=3.6, d=1.6)
for k in range(8):
    a = math.radians(22.5 + 45 * k)
    node(ic, 'ci', 31 + 21 * math.cos(a), 30 + 21 * math.sin(a), 'other', r=3.0, d=1.4)
node(ic, 'ci', 31, 30, 'rel', r=4.4, d=2)

ic = reg(Icon('view_generations'))
for y, xs in ((14, [31]), (31, [21, 41]), (48, [14, 31, 48])):
    ic.solid(Block(8, y - 6, 48, 12, r=6), 'mist', d=0, op=0.55)
    for x in xs:
        node(ic, 'ci', x, y, 'rel' if y == 14 else 'other', r=3.8, d=1.8)

ic = reg(Icon('view_family_group'))
ic.ring(31, 30, 21, tone='slate', ink='slate', w=2.2, dash='3.5 3.8')
for (x, y), kind in zip(((22, 22), (40, 22), (22, 38), (40, 38)), ('sq', 'ci', 'ci', 'sq')):
    node(ic, kind, x, y, 'other', r=5.2, d=2.2)
node(ic, 'di', 31, 30, 'rel', r=4.4, d=2)

ic = reg(Icon('view_list'))
for y, kind in ((14, 'sq'), (31, 'ci'), (48, 'di')):
    node(ic, kind, 14, y, 'other', r=5.2, d=2.2)
    ic.solid(Block(25, y - 3.4, 30 - 4 * (y == 31), 6.8, r=3.4), 'mist', d=2)

ic = reg(Icon('view_cards'))
ic.solid(Block(10, 12, 34, 28, r=5), 'mist', d=2.4)
ic.solid(Block(16, 18, 34, 28, r=5), 'slate', d=2.4)
ic.solid(Block(22, 24, 34, 28, r=5), 'indigo', d=2.6)
node(ic, 'ci', 39, 36, 'rel', r=5.0, d=0)
ic.line(30, 47, 48, 47, w=2.4, op=0.8)

ic = reg(Icon('view_timeline'))
ic.link([(15, 10), (15, 52)])
for y, hue, w in ((14, 'orange', 30), (32, 'mist', 20), (50, 'mist', 26)):
    ic.solid(Disc(15, y, 4.6), hue, d=2)
    ic.solid(Block(26, y - 3.3, w, 6.6, r=3.3), hue, d=2)

# dispersión: un grupo compacto y, cada vez más lejos y más pequeños, los nodos que se alejaron
ic = reg(Icon('view_dispersion'))
for kind, x, y, r in (('di', 33, 21, 4.4), ('sq', 40, 44, 4.0), ('ci', 48, 27, 3.6), ('di', 55, 49, 3.2), ('ci', 56, 13, 2.8)):
    node(ic, kind, x, y, 'other', r=r, d=1.8)
for x, y in ((9.5, 33), (18.5, 25), (18.5, 41)):
    node(ic, 'ci', x, y, 'rel', r=5.6, d=2.4)

# red de un grupo: un anillo de nodos unidos entre sí y uno central que se une a tres (no es un árbol: hay ciclos)
ic = reg(Icon('view_network'))
ring = ((12, 20, 'ci'), (34, 9, 'di'), (54, 24, 'sq'), (45, 51, 'ci'), (17, 49, 'di'))
for (x0, y0, _), (x1, y1, _) in zip(ring, ring[1:] + ring[:1]):
    ic.link([(x0, y0), (x1, y1)], w=2.2)
for x, y, _ in (ring[0], ring[2], ring[4]):
    ic.link([(31, 33), (x, y)], w=2.2)
for x, y, kind in ring:
    node(ic, kind, x, y, 'other', r=4.8, d=2)
node(ic, 'ci', 31, 33, 'rel', r=6.2, d=2.6)
