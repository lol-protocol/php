"""format_: en qué soporte viene un libro."""
from kit import catalog, volume
from lib import fmt

ICONS, _, new = catalog()

ic = new('format_luxury_edition')
volume(ic, 'amber', d=8)
ic.poly([(20, 16), (42, 16), (42, 42), (20, 42)], True, w=2, op=0.8)
ic.poly([(31, 23), (36, 29), (31, 35), (26, 29)], True, filled=True)

ic = new('format_limited_edition')
volume(ic, 'violet', d=8)
ic.poly([(20, 16), (42, 16), (42, 42), (20, 42)], True, w=2, dash='0.1 4.4')
ic.dot(31, 29, 4)

ic = new('format_masterpiece')
volume(ic, 'amber', d=8)
ic.ring(31, 29, 9, w=2.6)
ic.ring(31, 29, 3.4, w=2.4)

ic = new('format_series')
for x, h in ((9, 31), (24, 38), (39, 45)):
    volume(ic, 'brown', x, 51 - h, 13, h, d=4, r=2.5)
    ic.line(x + 3.5, 51 - h + 6.5, x + 9.5, 51 - h + 6.5, w=2.2)

ic = new('format_large_print')
volume(ic, 'blue')
ic.mark('M22 19h18M22 28h18M22 37h10', w=5.2)

ic = new('format_braille')
volume(ic, 'night')
for i, (dx, dy) in enumerate(((-5, -9), (5, -9), (-5, 0), (5, 0), (-5, 9), (5, 9))):
    if i in (0, 3, 4):
        ic.dot(31 + dx, 29 + dy, 3)
    else:
        ic.ring(31 + dx, 29 + dy, 2.4, w=1.6, op=0.6)

# la onda de sonido dentro del volumen: con los arcos al costado era book_audiobook cambiando solo el color del volumen
ic = new('format_audio_edition')
volume(ic, 'indigo', 11, 10, 40, 40, d=6)
ic.mark(''.join(f'M{x} {fmt(31 - h / 2)}v{h}' for x, h in ((20, 8), (26, 18), (32, 26), (38, 14), (44, 7))), w=3.4)
