"""person_: padrastros, adopción, padrinos, familia política, pareja, uno mismo y desconocidos."""
from kit import catalog
from lib import Icon

from .nodos import node, Scene, wedding_rings

ICONS, reg, _ = catalog()

for suffix, gender in (('stepfather', 'm'), ('stepmother', 'f'), ('stepparent', 'u')):
    s = Scene(f'person_{suffix}')
    s.n('p', {'m': 'f', 'f': 'm'}.get(gender, 'u'), 0, 0).n('rel', gender, 2, 0, 'rel').n('me', 'f', 0, 1, 'self')
    s.couple('p', 'rel').desc('p', 'me')
    reg(s.build())
for suffix, gender in (('stepson', 'm'), ('stepdaughter', 'f'), ('stepchild', 'u')):
    s = Scene(f'person_{suffix}')
    s.n('me', 'f', 0, 0, 'self').n('p', 'u', 2, 0).n('rel', gender, 2, 1, 'rel')
    s.couple('me', 'p').desc('p', 'rel')
    reg(s.build())
for suffix, gender in (('stepbrother', 'm'), ('stepsister', 'f'), ('stepsibling', 'u')):
    s = Scene(f'person_{suffix}')
    s.n('p1', 'u', 0, 0).n('p2', 'u', 2, 0).n('me', 'f', 0, 1, 'self').n('rel', gender, 2, 1, 'rel')
    s.couple('p1', 'p2').desc('p1', 'me').desc('p2', 'rel')
    reg(s.build())

# adopcion, acogida, padrinos, tutela
# @deprecated Sin uso: cada marca lleva su escala en MARK_SIZE (comprobado 2026-11-05). Se deja como referencia.
MARK = 1.5
MARK_SIZE = {'dot': 1.5, 'square': 1.5, 'ring': 1.5, 'arrow': 1.8}  # escala de cada marca sobre el enlace
for stem, gender, up, style, mark in (
    ('person_adoptive_father', 'm', True, 'dashed', 'dot'), ('person_adoptive_mother', 'f', True, 'dashed', 'dot'),
    ('person_adopted_son', 'm', False, 'dashed', 'dot'), ('person_adopted_daughter', 'f', False, 'dashed', 'dot'),
    ('person_foster_father', 'm', True, 'dotted', 'square'), ('person_foster_mother', 'f', True, 'dotted', 'square'),
    ('person_foster_son', 'm', False, 'dotted', 'square'), ('person_foster_daughter', 'f', False, 'dotted', 'square'),
    ('person_godfather', 'm', True, 'line', 'ring'), ('person_godmother', 'f', True, 'line', 'ring'),
    ('person_godson', 'm', False, 'line', 'ring'), ('person_goddaughter', 'f', False, 'line', 'ring'),
    ('person_adoptive_parent', 'u', True, 'dashed', 'dot'), ('person_adopted_child', 'u', False, 'dashed', 'dot'),
    ('person_foster_parent', 'u', True, 'dotted', 'square'), ('person_foster_child', 'u', False, 'dotted', 'square'),
    ('person_godparent', 'u', True, 'line', 'ring'), ('person_godchild', 'u', False, 'line', 'ring'),
    ('person_guardian', 'u', True, 'line', 'arrow'), ('person_ward', 'u', False, 'line', 'arrow'),
):
    s = Scene(stem, r=6.8, h=40, mark=MARK_SIZE[mark])
    if up:
        s.n('rel', gender, 0, 0, 'rel').n('me', 'f', 0, 1, 'self').desc('rel', 'me', style, mark)
    else:
        s.n('me', 'f', 0, 0, 'self').n('rel', gender, 0, 1, 'rel').desc('me', 'rel', style, mark)
    reg(s.build())

# parentesco politico
for suffix, gender in (('father_in_law', 'm'), ('mother_in_law', 'f'), ('parent_in_law', 'u')):
    s = Scene(f'person_{suffix}')
    s.n('rel', gender, 1, 0, 'rel').n('sp', 'u', 1, 1).n('me', 'f', 0, 1, 'self')
    s.couple('me', 'sp').desc('rel', 'sp')
    reg(s.build())
for suffix, gender in (('son_in_law', 'm'), ('daughter_in_law', 'f'), ('child_in_law', 'u')):
    s = Scene(f'person_{suffix}')
    s.n('me', 'f', 0, 0, 'self').n('ch', 'u', 0, 1).n('rel', gender, 1, 1, 'rel')
    s.couple('ch', 'rel').desc('me', 'ch')
    reg(s.build())
for suffix, gender in (('brother_in_law', 'm'), ('sister_in_law', 'f'), ('sibling_in_law', 'u')):
    s = Scene(f'person_{suffix}')
    s.n('p', 'u', 1.5, 0).n('me', 'f', 0, 1, 'self').n('sp', 'u', 1, 1).n('rel', gender, 2, 1, 'rel')
    s.couple('me', 'sp').desc('p', 'sp').desc('p', 'rel')
    reg(s.build())
for suffix, gender in (('brother_in_law_via_sibling', 'm'), ('sister_in_law_via_sibling', 'f'), ('sibling_in_law_via_sibling', 'u')):
    s = Scene(f'person_{suffix}')
    s.n('p', 'u', 0.5, 0).n('me', 'f', 0, 1, 'self').n('sib', 'u', 1, 1).n('rel', gender, 2, 1, 'rel')
    s.couple('sib', 'rel').desc('p', 'me').desc('p', 'sib')
    reg(s.build())

# pareja
for suffix, gender, style in (
    ('spouse', 'u', 'double'), ('husband', 'm', 'double'), ('wife', 'f', 'double'), ('partner', 'u', 'line'),
    ('ex_husband', 'm', 'cut'), ('ex_wife', 'f', 'cut'), ('ex_spouse', 'u', 'cut'),
):
    s = Scene(f'person_{suffix}')
    s.n('me', 'f', 0, 0, 'self').n('rel', gender, 1, 0, 'rel').couple('me', 'rel', style)
    if suffix in ('spouse', 'husband', 'wife'):
        s.decor.append(lambda ic, pos, r: wedding_rings(ic, 14))
    reg(s.build())

# uno mismo y desconocidos
# «tú» es el nodo propio solo: el anillo discontinuo significa «desconocido» o «sin pareja» (person_unknown*, state_single)
ic = reg(Icon('person_self'))
node(ic, 'ci', 31, 30, 'self', r=11, d=4)

for stem, kind in (('person_unknown', 'di'), ('person_unknown_male', 'sq'), ('person_unknown_female', 'ci')):
    ic = reg(Icon(stem))
    node(ic, kind, 31, 30, 'other', r=9.5, d=3.4)
    ic.ring(31, 30, 19, tone='slate', ink='slate', w=2, dash='3 3.6')
