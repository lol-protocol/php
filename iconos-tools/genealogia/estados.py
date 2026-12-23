"""state_: el estado civil y vital de una persona."""
from kit import catalog
from lib import Icon

from .nodos import node, wedding_rings

ICONS, reg, _ = catalog()


def solo(stem, deco=None, role='self', kind='ci', x=31, y=33):
    ic = Icon(stem)
    node(ic, kind, x, y, role, r=9.5, d=3.4)
    if deco:
        deco(ic)
    return reg(ic)


solo('state_single', lambda ic: ic.ring(31, 33, 18, tone='slate', ink='slate', w=2, dash='3 3.6'))
solo('state_married', lambda ic: wedding_rings(ic, 12))
solo('state_engaged', lambda ic: (ic.ring(31, 14, 4.8, tone='orange', ink='orange', w=2.6),
                                 ic.dot(31, 8.6, 1.7, tone='orange', ink='orange')))
solo('state_divorced', lambda ic: (ic.arc(27.5, 12, 5.2, 120, 400, tone='orange', ink='orange', w=2.6),
                                  ic.arc(35.5, 12, 5.2, 300, 580, tone='orange', ink='orange', w=2.6)))
solo('state_separated', lambda ic: (ic.ring(21, 12, 4.8, tone='orange', ink='orange', w=2.6),
                                   ic.ring(41, 12, 4.8, tone='orange', ink='orange', w=2.6),
                                   ic.line(26.8, 12, 35.2, 12, tone='orange', ink='orange', w=2.2, dash='0.1 3.6')))
solo('state_deceased', lambda ic: ic.line(15, 49, 47, 17, w=3, tone='night', ink='night'))
solo('state_living', lambda ic: (ic.dot(47, 15, 7, tone='green', ink='green'), ic.check(47, 15, 3.6, w=2.2, tone='white')))

ic = reg(Icon('state_widowed'))
ic.link([(15, 31), (47, 31)], 'double')
node(ic, 'ci', 15, 31, 'other', r=7.4, d=3)
ic.line(8, 43, 24, 19, w=2.8, tone='night', ink='night')
node(ic, 'ci', 47, 31, 'self', r=7.4, d=3)
