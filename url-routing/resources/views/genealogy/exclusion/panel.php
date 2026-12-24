<?php
/* Expects $pendientes and $activas (ExclusionPanel::cola()). */
use App\Repositories\Genealogy\ExclusionPanel;

include __DIR__ . '/../_partials/exclusion-etiquetas.php';
['solicitantes' => $solicitantes, 'motivos' => $motivos, 'razones' => $razones, 'hechos' => $hechos] = $etiquetas;
?>
<?php ob_start(); ?>
<h1>Solicitudes de exclusión</h1>
<p>Pide la propia persona, su apoderado o, si ya murió, un familiar hasta el segundo grado o cualquier heredero. Oculta a la persona una
solicitud <strong>verificada</strong>, o una pendiente mientras esté <strong>bloqueada</strong>. De ella ves el número y la página que ve un visitante: no su nombre. La prueba con la que verificas
la escribes tú, no la ve nadie más aquí, y no entra al historial. El correo es solo para responder, en 30 días corridos
como máximo: no lo copies a otra parte ni pidas que te manden documentos de identidad.</p>
<p>Un <strong>bloqueo temporal</strong> se responde en dos días hábiles. Si lo niegas, escríbele por qué a quien lo pidió y
comunícalo a la Agencia de Protección de Datos Personales.</p>

<h2>Esperan una decisión (<?= count($pendientes) ?>)</h2>
<?php if ($pendientes === []): ?>
<p class="vacio">No hay solicitudes pendientes.</p>
<?php endif; ?>
<?php foreach ($pendientes as $s): ?>
<section>
    <h3>Persona <?= ancla(enlace('persona', $s['persona_id']), $s['persona_id']) ?><?php $creadoEn = $s['creada_en']; include __DIR__ . '/../_partials/espera.php'; ?></h3>
    <dl class="ficha">
        <dt>Pide</dt><dd><?= esc($solicitantes[$s['solicitante']] ?? $s['solicitante']) ?></dd>
        <dt>Motivo</dt><dd><?= esc($motivos[$s['motivo']] ?? $s['motivo']) ?></dd>
<?php include __DIR__ . '/_historial.php'; ?>
    </dl>
<?php if (($s['bloqueo']['aplicado_en'] ?? null) === null): ?>
    <?= abrir_formulario('/x/', ['exclusion' => $s['id'], 'accion' => 'bloquear']) ?>
        <p><label>Qué viste para comprobar quién pide (hasta 1000 caracteres, no una copia)<br>
        <textarea name="prueba" rows="2" cols="60" maxlength="1000" required></textarea></label></p>
        <p><button type="submit">Bloquear: ocultar mientras se resuelve</button></p>
    </form>
<?php endif; ?>
    <?= abrir_formulario('/x/', ['exclusion' => $s['id'], 'accion' => 'verificar']) ?>
        <p><label>Prueba que viste (hasta 1000 caracteres: qué documento y qué comprobaste, no una copia)<br>
        <textarea name="prueba" rows="3" cols="60" maxlength="1000" required></textarea></label></p>
        <p><button type="submit">Verificar: ocultar a la persona</button></p>
    </form>
    <?= abrir_formulario('/x/', ['exclusion' => $s['id'], 'accion' => 'rechazar']) ?>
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
    <h3>Persona <?= ancla(enlace('persona', $s['persona_id']), $s['persona_id']) ?></h3>
    <dl class="ficha">
        <dt>Pidió</dt><dd><?= esc($solicitantes[$s['solicitante']] ?? $s['solicitante']) ?> · <?= esc($motivos[$s['motivo']] ?? $s['motivo']) ?></dd>
<?php include __DIR__ . '/_historial.php'; ?>
    </dl>
    <?= abrir_formulario('/x/', ['exclusion' => $s['id'], 'accion' => 'revocar']) ?>
        <p><button type="submit">Revocar: la persona se vuelve a mostrar</button></p>
    </form>
</section>
<?php endforeach; ?>
<?php $content = ob_get_clean(); $title = 'Solicitudes de exclusión'; include __DIR__ . '/../_layout.php';
