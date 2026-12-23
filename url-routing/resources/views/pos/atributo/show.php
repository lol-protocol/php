<?php use App\Support\Dominio\Etiquetas; ob_start(); ?>
<h1><?= muestra_de_color($atributo) ?><?= esc($atributo['nombre']) ?></h1>
<p class="sub"><?= esc(Etiquetas::atributo($atributo['tipo'])) ?></p>
<p><a href="<?= esc(accion('atributo', $atributo['id'], 1)) ?>">Ver productos con este <?= esc(mb_strtolower(Etiquetas::atributo($atributo['tipo']))) ?> →</a></p>
<?php $content = ob_get_clean(); $title = $atributo['nombre']; include __DIR__ . '/../_layout.php';
