<?php

/** @var array $clientes */
/** @var int $totalClientes */
/** @var int $totalPaginas */
/** @var int $pagina */
/** @var string $busqueda */
?>

<h1>Clientes</h1>
<p class="subtitulo">Buscá un cliente por nombre o email para ver su ficha.</p>

<form class="filtros" method="get">
    <input type="hidden" name="page" value="clientes">
    <label for="q">Buscar</label>
    <input type="search" name="q" id="q" placeholder="Nombre o email..." value="<?= e($busqueda) ?>">
    <button type="submit">Buscar</button>
    <a href="?page=cliente-nuevo" class="a-la-derecha">+ Nuevo cliente</a>
</form>

<div class="panel">
    <h2>Resultado (<?= $totalClientes ?>)</h2>
    <div class="table-wrap" tabindex="0">
        <table>
            <thead>
            <tr><th scope="col">Nombre</th><th scope="col">Email</th><th scope="col">País</th><th scope="col">Segmento</th><th scope="col">Cliente desde</th></tr>
            </thead>
            <tbody>
            <?php foreach ($clientes as $c): ?>
                <tr>
                    <td><?= enlace_a_cliente($c['id'], $c['nombre']) ?></td>
                    <td><?= e($c['email']) ?></td>
                    <td><?= e($c['pais_nombre']) ?></td>
                    <td><?= e($c['segmento']) ?></td>
                    <td><?= e($c['fecha_alta']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?= fila_vacia($clientes, 5, 'No se encontraron clientes.') ?>
            </tbody>
        </table>
    </div>
    <?php include __DIR__ . '/../_paginacion.php'; ?>
</div>
