<?php
/**
 * El formulario de las pantallas que solo filtran por periodo (tablero, funnel y cohortes), con sus avisos.
 *
 * @var string $ruta el ?page= al que vuelve (no confundir con $pagina, el número de página de los listados)
 */
?>
<form class="filtros" method="get">
    <input type="hidden" name="page" value="<?= e($ruta) ?>">
    <?php include __DIR__ . '/_campos_de_periodo.php'; ?>
    <button type="submit">Aplicar</button>
</form>
<?php include __DIR__ . '/_avisos.php'; ?>
