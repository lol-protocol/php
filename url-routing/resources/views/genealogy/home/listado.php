<?php
use App\Support\Dominio\Etiquetas;

$nombres = ['persona' => 'Personas', 'suceso' => 'Sucesos', 'registro' => 'Registros', 'coleccion' => 'Colecciones',
    'grupo' => 'Apellidos', 'organizacion' => 'Organizaciones'];
$vacio = 'Sin resultados.';
$elemento = static function (array $r) use ($tipo): array {
    [$texto, $detalle] = match ($tipo) {
        'persona' => [nombre_completo($r), vida($r['nacimiento'], $r['defuncion'])],
        'suceso' => [Etiquetas::suceso($r['tipo']) . ($r['lugar_nombre'] !== null ? ' en ' . $r['lugar_nombre'] : ''), fecha($r['fecha'])],
        'registro' => [$r['titulo'], fecha($r['fecha'])],
        'grupo' => [$r['apellido'], ''],
        'organizacion' => [$r['nombre'], ucfirst($r['tipo'])],
        default => [$r['nombre'], ''],
    };

    return [ancla(enlace($tipo, $r['id']), $texto), $detalle];
};
include __DIR__ . '/../../_partials/listado.php';
// Only the list and the navigation: what the script at /b.js appends to the page it is on.
if ($fragmento) {
    echo $content;
    return;
}
include __DIR__ . '/../_layout.php';
