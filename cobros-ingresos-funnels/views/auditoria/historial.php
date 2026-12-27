<?php

/** @var array $registros */
/** @var string|null $masAntiguas */
/** @var string|null $masRecientes */

$accionLabel = ['crear' => 'Creó', 'editar' => 'Editó', 'anular' => 'Anuló', 'activar' => 'Reactivó', 'devolver' => 'Devolvió',
    'anonimizar' => 'Anonimizó', 'deshacer' => 'Deshizo la anonimización:'];
$entidadLabel = ['boleta' => 'Boleta', 'pago' => 'Pago', 'cliente' => 'Cliente', 'nota_credito' => 'Nota de crédito', 'usuario' => 'Usuario', 'monedas' => 'Tasas de cambio'];
?>

<h1>Auditoría</h1>
<p class="subtitulo">Historial de cambios: altas, ediciones y anulaciones, de la más reciente a la más antigua.</p>

<div class="panel">
    <div class="table-wrap" tabindex="0">
        <table>
            <thead>
            <tr><th scope="col">Fecha</th><th scope="col">Usuario</th><th scope="col">Acción</th><th scope="col">Detalle</th></tr>
            </thead>
            <tbody>
            <?php foreach ($registros as $r): ?>
                <tr>
                    <td><?= e(substr($r['creado_en'], 0, 16)) ?></td>
                    <td><?= e($r['usuario']) ?></td>
                    <td>
                        <?= $accionLabel[$r['accion']] ?? e($r['accion']) ?>
                        <?= $entidadLabel[$r['entidad']] ?? e($r['entidad']) ?>
                    </td>
                    <td><?= e($r['detalle']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?= fila_vacia($registros, 4, 'Todavía no hay movimientos registrados.') ?>
            </tbody>
        </table>
    </div>
    <?php include __DIR__ . '/../_paginacion_por_cursor.php'; ?>
</div>
