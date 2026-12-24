<?php use App\Support\Dominio\Etiquetas; ob_start(); $activa = 2; include __DIR__ . '/_cabecera.php'; ?>
<?php if ($atributos === []): ?>
<p class="vacio">Sin atributos registrados.</p>
<?php else: ?>
<?php $porTipo = []; foreach ($atributos as $a) { $porTipo[$a['tipo']][] = $a; } ?>
<dl class="ficha">
<?php foreach ($porTipo as $tipoAtributo => $lista): ?>
    <dt><?= esc(Etiquetas::atributo($tipoAtributo)) ?></dt>
    <dd><?php foreach ($lista as $i => $a): ?><?= $i > 0 ? ', ' : '' ?><?= muestra_de_color($a) ?><?= ancla(enlace('atributo', $a['id']), $a['nombre']) ?><?php endforeach; ?></dd>
<?php endforeach; ?>
</dl>
<?php endif; ?>
<?php $content = ob_get_clean(); $title = 'Atributos · ' . $producto['nombre']; include __DIR__ . '/../_layout.php';
