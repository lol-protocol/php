<?php /* Expects $persona and $activa (0 = ficha, 1-5 = action code; 5 is the owner's). */
// A hidden persona's page says nothing but "Persona viva/privada": not worth a search result.
$noindex = $persona['oculta'];
$nombreCompleto = nombre_completo($persona);
$secciones = [1 => 'Ascendencia', 2 => 'Descendencia', 3 => 'Vínculos', 4 => 'Cronología', 5 => 'Privacidad'];
$migas = [['Personas', busqueda(10)], [$nombreCompleto, $activa === 0 ? null : enlace('persona', $persona['id'])]];
if ($activa !== 0) {
    $migas[] = [$secciones[$activa], null];
}
// Who she is, for search engines: never for a hidden persona, whose page says nothing.
if ($activa === 0 && !$persona['oculta']) {
    $fecha = static fn(?string $f): ?string => $f !== null && preg_match('/^\d{4}(-\d{2}-\d{2})?$/', $f) === 1 ? $f : null;
    $estructurado = array_filter([
        '@type' => 'Person',
        'name' => $nombreCompleto,
        'url' => \App\Support\Web\HostParser::origen() . enlace('persona', $persona['id']),
        'birthDate' => $fecha($persona['nacimiento']),
        'deathDate' => $fecha($persona['defuncion']),
    ], static fn($v): bool => $v !== null);
} ?>
<h1><?= esc($nombreCompleto) ?></h1>
<p class="sub">
<?php $v = vida($persona['nacimiento'], $persona['defuncion']); ?>
    <?= $v !== '' ? esc($v) . ' · ' : '' ?>
<?php if ($persona['grupo_id'] !== null): ?>
    Apellido <?= ancla(enlace('grupo', $persona['grupo_id']), $persona['grupo_apellido']) ?>
<?php endif; ?>
</p>
<?php if ($persona['oculta']): ?>
<p class="aviso">La información de las personas que podrían estar vivas, que murieron hace pocos años, que no tienen fechas o que solo figuran en colecciones privadas, no se muestra.</p>
<?php endif; ?>
<?php if (!es_propietario()) { unset($secciones[5]); } ?>
<?= secciones('Secciones de la persona', [0 => 'Ficha'] + $secciones, $activa, secciones_de('persona', $persona['id'])) ?>
