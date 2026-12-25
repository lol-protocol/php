<?php
/* Expects $pendientes, $esperan and $decididas (RevisionRepository: pendientes(), cuantasEsperan() and decididas()). */
$nombres = ['registro' => 'Registro', 'suceso' => 'Suceso', 'coleccion' => 'Colección', 'grupo' => 'Apellido'];
$opciones = ['publicar' => 'Publicar', 'reservar' => 'No publicar', '' => 'Decidir después'];
?>
<?php ob_start(); ?>
<h1>Textos por revisar</h1>
<?php $activa = 5; include __DIR__ . '/_nav.php'; ?>
<p>Un visitante no ve estos textos hasta que los leas y los publiques. De un registro sin publicar no ve nada; de lo demás,
solo le falta el texto. Si un texto cambia después, vuelve aquí.</p>
<p>Antes de publicar, mira que no nombre a alguien que pueda estar vivo ni a quien no se muestra, y que no diga una fecha
completa, una religión, un origen, una enfermedad o una causa de muerte.</p>
<?php if ($pendientes === []): ?>
<p class="vacio">No hay textos por revisar.</p>
<?php else: ?>
<p class="meta">Esperan <?= (int)$esperan ?><?= $esperan > count($pendientes) ? '; aquí están los primeros ' . count($pendientes) : '' ?>.</p>
<?= abrir_formulario(cuenta(5)) ?>
<?php foreach ($pendientes as $t): $clave = "{$t['tipo']}:{$t['id']}"; ?>
    <fieldset>
        <legend><?= esc($nombres[$t['tipo']]) ?> <?= (int)$t['id'] ?></legend>
        <?= campo_oculto("huella[{$clave}]", $t['huella']) ?>
        <dl class="ficha">
            <dt>Página</dt><dd><?= ancla(enlace($t['tipo'], $t['id'])) ?></dd>
<?php foreach ($t['textos'] as $etiqueta => $texto): ?>
            <dt><?= esc($etiqueta) ?></dt><dd><?= nl2br(esc($texto)) ?></dd>
<?php endforeach; ?>
        </dl>
        <p>
<?php foreach ($opciones as $valor => $etiqueta): ?>
            <label><input type="radio" name="decision[<?= esc($clave) ?>]" value="<?= $valor ?>"> <?= esc($etiqueta) ?></label>
<?php endforeach; ?>
        </p>
    </fieldset>
<?php endforeach; ?>
    <p>
        <button type="submit">Guardar lo marcado</button>
        <button type="submit" name="resto" value="publicar">Guardar y publicar los que dejé sin marcar en esta página</button>
    </p>
</form>
<?php endif; ?>
<?php if ($decididas !== []): ?>
<h2>Últimas decisiones</h2>
<?= tabla(['Texto', 'Decisión', 'Cuándo', 'Cambiarla'], $decididas, static fn(array $d): array => [
    ancla(enlace($d['tipo'], $d['id']), "{$nombres[$d['tipo']]} {$d['id']}"),
    $d['publico'] ? 'Publicado' : 'Sin publicar',
    esc(substr($d['revisado_en'], 0, 16)),
    abrir_formulario(cuenta(5), ['reabrir' => "{$d['tipo']}:{$d['id']}"])
        . '<button type="submit" aria-label="' . esc("Volver a revisar: {$nombres[$d['tipo']]} {$d['id']}") . '">Volver a revisar</button></form>',
], '') ?>
<?php endif; ?>
<?php $content = ob_get_clean(); $title = 'Textos por revisar'; include __DIR__ . '/../_layout.php';
