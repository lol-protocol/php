<?php /* Expects $dispersion: rows with lugar_ruta, lugar_nombre, total. */ ?>
<?php $totalNacidos = array_sum(array_map('intval', array_column($dispersion, 'total'))); ?>
<?= tabla(['Lugar de nacimiento', 'Personas' => 'num', '%' => 'num'], $dispersion, static fn(array $d): array => [
    ancla_lugar($d['lugar_ruta'], $d['lugar_nombre']) . ' <span class="meta">' . esc($d['lugar_ruta']) . '</span>',
    (string)(int)$d['total'],
    esc(number_format(100 * (int)$d['total'] / $totalNacidos, 1)),
], 'Sin lugares de nacimiento registrados.') ?>
