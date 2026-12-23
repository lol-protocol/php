"""action_: formas en movimiento."""
from kit import catalog, volume
from lib import Block, Disc, RPoly

ICONS, _, new = catalog()

ic = new('action_rate')
for x in (14, 31):
    ic.solid(Disc(x, 30, 8), 'amber', d=3)
ic.ring(48, 30, 7.5, tone='amber', ink='amber', w=3.4)

ic = new('action_review')
ic.solid(Disc(24, 26, 14), 'teal', d=3.5)
ic.solid(Disc(45, 42, 8), 'sky', d=2.6)

ic = new('action_download_book')
ic.solid(Block(23, 6, 18, 22, r=4), 'brown', d=3)
ic.mark('M31 33v4M24 35v3M38 35v3', tone='brown', ink='brown', w=2.8)
ic.solid(Block(11, 44, 42, 8, r=4), 'ink', d=3)

ic = new('action_favorite')
ic.ring(31, 30, 15, tone='rose', ink='rose', w=4)
ic.solid(Disc(31, 22, 5), 'rose', d=2.2)

ic = new('action_all_connections')
sats = ((12, 12), (50, 12), (12, 48), (50, 48))
for x, y in sats:
    ic.link([(31, 30), (x, y)], w=2.2)
ic.solid(Disc(31, 30, 7), 'indigo', d=3)
for x, y in sats:
    ic.solid(Disc(x, y, 4), 'indigo', d=2)

# la lupa sobre un volumen: sin él sería el action_search de genealogía, dibujo por dibujo
ic = new('action_search_book')
volume(ic, 'brown', 8, 10, 30, 38, d=4)
ic.solid(Disc(47, 45, 5), 'indigo', d=2.2)
ic.ring(34, 28, 11, tone='indigo', ink='indigo', w=4.2)

ic = new('action_sort')
ic.solid(Disc(17, 30, 12), 'indigo', d=3.2)
ic.solid(Disc(40, 30, 7.5), 'indigo', d=2.6)
ic.solid(Disc(54, 30, 4), 'indigo', d=2)

ic = new('action_borrow')
ic.poly([(20, 14), (10, 14), (10, 46), (20, 46)], w=4, tone='sky', ink='sky')
ic.line(24, 30, 32, 30, w=2.6, tone='sky', ink='sky', dash='2.5 3')
ic.solid(Disc(44, 30, 9), 'sky', d=3)

ic = new('action_return')
ic.poly([(44, 14), (54, 14), (54, 46), (44, 46)], w=4, tone='blue', ink='blue')
ic.line(32, 30, 40, 30, w=2.6, tone='blue', ink='blue', dash='2.5 3')
ic.solid(Disc(20, 30, 9), 'blue', d=3)

ic = new('action_renew')
ic.arc(31, 30, 14, 200, 340, tone='green', ink='green', w=5.4)
ic.arc(31, 30, 14, 20, 160, tone='green', ink='green', w=5.4)

ic = new('action_reserve')
ic.solid(Disc(31, 30, 10), 'violet', d=3)
ic.ring(31, 30, 19, tone='violet', ink='violet', w=3, dash='4 4')

ic = new('action_bookmark')
ic.solid(Block(23, 8, 18, 44, r=5), 'orange', d=4)
ic.dot(32, 18, 3.2)

ic = new('action_annotate')
ic.link([(48, 14), (36, 28)], w=2.2)
ic.solid(Block(8, 22, 36, 28, r=6), 'teal', d=3)
ic.solid(Disc(48, 14, 6), 'teal', d=2)

ic = new('action_scan')
ic.solid(Block(14, 12, 36, 38, r=6), 'ink', d=4)
ic.line(6, 31, 58, 31, w=4, tone='amber', ink='amber')

ic = new('action_recommend')
ic.solid(RPoly([(31, 6), (41, 21), (21, 21)], r=2), 'amber', d=2.2)
ic.solid(Disc(31, 39, 11), 'amber', d=3)

ic = new('action_subscribe')
ic.solid(Disc(31, 31, 8), 'orange', d=3)
ic.ring(31, 31, 16, tone='orange', ink='orange', w=3.4, op=0.8)

ic = new('action_preview')
ic.solid(Disc(40, 26, 14), 'indigo', d=3)
ic.solid(Block(8, 28, 32, 26, r=6), 'mist', d=3, op=0.85)

ic = new('action_add_to_shelf')
ic.solid(Block(8, 44, 48, 5, r=2.5), 'brown', d=2)
for x, y, h, hue in ((12, 22, 22, 'indigo'), (22, 17, 27, 'pink'), (32, 24, 20, 'teal')):
    ic.solid(Block(x, y, 8, h, r=2), hue, d=2)
ic.mark('M48 22v4', tone='green', ink='green', w=2.6)
ic.solid(Disc(48, 14, 6), 'green', d=2)

ic = new('action_remove_from_shelf')
ic.solid(Block(8, 44, 48, 5, r=2.5), 'brown', d=2)
for x, y, h, hue in ((12, 22, 22, 'indigo'), (22, 17, 27, 'pink'), (32, 24, 20, 'teal')):
    ic.solid(Block(x, y, 8, h, r=2), hue, d=2)
ic.mark('M48 30v-5', tone='red', ink='red', w=2.6, dash='2 3')
ic.solid(Disc(48, 16, 6), 'red', d=2)

ic = new('action_highlight')
ic.solid(Block(8, 12, 34, 5, r=2.5), 'ink', d=1.6)
ic.solid(Block(8, 24, 48, 12, r=6), 'amber', d=0, op=0.9)
ic.solid(Block(8, 43, 48, 5, r=2.5), 'ink', d=1.6)

ic = new('action_follow')
ic.ring(26, 32, 19, tone='blue', ink='blue', w=2.4, dash='3 4')
ic.solid(Disc(26, 32, 11), 'blue', d=3.2)
ic.solid(Disc(44, 20, 5), 'blue', d=2)
