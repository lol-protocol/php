"""action_: lo que se hace con un árbol."""
import math

from kit import badge, catalog
from lib import Block, Disc, fmt, Icon

from .nodos import node

ICONS, reg, new = catalog()


# Las acciones son piezas sueltas con movimiento: lo que se ve es de dónde viene y a dónde va, nunca un objeto.
def pt_on(cx, cy, r, a):
    return cx + r * math.cos(math.radians(a)), cy + r * math.sin(math.radians(a))


reg(badge('action_add', 'green', lambda ic: ic.plus(31, 30, 10, w=4)))
reg(badge('action_delete', 'red', lambda ic: ic.cross(31, 30, 8.5, w=4)))

ic = new('action_edit')
ic.solid(Block(13, 26, 38, 10, r=5, rot=-45), 'teal', d=3)
ic.solid(Disc(15.5, 46, 3.6), 'ink', d=1.6)


def _lens(stem, r, sign):
    """Anillo con un punto en diagonal; el tamaño del anillo dice si acerca o aleja."""
    k = 0.707 * (r + 4.5)
    cx = 31 - (k + 5.5 - r - 2.3) / 2
    cy = 30 - (k + 5.5 - r - 2.3) / 2
    ic = new(stem)
    ic.solid(Disc(cx + k, cy + k, 5.5), 'sky', d=2.4)
    ic.ring(cx, cy, r, tone='sky', ink='sky', w=4.6)
    ic.mark(f'M{fmt(cx - 0.5 * r)} {fmt(cy)}h{fmt(r)}' + (f'M{fmt(cx)} {fmt(cy - 0.5 * r)}v{fmt(r)}' if sign else ''), tone='sky', ink='sky', w=3)


_lens('action_zoom_in', 14, True)
_lens('action_zoom_out', 9.5, False)


def _spread(stem, far):
    ic = new(stem)
    k = 19 if far else 11.5
    for dx, dy in ((-1, -1), (1, -1), (-1, 1), (1, 1)):
        ic.solid(Disc(31 + dx * k, 30 + dy * k, 3.8), 'orange', d=1.8)
    ic.solid(Disc(31, 30, 7.5), 'orange', d=2.8)


_spread('action_expand', True)
_spread('action_collapse', False)

ic = new('action_download')
ic.mark('M23.5 7v4M31 5v4M38.5 7v4', tone='blue', ink='blue', w=2.8)
ic.solid(Disc(31, 24, 7), 'blue', d=2.6)
ic.solid(Block(11, 42, 42, 8, r=4), 'ink', d=3)

ic = new('action_upload')
ic.solid(Disc(31, 14, 7), 'blue', d=2.6)
ic.mark('M23.5 27v5M31 27v7M38.5 27v5', tone='blue', ink='blue', w=2.8)
ic.solid(Block(11, 42, 42, 8, r=4), 'ink', d=3)

ic = new('action_sync')
for a0, a1 in ((-170, -20), (10, 160)):
    ic.arc(31, 30, 14, a0, a1, tone='green', ink='green', w=4.4)
    x, y = pt_on(31, 30, 14, a1)
    ic.solid(Disc(x, y, 3.6), 'green', d=1.4)

ic = new('action_import')
ic.mark('M7 30h3M12.5 30h3', tone='violet', ink='violet', w=2.8)
ic.solid(Disc(24, 30, 6), 'violet', d=2.4)
ic.solid(Block(37, 12, 19, 36, r=6), 'ink', d=3)

ic = new('action_export')
ic.solid(Block(8, 12, 18, 36, r=6), 'ink', d=3)
ic.mark('M30 30h4', tone='violet', ink='violet', w=2.8)
ic.solid(Disc(43, 30, 6), 'violet', d=2.4)


def _turn(stem, back):
    ic = new(stem)
    ic.arc(31, 36, 17, 190, 350, tone='amber', ink='amber', w=4.4)
    x, y = pt_on(31, 36, 17, 190 if back else 350)
    ic.solid(Disc(x, y, 4.6), 'amber', d=1.8)


_turn('action_undo', True)
_turn('action_redo', False)

ic = new('action_save')
ic.solid(Block(11, 11, 42, 42, r=9), 'indigo', d=4)
ic.dot(31.5, 28, 6.5)
ic.line(23, 42, 40, 42, w=3.4)

ic = new('action_link')
ic.solid(Disc(23, 30, 12), 'teal', d=3)
ic.solid(Disc(39, 30, 12), 'teal', d=3)

ic = new('action_unlink')
ic.solid(Disc(16, 30, 10.5), 'red', d=3)
ic.solid(Disc(46, 30, 10.5), 'red', d=3)
ic.mark('M28.5 30h2M33.5 30h2', tone='red', ink='red', w=2.6)

ic = new('action_merge')
ic.link([(14, 19), (44, 30)], w=2.6)
ic.link([(14, 41), (44, 30)], w=2.6)
ic.solid(Disc(14, 19, 5.2), 'pink', d=2)
ic.solid(Disc(14, 41, 5.2), 'pink', d=2)
ic.solid(Disc(44, 30, 10), 'pink', d=3)

ic = new('action_split')
ic.link([(20, 30), (50, 19)], w=2.6)
ic.link([(20, 30), (50, 41)], w=2.6)
ic.solid(Disc(20, 30, 10), 'pink', d=3)
ic.solid(Disc(50, 19, 5.2), 'pink', d=2)
ic.solid(Disc(50, 41, 5.2), 'pink', d=2)

ic = new('action_copy')
ic.solid(Block(8, 17, 28, 30, r=6), 'ink', d=0, op=0.45)
ic.solid(Block(24, 17, 28, 30, r=6), 'ink', d=3.5)

ic = new('action_duplicate')
node(ic, 'ci', 24, 24, 'other', r=8, d=2.4)
node(ic, 'ci', 38, 37, 'rel', r=8, d=2.6)

# los dos nodos van separados y la insignia es pequeña: así el enlace se ve a cada lado (antes lo tapaban los tres discos)
ic = new('action_connect')
ic.link([(10, 31), (52, 31)], w=3)
node(ic, 'ci', 10, 31, 'other', r=6.5, d=3)
node(ic, 'ci', 52, 31, 'other', r=6.5, d=3)
ic.solid(Disc(31, 31, 5), 'green', d=2)
ic.plus(31, 31, 2.6, w=2.2)

ic = new('action_disconnect')
ic.link([(10, 31), (24, 31)], w=3)
ic.link([(38, 31), (52, 31)], w=3)
node(ic, 'ci', 10, 31, 'other', r=6.5, d=3)
node(ic, 'ci', 52, 31, 'other', r=6.5, d=3)
ic.cross(31, 31, 3.4, w=2.4, tone='red', ink='red')

ic = new('action_share_tree')
ic.link([(22, 14), (22, 24), (12, 24), (12, 33)], w=2.2)
ic.link([(22, 24), (32, 24), (32, 33)], w=2.2)
node(ic, 'ci', 22, 14, 'rel', r=4.8, d=2)
node(ic, 'ci', 12, 36, 'other', r=4.4, d=2)
node(ic, 'ci', 32, 36, 'other', r=4.4, d=2)
ic.solid(Disc(46, 44, 10), 'green', d=2.6)
ic.line(42, 44, 50, 39.5, w=1.8)
ic.line(42, 44, 50, 48.5, w=1.8)
for px, py in ((42, 44), (50, 39.5), (50, 48.5)):
    ic.dot(px, py, 2.4)


def _add_rel(stem, parts, badge_at=(47, 46)):
    ic = Icon(stem)
    for p in parts:
        p(ic)
    ic.solid(Disc(*badge_at, 8.6), 'green', d=2.4)
    ic.plus(*badge_at, 4.2, w=2.8)
    return reg(ic)


_add_rel('action_add_parent', [lambda ic: ic.link([(22, 14), (22, 40)], w=2.4),
                               lambda ic: node(ic, 'di', 22, 14, 'rel', r=6.4, d=2.6),
                               lambda ic: node(ic, 'ci', 22, 40, 'self', r=6.4, d=2.6)])
_add_rel('action_add_child', [lambda ic: ic.link([(22, 14), (22, 40)], w=2.4),
                              lambda ic: node(ic, 'ci', 22, 14, 'self', r=6.4, d=2.6),
                              lambda ic: node(ic, 'di', 22, 40, 'rel', r=6.4, d=2.6)])
_add_rel('action_add_sibling', [lambda ic: ic.link([(22, 13), (22, 21), (10, 21), (10, 34)], w=2.4),
                                lambda ic: ic.link([(22, 21), (34, 21), (34, 34)], w=2.4),
                                lambda ic: node(ic, 'di', 22, 13, 'other', r=5.4, d=2.4),
                                lambda ic: node(ic, 'ci', 10, 38, 'self', r=5.4, d=2.4),
                                lambda ic: node(ic, 'di', 34, 38, 'rel', r=5.4, d=2.4)])
# la pareja ocupa una sola fila: se sube con su insignia para que el dibujo quede centrado como los otros add_
_add_rel('action_add_spouse', [lambda ic: ic.link([(14, 21), (36, 21)], 'double'),
                               lambda ic: node(ic, 'ci', 14, 21, 'self', r=6.4, d=2.6),
                               lambda ic: node(ic, 'di', 36, 21, 'rel', r=6.4, d=2.6)], badge_at=(47, 41))

# retirar una página: el nodo y una insignia roja con una raya
ic = new('action_withdraw')
node(ic, 'ci', 25, 26, 'rel', r=11, d=3)
ic.solid(Disc(46, 44, 9), 'red', d=2.4)
ic.line(41, 44, 51, 44, w=3)
