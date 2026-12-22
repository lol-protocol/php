<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores\Panel;

/** La página de entrada (usuario y clave). */
function vistaEntrar(string $aviso): void
{
    ?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Interruptores · entrar</title>
<style>
body{margin:0;min-height:100vh;display:grid;place-items:center;background:#15110e;color:#f3ead8;font:16px system-ui,sans-serif}
form{background:#221b16;padding:2rem;border-radius:12px;display:grid;gap:.8rem;min-width:260px}
input,button{font:inherit;padding:.6rem;border-radius:8px;border:1px solid #4a3d32;background:#15110e;color:inherit}
button{background:#d9a441;color:#15110e;font-weight:600;cursor:pointer}
.aviso{color:#ff9d7a}
</style>
</head>
<body>
<form method="post" action="index.php">
  <h1 style="margin:0;font-size:1.2rem">Interruptores</h1>
  <?php if ($aviso !== ''): ?><p class="aviso"><?= escapar($aviso) ?></p><?php endif; ?>
  <input type="text" name="usuario" placeholder="Usuario" autocomplete="username" required autofocus>
  <input type="password" name="clave" placeholder="Clave" autocomplete="current-password" required>
  <input type="hidden" name="accion" value="entrar">
  <button type="submit">Entrar</button>
</form>
</body>
</html>
    <?php
}
