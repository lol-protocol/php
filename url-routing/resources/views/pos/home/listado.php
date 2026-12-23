<?php
$nombres = ['producto' => 'Productos', 'coleccion' => 'Colecciones', 'etiqueta' => 'Etiquetas',
    'atributo' => 'Atributos', 'grupo' => 'Categorías'];
$vacio = $tipo === 'producto' ? 'Sin productos disponibles.' : 'Sin resultados.';
$elemento = static fn(array $r): array => [
    ancla(enlace($tipo, $r['id']), $r['nombre']),
    $tipo === 'producto' ? dinero($r['precio_centavos'], $r['moneda']) : '',
];
include __DIR__ . '/../../_partials/listado.php';
// Only the list and the navigation: what the script at /b.js appends to the page it is on.
if ($fragmento) {
    echo $content;
    return;
}
include __DIR__ . '/../_layout.php';
