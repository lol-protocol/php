<?php
/** @var string $titulo */
/** @var array $filas */
?>
<div class="panel">
    <h2><?= e($titulo) ?></h2>
    <div class="table-wrap" tabindex="0">
        <table>
            <thead>
            <tr><th><span class="solo-lectores">Grupo</span></th><th class="num">Visitantes</th><th class="num">Registrados</th><th class="num">Leads</th><th class="num">Clientes</th><th class="num">Conversión</th></tr>
            </thead>
            <tbody>
            <?php foreach ($filas as $f): $tasa = $f['visitantes'] > 0 ? $f['clientes'] / $f['visitantes'] * 100 : 0; ?>
                <tr>
                    <td><?= e($f['etiqueta']) ?></td>
                    <td class="num"><?= $f['visitantes'] ?></td>
                    <td class="num"><?= $f['registrados'] ?></td>
                    <td class="num"><?= $f['leads'] ?></td>
                    <td class="num"><?= $f['clientes'] ?></td>
                    <td class="num"><?= porcentaje($tasa) ?></td>
                </tr>
            <?php endforeach; ?>
            <?= fila_vacia($filas, 6, 'Sin datos para este período.') ?>
            </tbody>
        </table>
    </div>
</div>
