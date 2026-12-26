<?php /* A form to tick personas and add them to the collection or remove them. Expects $coleccion, $lista (rows with id, nombres, apellidos and optionally nacimiento/defuncion), $cambio ("agregar" | "quitar"), $boton and $vacio. */ ?>
<?php if ($lista !== []): ?>
<?= abrir_formulario(accion('coleccion', $coleccion['id'], 2), ['cambio' => $cambio]) ?>
<?php endif; ?>
<?= lista_de_enlaces($lista, $vacio, static function (array $p): array {
    $anios = vida($p['nacimiento'] ?? null, $p['defuncion'] ?? null);

    return [casilla('personas[]', $p['id'], nombre_completo($p)) . ' ' . ancla(enlace('persona', $p['id']), $p['id']), $anios === '' ? '' : "({$anios})"];
}) ?>
<?php if ($lista !== []): ?>
    <button type="submit"><?= esc($boton) ?></button>
</form>
<?php endif; ?>
