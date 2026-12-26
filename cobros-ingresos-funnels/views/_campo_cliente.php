<?php
/**
 * El buscador por nombre de cliente de los listados de boletas y de pagos.
 *
 * @var string $cliente lo que ya se buscó
 */
?>
<label for="cliente">Cliente</label>
<input type="search" name="cliente" id="cliente" placeholder="Buscar por nombre..." value="<?= e($cliente) ?>">
