<?php
/* Expects $solicitudes (SolicitudRepository::todas()). */
use App\Repositories\Genealogy\EntregaRepository;
use App\Repositories\Genealogy\RectificacionRepository;
use App\Repositories\Genealogy\SolicitudRepository;

$estados = ['pendiente' => 'Pendiente', 'atendida' => 'Atendida', 'rechazada' => 'Rechazada'];
$decisiones = ['atender' => 'Marcar como atendida', 'rechazar' => 'Rechazar'];
?>
<?php ob_start(); ?>
<h1>Solicitudes de datos</h1>
<?php $activa = 4; include __DIR__ . '/_nav.php'; ?>
<p>Lo que pidieron desde el enlace «Pedir ver, corregir o borrar mis datos» del pie de la página de una persona. <strong>Recibir una
solicitud no entrega, cambia ni borra nada.</strong> Antes de contestar, comprueba quién pide (<code>docs/SOLICITUDES.md</code>);
cerrarla aquí solo la marca. Lo demás se hace con <code>bin/persona.php</code>.</p>
<?php if ($solicitudes === []): ?>
<p class="vacio">No hay solicitudes.</p>
<?php endif; ?>
<?php
$cerradas = count(array_filter($solicitudes, static fn(array $s): bool => $s['estado'] !== 'pendiente'));
if ($cerradas >= SolicitudRepository::CERRADAS_VISIBLES): ?>
<p class="meta">Se muestran las <?= SolicitudRepository::CERRADAS_VISIBLES ?> solicitudes cerradas más recientes; las pendientes salen todas.</p>
<?php endif; ?>
<?php foreach ($solicitudes as $s): ?>
<section>
<?php $que = 'Solicitud'; $fila = $s; include __DIR__ . '/_encabezado.php'; ?>
    <dl class="ficha">
        <dt>Persona</dt><dd><?= ancla(enlace('persona', $s['persona_id'])) ?></dd>
        <dt>Pide</dt><dd><?= esc(SolicitudRepository::DERECHOS[$s['derecho']] ?? $s['derecho']) ?></dd>
<?php $seBorro = 'el correo, lo que escribió quien pidió y tu nota'; include __DIR__ . '/_lo-enviado.php'; ?>
<?php if ($s['estado'] === 'pendiente'): ?>
        <dt>Para contestar</dt><dd><code>php bin/persona.php resumen <?= esc($s['persona_id']) ?></code> (borrador del resumen) ·
            <code>php bin/persona.php acceso <?= esc($s['persona_id']) ?></code></dd>
<?php else: ?>
        <dt>Cerrada</dt><dd><?= esc(substr((string)$s['cerrada_en'], 0, 16)) ?><?= !empty($s['nota']) ? ' · ' . esc($s['nota']) : '' ?></dd>
<?php endif; ?>
    </dl>
<?php if ($s['estado'] === 'pendiente'): ?>
    <details>
        <summary>Crear una entrega con clave (después de comprobar quién pide)</summary>
        <?= abrir_formulario(cuenta(4), ['accion' => 'entrega', 'solicitud' => $s['id']]) ?>
            <p><label>Vigencia en días (1 a 90)<br><input type="number" name="dias" value="<?= esc(EntregaRepository::VIGENCIA_DIAS) ?>" min="1" max="90" required></label></p>
            <p>El enlace y la clave se muestran <strong>una sola vez</strong>.</p>
            <p><button type="submit">Crear la entrega</button></p>
        </form>
    </details>
    <details>
        <summary>Simular una corrección (no cambia nada)</summary>
        <?= abrir_formulario(cuenta(4), ['accion' => 'simular', 'solicitud' => $s['id']]) ?>
            <p><label>Campo<br><select name="campo">
<?php foreach (array_keys(RectificacionRepository::CAMPOS) as $campo): ?>
                <option value="<?= esc($campo) ?>"><?= esc($campo) ?></option>
<?php endforeach; ?>
            </select></label></p>
            <p><label>Valor nuevo<br><input type="text" name="valor" size="40" maxlength="2000" required></label></p>
            <p><label>Número del suceso (solo para los campos de <code>sucesos</code>)<br><input type="text" name="suceso" size="12" inputmode="numeric" pattern="[0-9]*"></label></p>
            <p><button type="submit">Simular</button> Hacerla de verdad es <code>bin/persona.php rectificar … --confirmar</code>.</p>
        </form>
    </details>
<?php
$seccion = 4;
$campo = 'solicitud';
$numero = $s['id'];
$notaHtml = 'Nota (para tus registros: qué hiciste, <strong>no</strong> los datos)';
include __DIR__ . '/_decision.php';
?>
<?php endif; ?>
</section>
<?php endforeach; ?>
<?php $content = ob_get_clean(); $title = 'Solicitudes de datos'; include __DIR__ . '/../_layout.php';
