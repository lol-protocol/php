<?php
/**
 * El formulario de las pantallas que solo filtran por periodo (tablero, funnel y cohortes), con sus avisos.
 *
 * @var string $pagina el ?page= al que vuelve
 */
?>
<form class="filtros" method="get">
    <input type="hidden" name="page" value="<?= e($pagina) ?>">
    <?php include __DIR__ . '/_filtro_fechas.php'; ?>
    <button type="submit">Aplicar</button>
</form>
<?php include __DIR__ . '/_avisos.php'; ?>
