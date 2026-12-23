"""relationship_: qué une a dos o más personas."""
import math

from kit import catalog

from .nodos import bezier_pts, node, scenes, wedding_rings

ICONS, reg, new = catalog()
scene = scenes(reg)

with scene('relationship_married') as s:
    s.n('a', 'm', 0, 0).n('b', 'f', 1, 0).couple('a', 'b')
    s.decor.append(lambda ic, pos, r: wedding_rings(ic, 15, 5.6, 2.8))

with scene('relationship_dissolved') as s:
    s.n('a', 'm', 0, 0).n('b', 'f', 1, 0).couple('a', 'b', 'cut')

with scene('relationship_engaged') as s:
    s.n('a', 'm', 0, 0).n('b', 'f', 1, 0).couple('a', 'b', 'dashdot')
    s.decor.append(lambda ic, pos, r: (ic.ring(31, 18, 5.2, hue='orange', w=2.6),
                                       ic.dot(31, 11.6, 1.8, hue='orange')))

with scene('relationship_partnership') as s:
    s.n('a', 'u', 0, 0).n('b', 'u', 1, 0).couple('a', 'b', 'line')

with scene('relationship_romantic') as s:
    s.n('a', 'm', 0, 0, 'rel2').n('b', 'f', 1, 0, 'rel2')
    s.decor.append(lambda ic, pos, r: ic.link([(x, pos['a'][1] + 4.2 * math.sin((x - pos['a'][0]) / (pos['b'][0] - pos['a'][0]) * 3 * math.pi))
                                              for x in [pos['a'][0] + (pos['b'][0] - pos['a'][0]) * i / 40 for i in range(41)]], w=2.6, hue='rose'))

with scene('relationship_twins') as s:
    s.n('p', 'u', 0.5, 0).n('a', 'u', 0, 1, 'rel').n('b', 'u', 1, 1, 'rel')
    s.line('p', 'a').line('p', 'b').line('a', 'b', 'tie')

with scene('relationship_triplets') as s:
    s.n('p', 'u', 1, 0).n('a', 'u', 0, 1, 'rel').n('b', 'u', 1, 1, 'rel').n('c', 'u', 2, 1, 'rel')
    s.line('p', 'a').line('p', 'b').line('p', 'c')

with scene('relationship_ancestor') as s:
    s.n('a', 'u', 0, 0, 'rel').n('b', 'u', 0, 1, 'rel').n('me', 'f', 0, 2, 'self').desc('a', 'b').desc('b', 'me')

with scene('relationship_descendant') as s:
    s.n('me', 'f', 0, 0, 'self').n('a', 'u', 0, 1, 'rel').n('b', 'u', 0, 2, 'rel').desc('me', 'a').desc('a', 'b')

for suffix, gender in (('paternal', 'm'), ('maternal', 'f')):
    with scene(f'relationship_lineage_{suffix}') as s:
        s.n('a', gender, 0, 0, 'rel').n('b', gender, 0, 1, 'rel').n('c', gender, 0, 2, 'rel').n('me', 'f', 0, 3, 'self')
        s.desc('a', 'b').desc('b', 'c').desc('c', 'me')

ic = new('relationship_blood_bond')
ic.link([(15, 30), (47, 30)], w=6.4, hue='red')
node(ic, 'di', 15, 30, 'rel', r=7.4, d=3)
node(ic, 'di', 47, 30, 'rel', r=7.4, d=3)

with scene('relationship_adoption', mark=1.3) as s:
    s.n('a', 'm', 0, 0).n('b', 'f', 2, 0).n('c', 'u', 1, 1, 'rel')
    s.couple('a', 'b').desc(('a', 'b'), 'c', 'dashed', 'dot')

with scene('relationship_fostering', mark=1.3) as s:
    s.n('a', 'm', 0, 0).n('b', 'f', 2, 0).n('c', 'u', 1, 1, 'rel')
    s.couple('a', 'b').desc(('a', 'b'), 'c', 'dotted', 'square')

with scene('relationship_guardianship') as s:
    s.n('a', 'u', 0, 0, 'rel').n('b', 'u', 0, 1, 'rel2').desc('a', 'b', 'line', 'arrow')

with scene('relationship_godparenthood', mark=1.3) as s:
    s.n('a', 'm', 0, 0).n('b', 'f', 2, 0).n('c', 'u', 1, 1, 'rel').couple('a', 'b', 'line').desc(('a', 'b'), 'c', 'line', 'ring')

with scene('relationship_half_siblings') as s:
    s.n('pa', 'f', 0, 0).n('ps', 'm', 1, 0).n('pb', 'f', 2, 0).n('ca', 'u', 0.5, 1, 'rel').n('cb', 'u', 1.5, 1, 'rel')
    s.couple('pa', 'ps').couple('ps', 'pb').desc(('pa', 'ps'), 'ca').desc(('ps', 'pb'), 'cb')

with scene('relationship_step_family') as s:
    s.n('p1', 'u', 0, 0).n('p2', 'u', 2, 0).n('c1', 'u', 0, 1, 'rel').n('c2', 'u', 2, 1, 'rel')
    s.couple('p1', 'p2').desc('p1', 'c1').desc('p2', 'c2').line('c1', 'c2', 'tie')

with scene('relationship_nuclear_family') as s:
    s.n('a', 'm', 0, 0).n('b', 'f', 2, 0).n('c1', 'u', 0.5, 1, 'rel').n('c2', 'u', 1.5, 1, 'rel')
    s.couple('a', 'b').desc(('a', 'b'), 'c1').desc(('a', 'b'), 'c2')

with scene('relationship_single_parent_family') as s:
    s.n('a', 'u', 1, 0).n('c1', 'u', 0, 1, 'rel').n('c2', 'u', 2, 1, 'rel').desc('a', 'c1').desc('a', 'c2')

with scene('relationship_extended_family') as s:
    s.n('a', 'm', 0.5, 0).n('b', 'f', 1.5, 0).n('c1', 'u', 0, 1).n('c2', 'u', 2, 1)
    s.n('g1', 'u', -0.5, 2, 'rel').n('g2', 'u', 0.5, 2, 'rel').n('g3', 'u', 2, 2, 'rel')
    s.couple('a', 'b').desc(('a', 'b'), 'c1').desc(('a', 'b'), 'c2')
    s.desc('c1', 'g1').desc('c1', 'g2').desc('c2', 'g3')

with scene('relationship_family_branch') as s:
    s.n('a', 'u', 1, 0).n('b', 'u', 0, 1).n('c', 'u', 2, 1, 'rel').n('d', 'u', 1.5, 2, 'rel').n('e', 'u', 2.5, 2, 'rel')
    s.desc('a', 'b').desc('a', 'c').desc('c', 'd').desc('c', 'e')

with scene('relationship_co_brother_in_law') as s:
    s.n('w1', 'f', 0, 0).n('h1', 'm', 1, 0, 'rel').n('h2', 'm', 1, 1, 'rel').n('w2', 'f', 2, 1)
    s.couple('w1', 'h1').couple('h2', 'w2').line('h1', 'h2', 'tie')

with scene('relationship_co_sister_in_law') as s:
    s.n('h1', 'm', 0, 0).n('w1', 'f', 1, 0, 'rel').n('w2', 'f', 1, 1, 'rel').n('h2', 'm', 2, 1)
    s.couple('h1', 'w1').couple('w2', 'h2').line('w1', 'w2', 'tie')

ic = new('relationship_family_reunion')
for k in range(6):
    a = math.radians(-90 + 60 * k)
    x, y = 31 + 19 * math.cos(a), 30 + 17 * math.sin(a)
    ic.link([(31, 30), (x, y)], w=2)
for k, kind in enumerate(('sq', 'ci', 'di', 'sq', 'ci', 'di')):
    a = math.radians(-90 + 60 * k)
    node(ic, kind, 31 + 19 * math.cos(a), 30 + 17 * math.sin(a), 'other', r=4.8, d=2)
node(ic, 'ci', 31, 30, 'rel', r=6, d=2.6)

ic = new('relationship_generational_arc')
ic.link(bezier_pts((12, 48), (16, 22), (36, 12), (52, 14)), 'dotted', w=2.4)
for (x, y, r), role in zip(((13, 47, 5.6), (22, 28, 5.0), (36, 18, 4.5), (51, 14, 4.0)), ('self', 'other', 'other', 'rel')):
    node(ic, 'ci' if role == 'self' else 'di', x, y, role, r=r, d=2)

ic = new('relationship_inheritance_division')
node(ic, 'di', 31, 12, 'rel', r=6.2, d=2.6)
for x in (13, 31, 49):
    ic.link([(31, 12), (31, 24), (x, 24), (x, 38)], w=2.2)
    ic.arrow(x, 34, x, 40, head=3.6, hue='orange', w=2.4)
for x in (13, 31, 49):
    node(ic, 'ci', x, 47, 'other', r=5.0, d=2.2)
