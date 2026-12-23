<?php /* Expects $lista: rows with id, nombre, precio_centavos, moneda. */ ?>
<?= lista_de_enlaces($lista, 'Sin productos disponibles.', static fn(array $p): array => [ancla(enlace('producto', $p['id']), $p['nombre']), dinero($p['precio_centavos'], $p['moneda'])]) ?>
