"""status_: el estado se lee por el relleno."""
from kit import badge, catalog, volume

ICONS, reg, new = catalog()

for stem, hue, fn in (
    ('available', 'green', lambda ic: ic.dot(31, 30, 11.5)),
    ('unavailable', 'red', lambda ic: ic.dot(31, 30, 4.2)),
    ('borrowed', 'sky', lambda ic: ic.mark('M31 18.5A11.5 11.5 0 0 0 31 41.5Z', filled=True)),
    ('returned', 'blue', lambda ic: ic.mark('M31 18.5A11.5 11.5 0 0 1 31 41.5Z', filled=True)),
    ('reserved', 'violet', lambda ic: ic.ring(31, 30, 10.5, w=3.4)),
    ('overdue', 'orange', lambda ic: ic.arc(31, 30, 10.5, -60, 240, w=3.4)),
    ('renewed', 'green', lambda ic: (ic.arc(31, 30, 11, -45, 225, w=3.2), ic.dot(31, 30, 3.4))),
    ('new', 'amber', lambda ic: (ic.ring(31, 30, 11, w=3), ic.dot(31, 30, 4))),
    ('bestseller', 'orange', lambda ic: ic.mark('M22 41V35M31 41V24M40 41V30', w=5.4)),
    ('recommended', 'indigo', lambda ic: ic.poly([(31, 19), (42, 39), (20, 39)], True, filled=True)),
    ('popular', 'rose', lambda ic: [ic.dot(31 + dx, 30 + dy, 3.6) for dx, dy in ((0, -8), (-8, 6), (8, 6))]),
    ('upcoming_release', 'teal', lambda ic: (ic.arc(31, 34, 11, 180, 360, w=3.4), ic.dot(31, 38, 3.2))),
    ('on_hold', 'amber', lambda ic: ic.mark('M25 21V39M37 21V39', w=5.2)),
    ('archived', 'ink', lambda ic: ic.mark('M19.5 30A11.5 11.5 0 0 1 42.5 30Z', filled=True)),
    ('lost', 'slate', lambda ic: ic.ring(31, 30, 11, w=3, dash='3.2 3.6')),
    ('damaged', 'orange', lambda ic: ic.mark('M22.9 38.1A11.5 11.5 0 0 1 39.1 21.9Z', filled=True)),
    ('in_transit', 'sky', lambda ic: [ic.dot(x, 30, r) for x, r in ((19.5, 2.2), (29, 3.2), (41, 4.4))]),
):
    reg(badge(f'status_{stem}', hue, fn))


def reading(stem, hue, fn):
    ic = new(f'status_{stem}')
    volume(ic, hue)
    fn(ic)


BAR_W = 5.6  # a 4,2 la barra de «leído» y la de «leyendo» se diferenciaban en menos de 1 a 24 px
reading('read', 'blue', lambda ic: ic.line(21, 42, 41, 42, w=BAR_W))
reading('reading', 'blue', lambda ic: (ic.line(21, 42, 41, 42, w=BAR_W, op=0.4), ic.line(21, 42, 31, 42, w=BAR_W)))
reading('read_later', 'brown', lambda ic: (ic.line(21, 42, 41, 42, w=BAR_W, op=0.4), ic.dot(21, 30, 3)))
reading('quick_read', 'teal', lambda ic: ic.line(21, 42, 28, 42, w=BAR_W))
reading('long_read', 'brown', lambda ic: ic.line(21, 42, 41, 42, w=BAR_W, dash='4 3'))
