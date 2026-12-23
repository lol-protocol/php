<?php use App\Support\Dominio\Etiquetas; ob_start(); $activa = 0; include __DIR__ . '/_cabecera.php'; ?>
<dl class="ficha">
    <dt>Nacimiento</dt>
    <dd>
        <?= esc(fecha($persona['nacimiento'])) ?>
<?php if ($persona['lugar_nacimiento'] !== null): ?>
        · <?= ancla_lugar($persona['lugar_nacimiento']) ?>
<?php endif; ?>
    </dd>
<?php if ($persona['defuncion'] !== null): ?>
    <dt>Defunción</dt>
    <dd><?= esc(fecha($persona['defuncion'])) ?></dd>
<?php endif; ?>
    <dt>Sexo</dt>
    <dd><?= esc(['F' => 'Femenino', 'M' => 'Masculino', 'X' => 'No binario'][$persona['sexo'] ?? ''] ?? '—') ?></dd>
</dl>

<h2>Familia</h2>
<?php if ($vinculos === []): ?>
<p class="vacio">Sin familiares registrados.</p>
<?php else: ?>
<div class="tabla"><table>
<?php foreach ($vinculos as $v): ?>
    <tr>
        <th scope="row"><?= esc(Etiquetas::relacion($v['relacion'])) ?></th>
        <td><?= ancla_persona($v) ?>
            <span class="meta"><?= esc(vida($v['nacimiento'], $v['defuncion'])) ?></span></td>
    </tr>
<?php endforeach; ?>
</table></div>
<?php endif; ?>

<h2>Sucesos</h2>
<?= lista_de_enlaces($cronologia, 'Sin sucesos registrados.', static fn(array $e): array => [
    ancla_suceso($e),
    fecha($e['fecha']) . ($e['lugar_nombre'] !== null ? ' · ' . $e['lugar_nombre'] : ''),
]) ?>
<?php $content = ob_get_clean(); $title = $nombreCompleto; include __DIR__ . '/../_layout.php';
