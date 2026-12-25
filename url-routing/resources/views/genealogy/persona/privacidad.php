<?php
/* Expects $persona (the owner's view), $marca (personas.viva: true, false or null) and $comoLaVe (the visitor's view of the same persona). */
$descripcion = match ($marca) {
    true => 'Marcada como viva',
    false => 'Marcada como fallecida',
    default => 'Sin marca: se decide por las fechas',
};
$seleccion = $marca === true ? 'si' : ($marca === false ? 'no' : 'deducir');
?>
<?php ob_start(); $activa = 5; include __DIR__ . '/_cabecera.php'; ?>
<p>Una persona viva es privada: quien no es el propietario solo ve «<?= esc(\App\Support\Privacidad::NOMBRE_OCULTO) ?>». Por omisión se
decide por las fechas (nacida hace menos de <?= (int)\App\Support\Privacidad::ANIOS_VIVA ?> años y sin defunción propia); aquí
puedes corregirlo cuando las fechas no lo dicen. Tampoco se muestra quien murió hace menos de
<?= (int)\App\Support\Privacidad::ANIOS_DEFUNCION ?> años, ni quien no tiene ninguna fecha, salvo que un suceso antiguo suyo o de un descendiente pruebe que lo es: aparece como «<?= esc(\App\Support\Privacidad::NOMBRE_PRIVADO) ?>».</p>
<dl class="ficha">
    <dt>Marca actual</dt><dd><?= esc($descripcion) ?></dd>
    <dt>Lo que ve un visitante</dt>
    <dd><?php if ($comoLaVe !== null && $comoLaVe['oculta']): ?>
        Solo «<?= esc($comoLaVe['nombres']) ?>»: ninguno de sus datos.
    <?php else: ?>
        Su ficha completa.
    <?php endif; ?></dd>
</dl>
<?= abrir_formulario(accion('persona', $persona['id'], 5)) ?>
    <fieldset>
        <legend>¿Vive esta persona?</legend>
        <p><label><input type="radio" name="viva" value="si"<?= $seleccion === 'si' ? ' checked' : '' ?>>
            Vive. Se oculta aunque tenga una defunción registrada o haya nacido hace más de <?= (int)\App\Support\Privacidad::ANIOS_VIVA ?> años.</label></p>
        <p><label><input type="radio" name="viva" value="no"<?= $seleccion === 'no' ? ' checked' : '' ?>>
            Falleció. Se muestra si murió hace <?= (int)\App\Support\Privacidad::ANIOS_DEFUNCION ?> años o más; si no consta cuándo, solo si sus fechas o las de un descendiente son de hace <?= (int)\App\Support\Privacidad::ANIOS_VIVA ?> años o más.</label></p>
        <p><label><input type="radio" name="viva" value="deducir"<?= $seleccion === 'deducir' ? ' checked' : '' ?>>
            Deducirlo de las fechas.</label></p>
    </fieldset>
    <p class="meta">Una persona que no está en ninguna colección pública se oculta de todos modos, sea cual sea la marca.</p>
    <button type="submit">Guardar</button>
</form>
<?php $content = ob_get_clean(); $title = 'Privacidad · ' . $nombreCompleto; include __DIR__ . '/../_layout.php';
