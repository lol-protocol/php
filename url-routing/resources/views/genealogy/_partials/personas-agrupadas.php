<?php
/* People under a heading per group: the generations of a family tree, the kinds of link. Expects $personas, $campo (the
 * column they are grouped by), $encabezado (its value => the heading) and $vacio (what to say when there are none). */
$grupos = [];
foreach ($personas as $fila) {
    $grupos[$fila[$campo]][] = $fila;
}
?>
<?php if ($grupos === []): ?>
<p class="vacio"><?= esc($vacio) ?></p>
<?php endif; ?>
<?php foreach ($grupos as $valor => $lista): ?>
<h2><?= esc($encabezado($valor)) ?></h2>
<?php include __DIR__ . '/personas.php'; ?>
<?php endforeach; ?>
