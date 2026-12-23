"""attr_: hexágonos con composiciones."""
from kit import catalog, hexagon
from lib import fmt

ICONS, reg, _ = catalog()


def attr(name, hue, fn):
    reg(hexagon(f'attr_{name}', hue, fn))


attr('translation', 'teal', lambda ic, x, y: (ic.ring(x - 5, y, 8, w=2.6), ic.ring(x + 5, y, 8, w=2.6, dash='3 3')))
attr('donation', 'pink', lambda ic, x, y: (ic.dot(x - 7, y + 4, 5.5), ic.mark(f'M{fmt(x - 3)} {fmt(y - 2)}Q{fmt(x + 2)} {fmt(y - 10)} {fmt(x + 8)} {fmt(y - 6)}', w=2.2, dash='0.1 4'), ic.ring(x + 9, y - 6, 3, w=2.2)))
attr('critical_praise', 'amber', lambda ic, x, y: (ic.dot(x, y, 5.5), ic.mark(''.join(f'M{fmt(x + 8.5 * c)} {fmt(y + 8.5 * s)}L{fmt(x + 12 * c)} {fmt(y + 12 * s)}' for c, s in ((1, 0), (-1, 0), (0, 1), (0, -1))), w=2.6)))
attr('controversial', 'red', lambda ic, x, y: (ic.mark(f'M{fmt(x - 2.5)} {fmt(y - 10)}A10 10 0 0 0 {fmt(x - 2.5)} {fmt(y + 10)}Z', filled=True), ic.mark(f'M{fmt(x + 2.5)} {fmt(y - 10)}A10 10 0 0 1 {fmt(x + 2.5)} {fmt(y + 10)}Z', w=2.4)))
attr('premium', 'violet', lambda ic, x, y: (ic.poly([(x, y - 11), (x + 9, y), (x, y + 11), (x - 9, y)], True, filled=True), ic.ring(x, y, 3.2, tone='violet', ink='violet', w=2)))
attr('public', 'blue', lambda ic, x, y: (ic.ring(x, y, 10, w=2.2), [ic.dot(x + dx, y + dy, 2.6) for dx, dy in ((0, -10), (8.7, 5), (-8.7, 5))]))
attr('private', 'ink', lambda ic, x, y: (ic.ring(x, y, 11, w=2.6), ic.dot(x, y, 5)))
attr('multi_reader', 'green', lambda ic, x, y: [ic.dot(x + dx, y, 6, op=0.9) for dx in (-8, 0, 8)])
attr('illustrated', 'sky', lambda ic, x, y: (ic.poly([(x - 10, y - 9), (x + 10, y - 9), (x + 10, y + 9), (x - 10, y + 9)], True, w=2.2), ic.poly([(x - 7, y + 6), (x - 2, y - 1), (x + 3, y + 6)], True, filled=True), ic.dot(x + 5, y - 4, 2.2)))
attr('first_edition', 'orange', lambda ic, x, y: (ic.ring(x, y + 2, 9, w=2.6), ic.dot(x - 6.5, y - 6, 3)))
attr('annotated', 'indigo', lambda ic, x, y: (ic.poly([(x - 10, y - 9), (x + 4, y - 9), (x + 4, y + 9), (x - 10, y + 9)], True, w=2.2), ic.dot(x + 9, y - 4, 2.2), ic.dot(x + 9, y + 3, 2.2)))
attr('award', 'orange', lambda ic, x, y: (ic.ring(x, y - 3, 8, w=2.8), ic.dot(x, y - 3, 3.2), ic.ring(x, y + 9, 3, w=2.4)))
attr('signed', 'brown', lambda ic, x, y: (ic.mark(f'M{fmt(x - 10)} {fmt(y + 3)}C{fmt(x - 6)} {fmt(y - 9)} {fmt(x - 2)} {fmt(y + 8)} {fmt(x + 2)} {fmt(y - 1)}S{fmt(x + 8)} {fmt(y - 3)} {fmt(x + 10)} {fmt(y + 2)}', w=2.6), ic.line(x - 10, y + 9, x + 10, y + 9, w=2.4)))
attr('bilingual', 'teal', lambda ic, x, y: (ic.dot(x - 4, y - 3, 8, op=0.9), ic.ring(x + 5, y + 4, 6, w=2.4)))
