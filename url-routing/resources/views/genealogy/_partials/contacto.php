<?php
/* The e-mail of a public form (see FormularioPublico), with its error. Expects $preguntaContacto (plain text), $errores
 * (field => message) and $valores (what was sent, to fill the form again). */
use App\Support\Web\FormularioPublico;
?>
    <p><label for="contacto"><?= esc($preguntaContacto) ?></label><br>
        <input id="contacto" type="email" name="contacto" maxlength="<?= FormularioPublico::MAX_CONTACTO ?>" required value="<?= esc($valores['contacto'] ?? '') ?>"<?= error_descrito_en($errores, 'contacto') ?>></p>
    <?= error_de_campo($errores, 'contacto') ?>
