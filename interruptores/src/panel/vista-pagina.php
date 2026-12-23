<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores\Panel;

/** La página completa: cabecera, funciones, escenas, cambios programados e historial. */
function vistaPagina(Contexto $contexto, string $aviso): void
{
    $interruptores = $contexto->interruptores();
    $interruptores->congelar(); // el panel calcula las dependencias de cada botón: una sola lectura del estado
    $propios = $interruptores->interruptores();
    $csrf = tokenCsrf();
    $puedeCambiar = ($_SESSION['rol'] ?? '') === 'editor';
    $encendidos = count(array_filter($propios));
    $total = count($propios);
    ?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Interruptores</title>
<?php vistaEstilos(); ?>
</head>
<body>
<header>
  <h1>Interruptores</h1>
  <span class="resumen"><?= $encendidos ?> de <?= $total ?> encendidos (funciones y opciones)</span>
  <span class="quien"><?= escapar((string) $_SESSION['usuario']) ?> · <?= escapar((string) $_SESSION['rol']) ?></span>
  <form method="post" action="index.php"><input type="hidden" name="accion" value="salir"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><button type="submit">Salir</button></form>
</header>
<main>
<?php if ($aviso !== ''): ?><p class="aviso"><?= escapar($aviso) ?></p><?php endif; ?>
<main>
<?php if ($aviso !== ''): ?><p class="aviso"><?= escapar($aviso) ?></p><?php endif; ?>

<?php
    vistaFunciones($interruptores, $propios, $csrf, $puedeCambiar);
    $escenas = $contexto->escenas($interruptores);
    vistaEscenas($escenas, $csrf, $puedeCambiar);
    vistaProgramados($contexto->programados()->listar(), $escenas, $csrf, $puedeCambiar);
    vistaHistorial($interruptores->historial(20));
?>
</main>
</body>
</html>
    <?php
}
