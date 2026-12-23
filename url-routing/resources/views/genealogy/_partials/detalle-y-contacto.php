<?php
/* The free text and the e-mail of a public form (see FormularioPublico), each with its error. Expects $preguntaDetalle and
 * $preguntaContacto (plain text), $errores (field => message) and $valores (what was sent, to fill the form again). */
use App\Support\Web\FormularioPublico;
?>
    <p><label for="detalle"><?= esc($preguntaDetalle) ?></label><br>
        <textarea id="detalle" name="detalle" rows="6" cols="60" maxlength="<?= FormularioPublico::MAX_DETALLE ?>" required<?= error_descrito_en($errores, 'detalle') ?>><?= esc($valores['detalle'] ?? '') ?></textarea></p>
    <?= error_de_campo($errores, 'detalle') ?>
    <p><label for="contacto"><?= esc($preguntaContacto) ?></label><br>
        <input id="contacto" type="email" name="contacto" maxlength="<?= FormularioPublico::MAX_CONTACTO ?>" required value="<?= esc($valores['contacto'] ?? '') ?>"<?= error_descrito_en($errores, 'contacto') ?>></p>
    <?= error_de_campo($errores, 'contacto') ?>
