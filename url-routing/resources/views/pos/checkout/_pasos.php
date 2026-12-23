<?php /* Expects $paso: 0 resumen, 1 envío, 2 pago, 3 confirmar. */ ?>
<?= secciones('Pasos de la compra', ['Resumen', 'Envío', 'Pago', 'Confirmar'], $paso, static fn(int $codigo): string => '/p/' . ($codigo === 0 ? '' : $codigo . '/'), 'step') ?>
