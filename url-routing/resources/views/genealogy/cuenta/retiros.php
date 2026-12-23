<?php
/* Expects $pedidos (RetiroRepository::todos()). */
use App\Repositories\Genealogy\RetiroRepository;

$estados = ['pendiente' => 'Pendiente', 'oculto' => 'Oculta mientras se revisa', 'retirado' => 'Retirada', 'rechazado' => 'Rechazado: la página se muestra'];
$decisiones = ['ocultar' => 'Ocultar mientras reviso', 'retirar' => 'Retirar', 'rechazar' => 'Rechazar el pedido'];
?>
<?php ob_start(); ?>
<h1>Pedidos de retiro</h1>
<?php $activa = 3; include __DIR__ . '/_nav.php'; ?>
<p>Lo que pidieron retirar desde el enlace «Pedir el retiro de esta página». Una página oculta o retirada responde «Página
retirada» a quien no es el propietario; tú la sigues viendo. Cada decisión queda registrada con su fecha y tu nota.</p>
<?php if ($pedidos === []): ?>
<p class="vacio">No hay pedidos.</p>
<?php endif; ?>
<?php
$resueltos = count(array_filter($pedidos, static fn(array $p): bool => $p['estado'] !== 'pendiente'));
if ($resueltos >= RetiroRepository::RESUELTOS_VISIBLES): ?>
<p class="meta">Se muestran los <?= RetiroRepository::RESUELTOS_VISIBLES ?> pedidos resueltos más recientes; los pendientes salen todos.</p>
<?php endif; ?>
<?php foreach ($pedidos as $p): ?>
<section>
<?php $que = 'Pedido'; $fila = $p; include __DIR__ . '/_encabezado.php'; ?>
    <dl class="ficha">
        <dt>Página</dt><dd><?= ancla(enlace($p['tipo'], $p['recurso_id'])) ?></dd>
        <dt>Motivo</dt><dd><?= esc(RetiroRepository::MOTIVOS[$p['motivo']] ?? $p['motivo']) ?></dd>
<?php $seBorro = 'el correo y lo que escribió quien pidió'; include __DIR__ . '/_lo-enviado.php'; ?>
        <dt>Historial</dt><dd><ul class="lista">
<?php foreach ($p['eventos'] as $e): ?>
            <li><?= esc($e['ocurrido_en']) ?> · <?= esc($e['estado']) ?><?= $e['nota'] !== null && $e['nota'] !== '' ? ' · ' . esc($e['nota']) : '' ?></li>
<?php endforeach; ?>
        </ul></dd>
    </dl>
<?php
$seccion = 3;
$campo = 'pedido';
$numero = $p['id'];
$notaHtml = 'Nota (queda en el historial)';
include __DIR__ . '/_decision.php';
?>
</section>
<?php endforeach; ?>
<?php $content = ob_get_clean(); $title = 'Pedidos de retiro'; include __DIR__ . '/../_layout.php';
