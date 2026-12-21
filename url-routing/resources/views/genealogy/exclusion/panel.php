<?php
/* Expects $pendientes and $activas (ExclusionPanel::cola()). */
use App\Repositories\Genealogy\ExclusionPanel;

$solicitantes = ['persona' => 'La propia persona', 'familiar_fallecido' => 'Un familiar directo (la persona falleció)', 'apoderado' => 'Un apoderado'];
$motivos = ['privacidad_personal' => 'Privacidad personal', 'seguridad' => 'Seguridad', 'asociacion_con_familiar' => 'Asociación con un familiar', 'otro' => 'Otro'];
$razones = ['sin_prueba_suficiente' => 'Sin prueba suficiente', 'no_corresponde' => 'No corresponde', 'duplicada' => 'Duplicada', 'otra' => 'Otra'];
$hechos = ['solicitada' => 'Solicitada', 'verificada' => 'Verificada', 'rechazada' => 'Rechazada', 'revocada' => 'Revocada'];
?>
<?php ob_start(); ?>
<h1>Solicitudes de exclusión</h1>
<p>Quien pide ser excluida, un familiar directo si ya murió, o su apoderado. Solo una solicitud <strong>verificada</strong>
oculta a la persona. De ella ves el número y la página que ve un visitante: no su nombre. La prueba con la que verificas
la escribes tú, no la ve nadie más aquí, y no entra al historial.</p>

<h2>Esperan una decisión (<?= count($pendientes) ?>)</h2>
<?php if ($pendientes === []): ?>
<p class="vacio">No hay solicitudes pendientes.</p>
<?php endif; ?>
<?php foreach ($pendientes as $s): ?>
<section>
    <h3>Persona <a href="<?= esc(enlace('persona', $s['persona_id'])) ?>"><?= esc($s['persona_id']) ?></a><?php $creadoEn = $s['creada_en']; include __DIR__ . '/../_partials/espera.php'; ?></h3>
    <dl class="ficha">
        <dt>Pide</dt><dd><?= esc($solicitantes[$s['solicitante']] ?? $s['solicitante']) ?></dd>
        <dt>Motivo</dt><dd><?= esc($motivos[$s['motivo']] ?? $s['motivo']) ?></dd>
        <dt>Historial</dt><dd><ul class="lista">
<?php foreach ($s['eventos'] as $e): ?>
            <li><?= esc($e['ocurrido_en']) ?> · <?= esc($hechos[$e['tipo']] ?? $e['tipo']) ?> · <?= esc($e['actor']) ?></li>
<?php endforeach; ?>
        </ul></dd>
    </dl>
    <form action="/x/" method="post">
        <input type="hidden" name="csrf_token" value="<?= esc(get_csrf_token()) ?>">
        <input type="hidden" name="exclusion" value="<?= esc($s['id']) ?>">
        <input type="hidden" name="accion" value="verificar">
        <p><label>Prueba que viste (hasta 1000 caracteres: qué documento y qué comprobaste, no una copia)<br>
        <textarea name="prueba" rows="3" cols="60" maxlength="1000" required></textarea></label></p>
        <p><button type="submit">Verificar: ocultar a la persona</button></p>
    </form>
    <form action="/x/" method="post">
        <input type="hidden" name="csrf_token" value="<?= esc(get_csrf_token()) ?>">
        <input type="hidden" name="exclusion" value="<?= esc($s['id']) ?>">
        <input type="hidden" name="accion" value="rechazar">
        <p><label>Razón del rechazo
        <select name="razon" required>
<?php foreach ($razones as $clave => $etiqueta): ?>
            <option value="<?= esc($clave) ?>"><?= esc($etiqueta) ?></option>
<?php endforeach; ?>
        </select></label>
        <button type="submit">Rechazar</button></p>
    </form>
</section>
<?php endforeach; ?>

<h2>En vigor (<?= count($activas) ?>)</h2>
<?php if ($activas === []): ?>
<p class="vacio">No hay exclusiones en vigor.</p>
<?php elseif (count($activas) >= ExclusionPanel::ACTIVAS_VISIBLES): ?>
<p class="meta">Se muestran las <?= ExclusionPanel::ACTIVAS_VISIBLES ?> más recientes.</p>
<?php endif; ?>
<?php foreach ($activas as $s): ?>
<section>
    <h3>Persona <a href="<?= esc(enlace('persona', $s['persona_id'])) ?>"><?= esc($s['persona_id']) ?></a></h3>
    <dl class="ficha">
        <dt>Pidió</dt><dd><?= esc($solicitantes[$s['solicitante']] ?? $s['solicitante']) ?> · <?= esc($motivos[$s['motivo']] ?? $s['motivo']) ?></dd>
        <dt>Historial</dt><dd><ul class="lista">
<?php foreach ($s['eventos'] as $e): ?>
            <li><?= esc($e['ocurrido_en']) ?> · <?= esc($hechos[$e['tipo']] ?? $e['tipo']) ?> · <?= esc($e['actor']) ?></li>
<?php endforeach; ?>
        </ul></dd>
    </dl>
    <form action="/x/" method="post">
        <input type="hidden" name="csrf_token" value="<?= esc(get_csrf_token()) ?>">
        <input type="hidden" name="exclusion" value="<?= esc($s['id']) ?>">
        <input type="hidden" name="accion" value="revocar">
        <p><button type="submit">Revocar: la persona se vuelve a mostrar</button></p>
    </form>
</section>
<?php endforeach; ?>
<?php $content = ob_get_clean(); $title = 'Solicitudes de exclusión'; include __DIR__ . '/../_layout.php';
