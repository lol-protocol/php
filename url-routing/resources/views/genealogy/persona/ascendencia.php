<?php use App\Support\Dominio\Etiquetas; ob_start(); $activa = 1; include __DIR__ . '/_cabecera.php'; ?>
<?php
$personas = $ancestros;
$campo = 'generacion';
$encabezado = static fn(int $generacion): string => Etiquetas::generacion($generacion, true);
$vacio = 'Sin antepasados registrados.';
include __DIR__ . '/../_partials/personas-agrupadas.php';
?>
<?php $content = ob_get_clean(); $title = 'Ascendencia de ' . $nombreCompleto; include __DIR__ . '/../_layout.php';
