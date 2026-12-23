<?php /* Expects $lista: rows with id, nombres, apellidos and optionally nacimiento/defuncion. */ ?>
<?= lista_de_enlaces($lista, 'Sin personas registradas.', static function (array $p): array {
    $anios = vida($p['nacimiento'] ?? null, $p['defuncion'] ?? null);

    return [ancla_persona($p), $anios === '' ? '' : "({$anios})"];
}) ?>
