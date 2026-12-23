<?php
/* What a request of a queue brought: its text and who to answer (the e-mail masked, and whole in one click), or when they
 * were erased. Expects $fila (depurado_en, detalle, contacto and, if the filter runs on it, marcas) and $seBorro (what was
 * erased, for the reader). */
use App\Repositories\Genealogy\RetiroRepository;
?>
<?php if (!empty($fila['depurado_en'])): ?>
        <dt>Datos personales</dt><dd>Borrados el <?= esc(substr((string)$fila['depurado_en'], 0, 10)) ?> (<?= esc($seBorro) ?>).</dd>
<?php else: ?>
        <dt>Detalle</dt><dd><?= nl2br(esc($fila['detalle'])) ?></dd>
<?php if (!empty($fila['marcas'])): ?>
        <dt>El filtro encontró</dt><dd>⚠ <?= esc($fila['marcas']) ?></dd>
<?php endif; ?>
        <dt>Responder a</dt><dd><?= esc(RetiroRepository::enmascarar($fila['contacto'])) ?>
            <details><summary>Mostrar el correo completo</summary><?= esc($fila['contacto']) ?></details></dd>
<?php endif; ?>
