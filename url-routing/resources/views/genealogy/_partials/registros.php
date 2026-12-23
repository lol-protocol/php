<?php /* Expects $lista: rows with id, titulo and fecha; $vacio: what to say when there are none. */ ?>
<?= lista_de_enlaces($lista, $vacio, static fn(array $r): array => [ancla(enlace('registro', $r['id']), $r['titulo']), fecha($r['fecha'])]) ?>
