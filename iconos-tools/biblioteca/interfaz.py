"""ui_: piezas de la interfaz."""
from kit import catalog, volume
from lib import Block, Disc, RPoly

ICONS, _, new = catalog()

ic = new('ui_map')
ic.solid(Block(12, 10, 39, 39, r=9.5), 'teal', d=4)
ic.poly([(18, 40), (28, 24), (38, 36), (46, 19)], w=2.4, dash='3 3.4')
for x, y in ((18, 40), (28, 24), (38, 36), (46, 19)):
    ic.dot(x, y, 2.6)

ic = new('ui_reference')
for x, y in ((11, 11), (32, 11), (11, 32), (32, 32)):
    ic.solid(Block(x, y, 19, 19, r=4), 'brown', d=2.6)

ic = new('ui_chart')
for x, y, h in ((10, 34, 16), (25, 24, 26), (40, 12, 38)):
    ic.solid(Block(x, y, 12, h, r=3), 'blue', d=2.6)

ic = new('ui_history')
ic.arc(31, 30, 16, -60, 215, tone='ink', ink='ink', w=4.4)
ic.solid(Disc(31, 30, 5), 'ink', d=2)
ic.solid(Disc(40.5, 14.4, 3.4), 'ink', d=1.4)

ic = new('ui_notifications')
ic.solid(Disc(31, 31, 6), 'amber', d=2.4)
ic.ring(31, 31, 13, tone='amber', ink='amber', w=3, op=0.85)
ic.ring(31, 31, 20, tone='amber', ink='amber', w=3, op=0.55)
ic.ring(31, 31, 27, tone='amber', ink='amber', w=3, op=0.3)

ic = new('ui_collection')
for dx, dy, hue in ((0, 0, 'indigo'), (6, 6, 'violet'), (12, 12, 'pink')):
    ic.solid(Block(10 + dx, 9 + dy, 28, 26, r=4), hue, d=2.4)

ic = new('ui_languages')
ic.solid(Disc(21, 25, 10.5), 'teal', d=3)
ic.solid(Block(33, 15, 20, 20, r=4), 'indigo', d=3)
ic.solid(RPoly([(32, 33), (45, 54), (19, 54)], r=2.5), 'pink', d=3)

ic = new('ui_music')
ic.solid(Block(12, 10, 39, 39, r=9.5), 'violet', d=4)
ic.mark('M18 24Q24.5 16 31 24T44 24', w=2.6)
ic.mark('M18 35Q24.5 27 31 35T44 35', w=2.6, op=0.7)

ic = new('ui_magazine')
volume(ic, 'pink', 14, 8, 32, 43, d=4)
ic.line(20, 16, 40, 16, w=5)
ic.solid(Block(20, 24, 20, 14, r=2), 'mist', d=0)

ic = new('ui_newspaper')
ic.solid(Block(12, 8, 40, 45, r=3.5), 'paper', d=3.6, depth='slate')
ic.line(18, 17, 46, 17, tone='night', ink='night', w=4.6)
ic.solid(Block(18, 24, 13, 13, r=2), 'mist', d=0)
ic.bars(35, 26, [11, 11, 7], 5, tone='#94A3B8', ink='slate', w=2)
ic.bars(18, 44, [28, 20], 5, tone='#94A3B8', ink='slate', w=2)


def _shelf(ic):
    ic.solid(Block(8, 41, 48, 6, r=2), 'brown', d=2.4)
    for x, y, w, h, hue in ((12, 18, 8, 23, 'indigo'), (21, 11, 8, 30, 'pink'), (30, 20, 8, 21, 'teal'), (39, 14, 9, 27, 'amber')):
        ic.solid(Block(x, y, w, h, r=2), hue, d=2)


ic = new('ui_shelf')
_shelf(ic)

ic = new('ui_personal_library')
_shelf(ic)
ic.solid(Disc(46, 14, 8.5), 'rose', d=2)

ic = new('ui_catalog')
ic.solid(Block(12, 10, 39, 39, r=9.5), 'sky', d=4)
for y in (21, 30, 39):
    ic.dot(21, y, 1.9)
    ic.line(27, y, 42, y, w=2.4)

ic = new('ui_library_card')
ic.solid(Block(8, 16, 48, 32, r=4.5), 'sky', d=3.4)
ic.ring(21, 32, 6.5, w=2.4)
ic.bars(32, 27, [16, 12, 8], 6, w=2.4)

ic = new('ui_home')
ic.solid(Block(12, 10, 39, 39, r=9.5), 'orange', d=4)
ic.mark('M23 41V31A8.5 8.5 0 0 1 40 31V41', w=2.8)
ic.dot(31.5, 36, 2.4)
