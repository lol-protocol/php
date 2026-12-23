<?php use App\Support\Dominio\Etiquetas; ob_start(); $activa = 3; include __DIR__ . '/_cabecera.php'; ?>
<?php
$personas = $vinculos;
$campo = 'relacion';
$encabezado = Etiquetas::relacion(...);
$vacio = 'Sin vínculos registrados.';
include __DIR__ . '/../_partials/personas-agrupadas.php';
?>
<?php $content = ob_get_clean(); $title = 'Vínculos de ' . $nombreCompleto; include __DIR__ . '/../_layout.php';
