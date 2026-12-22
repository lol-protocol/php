<header<?= $atributoMarco ?>>
    <div class="barra">
        <a class="marca" href="/"><?= esc($sitio) ?></a>
        <form action="/" method="get" role="search">
            <select name="t" aria-label="<?= et('layout.tipo') ?>">
<?php foreach ($tiposBusqueda as $digitos => $etiqueta): ?>
                <option value="<?= esc($digitos) ?>"<?= (string)$digitos === $tActual ? ' selected' : '' ?>><?= esc($etiqueta) ?></option>
<?php endforeach; ?>
            </select>
            <input type="search" name="q" value="<?= esc($qActual) ?>" placeholder="<?= et('layout.buscar_ph') ?>" aria-label="<?= et('layout.buscar') ?>">
            <button type="submit"><?= et('layout.buscar') ?></button>
        </form>
<?php foreach ($navExtra ?? [] as $enlace): ?>
        <a href="<?= esc($enlace['href']) ?>"><?= esc($enlace['label']) ?></a>
<?php endforeach; ?>
        <a href="<?= esc(cuenta()) ?>"><?= et('layout.mi_cuenta') ?></a>
    </div>
</header>
