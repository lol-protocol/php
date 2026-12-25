<?php
/* Expects $id, $errores (field => message) and $valores (what was sent, to fill the form again). Says nothing of who the persona is. */
$solicitantes = ['persona' => 'Soy la propia persona', 'familiar_fallecido' => 'Soy un familiar hasta el segundo grado o un heredero (la persona falleció)', 'apoderado' => 'Soy su apoderado'];
include __DIR__ . '/../_partials/exclusion-etiquetas.php';
$meses = \App\Repositories\Genealogy\SolicitudRepository::mesesDeConservacion();
?>
<?php ob_start(); ?>
<h1>Pedir no ser mostrada</h1>
<p>Esta solicitud pide que una persona deje de mostrarse en el sitio. Puede hacerla la propia persona, su
    apoderado o, si falleció, un familiar hasta el segundo grado (cónyuge, hijos, padres, hermanos, abuelos o nietos) o
    cualquier heredero. <strong>Enviarla no oculta nada por sí sola:</strong> una persona la revisa y,
    solo si la verifica, la persona deja de mostrarse.</p>
<?= abrir_formulario('/q/' . $id . '/') ?>
    <?= campo_opciones('solicitante', 'Quién pide', $solicitantes, $valores, $errores) ?>
    <?= campo_opciones('motivo', 'Motivo', $etiquetas['motivos'], $valores, $errores) ?>
    <p><label><input type="checkbox" name="bloqueo" value="1"<?= ($valores['bloqueo'] ?? '') === '1' ? ' checked' : '' ?>>
        Pido que no se muestre mientras se resuelve (bloqueo temporal)</label><br>
        <span class="meta">Te responderemos en dos días hábiles. Para aplicarlo hay que comprobar antes quién eres.</span></p>
    <?= campo_trampa('No llenes este campo') ?>
<?php $preguntaContacto = 'Tu correo, para responderte'; include __DIR__ . '/../_partials/contacto.php'; ?>
    <p class="meta">Guardamos tu correo solo para responder a esta solicitud, y lo borramos <?= $meses === 1 ? '1 mes' : "{$meses} meses" ?> después de decidirla. No mandes
        documentos por aquí: si hace falta comprobar algo, te escribiremos.</p>
    <button type="submit">Enviar la solicitud</button>
</form>
<?php $content = ob_get_clean(); $title = 'Pedir no ser mostrada'; $noindex = true; include __DIR__ . '/../_layout.php';
