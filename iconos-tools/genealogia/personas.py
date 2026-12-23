"""person_: la familia directa y los colaterales."""
from kit import catalog

from .nodos import by_gender, Scene, scenes

ICONS, reg, _ = catalog()
scene = scenes(reg)

CHAIN = {1: dict(r=7.4, h=34), 2: dict(r=6.4, h=40), 3: dict(r=5.6, h=42)}
SMALL = {3: 3.3}
BIG_REL = {3: 6.6}  # en las cadenas de tres generaciones el familiar se dibuja mayor: cuadrado y circulo se separan mejor
DENSE_REL = 6.8  # en los diagramas densos (nodos de 4,5) el familiar se dibuja mayor para que se vea su forma


def ancestor(stem, k, gender, side=None):
    if side is None:
        s = Scene(stem, **CHAIN[k])
        s.n('rel', gender, 0, 0, 'rel', size=BIG_REL.get(k))
        for i in range(1, k):
            s.n(f'm{i}', 'u', 0, i, size=SMALL.get(k))
        s.n('me', 'f', 0, k, 'self')
        chain = ['rel'] + [f'm{i}' for i in range(1, k)] + ['me']
        for a_, b_ in zip(chain, chain[1:]):
            s.desc(a_, b_)
    else:
        s = Scene(stem)
        s.n('f', 'm', 0, 1).n('m', 'f', 2, 1).n('me', 'f', 1, 2, 'self')
        s.couple('f', 'm').desc(('f', 'm'), 'me')
        s.n('rel', gender, 0 if side == 'p' else 2, 0, 'rel').desc('rel', 'f' if side == 'p' else 'm')
    return reg(s.build())


def descendant(stem, k, gender):
    s = Scene(stem, **CHAIN[k])
    s.n('me', 'f', 0, 0, 'self')
    prev = 'me'
    for i in range(1, k):
        s.n(f'm{i}', 'u', 0, i, size=SMALL.get(k)).desc(prev, f'm{i}')
        prev = f'm{i}'
    s.n('rel', gender, 0, k, 'rel', size=BIG_REL.get(k)).desc(prev, 'rel')
    return reg(s.build())


def collateral(stem, u, d, gender):
    s = Scene(stem)
    s.n('a', 'u', 0.5, 0)
    prev = 'a'
    for i in range(1, u):
        s.n(f'l{i}', 'u', 0, i).desc(prev, f'l{i}')
        prev = f'l{i}'
    s.n('me', 'f', 0, u, 'self').desc(prev, 'me')
    prev = 'a'
    for i in range(1, d):
        s.n(f'r{i}', 'u', 1, i).desc(prev, f'r{i}')
        prev = f'r{i}'
    s.n('rel', gender, 1, d, 'rel', size=DENSE_REL if max(u, d) > 2 else None).desc(prev, 'rel')
    return reg(s.build())


for suffix, gender in by_gender('father mother parent'):
    ancestor(f'person_{suffix}', 1, gender)
for suffix, gender in by_gender('grandfather grandmother grandparent'):
    ancestor(f'person_{suffix}', 2, gender)
    for line in ('paternal', 'maternal'):
        ancestor(f'person_{suffix}_{line}', 2, gender, line[0])
for suffix, gender in by_gender('great_grandfather great_grandmother great_grandparent'):
    ancestor(f'person_{suffix}', 3, gender)

for suffix, gender in by_gender('son daughter child'):
    descendant(f'person_{suffix}', 1, gender)
for suffix, gender in by_gender('grandson granddaughter grandchild'):
    descendant(f'person_{suffix}', 2, gender)
for suffix, gender in by_gender('great_grandson great_granddaughter great_grandchild'):
    descendant(f'person_{suffix}', 3, gender)

# hermanos
for suffix, gender in by_gender('brother sister sibling'):
    collateral(f'person_{suffix}', 1, 1, gender)
for suffix, gender in by_gender('half_brother half_sister half_sibling'):
    with scene(f'person_{suffix}') as s:
        s.n('a', 'u', 1, 0).n('me', 'f', 0, 1, 'self').n('rel', gender, 2, 1, 'rel')
        s.desc('a', 'me').desc('a', 'rel', 'dashed')

# colaterales
for suffix, u, d, gender in (
    ('uncle', 2, 1, 'm'), ('aunt', 2, 1, 'f'), ('great_uncle', 3, 1, 'm'), ('great_aunt', 3, 1, 'f'),
    ('nephew', 1, 2, 'm'), ('niece', 1, 2, 'f'), ('great_nephew', 1, 3, 'm'), ('great_niece', 1, 3, 'f'),
    ('cousin', 2, 2, 'm'), ('cousin_f', 2, 2, 'f'), ('second_cousin', 3, 3, 'm'), ('second_cousin_f', 3, 3, 'f'),
    ('cousin_once_removed', 2, 3, 'm'), ('cousin_once_removed_f', 2, 3, 'f'),
    ('cousin_u', 2, 2, 'u'), ('second_cousin_u', 3, 3, 'u'), ('cousin_once_removed_u', 2, 3, 'u'),
    # sin género: palabras propias en inglés (pibling = hermano o hermana de un progenitor; nibling = hijo o hija de un hermano)
    ('pibling', 2, 1, 'u'), ('great_pibling', 3, 1, 'u'), ('nibling', 1, 2, 'u'), ('great_nibling', 1, 3, 'u'),
):
    collateral(f'person_{suffix}', u, d, gender)
