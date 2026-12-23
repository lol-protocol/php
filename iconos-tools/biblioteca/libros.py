"""book_: volúmenes neutros."""
from kit import catalog, volume
from lib import Block, Disc, RPoly

ICONS, _, new = catalog()

ic = new('book_standard')
volume(ic, 'brown')
ic.line(21.5, 16, 21.5, 42, w=2.4, op=0.4)

ic = new('book_open')
volume(ic, 'brown', 8, 16, 24, 30, d=3, rot=-9)
volume(ic, 'brown', 31, 16, 24, 30, d=3, rot=9)

ic = new('book_collection')
for x, y, hue in ((10, 35, 'brown'), (14, 24, 'indigo'), (18, 13, 'amber')):
    volume(ic, hue, x, y, 34, 12, d=3, r=5)

ic = new('book_ebook')
volume(ic, 'night', 19, 8, 26, 46, d=3.6, r=5)
ic.solid(Block(23, 13, 18, 32, r=2.5), 'sky', d=0)

ic = new('book_audiobook')
volume(ic, 'brown', 10, 14, 28, 34, d=5)
ic.arc(38, 31, 9, -55, 55, tone='indigo', ink='indigo', w=3.2)
ic.arc(38, 31, 16, -55, 55, tone='indigo', ink='indigo', w=3.2)

ic = new('book_hardcover')
volume(ic, 'brown', d=10)
ic.poly([(21, 16), (41, 16), (41, 42), (21, 42)], True, w=2, op=0.55)

ic = new('book_paperback')
volume(ic, 'teal', 17, 10, 28, 38, d=2)
ic.mark('M22 14Q26 29 22 44', w=2, op=0.55)

ic = new('book_pocket')
ic.poly([(10, 6), (40, 6), (40, 50), (10, 50)], True, tone='slate', ink='slate', w=2, dash='3 3.5', behind=True)
volume(ic, 'orange', 26, 25, 20, 26, d=3.2, r=4)

ic = new('book_boxset')
for x, hue in ((12, 'indigo'), (26, 'pink'), (40, 'amber')):
    ic.solid(Block(x, 8, 11, 38, r=2.5), hue, d=2)
volume(ic, 'brown', 8, 28, 48, 24, d=3.5, r=4)

ic = new('book_manuscript')
ic.solid(Block(15, 10, 32, 38, r=4), 'paper', d=3.2)
ic.solid(Disc(39, 41, 6), 'red', d=1.8)

ic = new('book_ancient_tome')
volume(ic, 'brown', d=10)
ic.line(15, 29, 47, 29, w=5, op=0.5)
ic.ring(31, 29, 3.6, w=2.4)

ic = new('book_rare')
volume(ic, 'violet')
ic.poly([(31, 19), (40, 28), (31, 40), (22, 28)], True, filled=True)

ic = new('book_notebook')
volume(ic, 'green')
for y in (15, 23, 31, 39):
    ic.ring(17, y, 2.3, w=2)

ic = new('book_bibliography')
volume(ic, 'indigo')
ic.ring(27, 29, 6.5, w=2.4)
ic.ring(35, 29, 6.5, w=2.4)

ic = new('book_index')
volume(ic, 'brown', 15, 10, 28, 38)
for y, hue in ((14, 'amber'), (25, 'pink'), (36, 'teal')):
    ic.solid(Block(41, y, 9, 8, r=2), hue, d=1.2)

ic = new('book_binding')
volume(ic, 'amber')
ic.line(22, 14, 22, 44, w=2.4, dash='3 3.5')
ic.line(15, 18, 47, 18, w=2, op=0.5)
ic.line(15, 40, 47, 40, w=2, op=0.5)

ic = new('book_folded_page')
ic.solid(RPoly([(16, 8), (34, 8), (46, 20), (46, 51), (16, 51)], r=3), 'paper', d=3.2)
ic.solid(RPoly([(34, 8), (46, 20), (34, 20)], r=1.5), 'amber', d=0)

ic = new('book_digital')
volume(ic, 'sky')
for dx in (-7, 0, 7):
    for dy in (-7, 0, 7):
        ic.dot(31 + dx, 29 + dy, 1.9)

ic = new('book_cover')
ic.solid(Block(14, 9, 32, 42, r=3.5), 'brown', d=2.2)
ic.poly([(22, 17), (38, 17), (38, 32), (22, 32)], True, w=2.4)

ic = new('book_spine')
volume(ic, 'brown', 22, 8, 18, 43, d=5, r=3)
ic.line(22.5, 15, 39.5, 15, w=2.2)
ic.line(22.5, 20, 39.5, 20, w=2.2)

ic = new('book_page')
ic.solid(Block(14, 14, 28, 38, r=2.5), 'paper', d=2.4)
ic.solid(Block(21, 8, 28, 38, r=2.5), 'paper', d=2.4)

ic = new('book_bookmark')
volume(ic, 'brown')
ic.solid(RPoly([(34, 5), (42, 5), (42, 33), (38, 28), (34, 33)], r=1.2), 'red', d=1.6)

ic = new('book_chapter')
volume(ic, 'teal')
ic.poly([(22, 22), (30, 22), (30, 29), (40, 29), (40, 36), (32, 36)], w=2.6)
