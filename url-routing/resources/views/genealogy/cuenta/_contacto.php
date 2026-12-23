<?php
/* Who to answer: the e-mail masked, and whole in one click (RetiroRepository::enmascarar()). Expects $contacto. */
use App\Repositories\Genealogy\RetiroRepository;
?>
        <dt>Responder a</dt><dd><?= esc(RetiroRepository::enmascarar($contacto)) ?>
            <details><summary>Mostrar el correo completo</summary><?= esc($contacto) ?></details></dd>
