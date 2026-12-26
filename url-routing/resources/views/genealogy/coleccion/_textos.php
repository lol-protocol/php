<?php /* The form with the name and the description. Expects $coleccion, $valores (nombre and descripcion, to fill it), $errores (field => message), $porConfirmar (the name has to be confirmed), $maxNombre and $maxDescripcion. */ ?>
<h2>Nombre y descripción</h2>
<?= abrir_formulario(accion('coleccion', $coleccion['id'], 2)) ?>
    <p><label for="nombre">Nombre</label><br>
        <input type="text" id="nombre" name="nombre" size="60" maxlength="<?= (int)$maxNombre ?>" required value="<?= esc($valores['nombre']) ?>"<?= error_descrito_en($errores, 'nombre') ?>></p>
    <?= error_de_campo($errores, 'nombre') ?>
<?php if ($porConfirmar): ?>
    <p><?= casilla('nombre_leido', $valores['nombre'], 'Lo leí y se puede mostrar así') ?></p>
<?php endif; ?>
    <p><label for="descripcion">Descripción (opcional)</label><br>
        <textarea id="descripcion" name="descripcion" rows="4" cols="60" maxlength="<?= (int)$maxDescripcion ?>"<?= error_descrito_en($errores, 'descripcion') ?>><?= esc($valores['descripcion']) ?></textarea></p>
    <?= error_de_campo($errores, 'descripcion') ?>
    <p class="meta">Si cambias la descripción, un visitante no la leerá hasta que la publiques en <?= ancla(cuenta(5), 'Textos por revisar') ?>. El nombre se ve enseguida.</p>
    <button type="submit">Guardar nombre y descripción</button>
</form>
