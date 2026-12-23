<?php /* Expects $lugar, $jerarquia and $activa (0 = ficha, 1 = personas, 2 = sucesos). */ ?>
<?php $codigos = explode('/', $lugar['ruta']); ?>
<?php
$secciones = [1 => 'Personas nacidas aquí', 2 => 'Sucesos'];
$migas = array_map(static fn(array $n): array => [$n['nombre'], enlaceLugar(explode('/', $n['ruta']))], $jerarquia);
if ($activa === 0) {
    $migas[array_key_last($migas)][1] = null;
} else {
    $migas[] = [$secciones[$activa], null];
}
?>
<h1><?= esc($lugar['nombre']) ?></h1>
<p class="sub"><?= esc(['', 'País', 'Región', 'Ciudad'][(int)$lugar['nivel']] ?? '') ?></p>
<?= secciones('Secciones del lugar', [0 => 'Ficha'] + $secciones, $activa, static fn(int $codigo): string => $codigo === 0 ? enlaceLugar($codigos) : accionLugar($codigos, $codigo)) ?>
