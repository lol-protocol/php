<?php use App\Support\Dominio\Etiquetas; ob_start(); $activa = 2; include __DIR__ . '/_cabecera.php'; ?>
<?php
$personas = $descendientes;
$campo = 'generacion';
$encabezado = static fn(int $generacion): string => Etiquetas::generacion($generacion, false);
$vacio = 'Sin descendientes registrados.';
include __DIR__ . '/../_partials/personas-agrupadas.php';
?>
<?php $content = ob_get_clean(); $title = 'Descendencia de ' . $nombreCompleto; include __DIR__ . '/../_layout.php';
