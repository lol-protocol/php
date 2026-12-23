<?php
/* The form that closes a request of a queue: a note and one button per decision. Expects $seccion (the page's code in the
 * account area), $campo and $numero (the field that carries the request, and its number), $notaHtml (what the note is
 * for, already HTML) and $decisiones (value => label). */
?>
    <form action="<?= esc(cuenta($seccion)) ?>" method="post">
        <?= campo_csrf() ?>
        <?= campo_oculto($campo, $numero) ?>
        <p><label><?= $notaHtml ?><br><textarea name="nota" rows="2" cols="60" maxlength="2000"></textarea></label></p>
        <p>
<?php foreach ($decisiones as $clave => $etiqueta): ?>
            <button type="submit" name="decision" value="<?= esc($clave) ?>"><?= esc($etiqueta) ?></button>
<?php endforeach; ?>
        </p>
    </form>
