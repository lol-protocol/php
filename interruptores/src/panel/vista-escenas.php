<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores\Panel;

use LolProtocol\Interruptores\Escenas;

/** Las escenas, con su botón de aplicar y el de deshacer la última. */
function vistaEscenas(Escenas $escenasLista, string $csrf, bool $puedeCambiar): void
{
    $ultimaEscena = $escenasLista->ultima();
    ?>
<h2>Escenas</h2>
<?php foreach ($escenasLista->escenas() as $e): ?>
  <div class="canal">
    <div class="fila" style="grid-template-columns:1fr auto">
      <div>
        <div class="nombre"><?= escapar($e['nombre']) ?></div>
        <div class="meta"><?= escapar($e['descripcion']) ?> · <?= count($escenasLista->cambios($e['id'])) ?> interruptores</div>
      </div>
      <form class="boton" method="post" action="index.php">
        <input type="hidden" name="accion" value="escena"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="escena" value="<?= escapar($e['id']) ?>">
        <?php if ($e['confirmar']): ?><label class="meta"><input type="checkbox" name="confirmo" value="1"> Confirmo</label><?php endif; ?>
        <button type="submit" class="sw"<?= $puedeCambiar ? '' : ' disabled title="Solo lectura"' ?>>Aplicar</button>
      </form>
    </div>
  </div>
<?php endforeach; ?>
<?php if ($ultimaEscena !== null): ?>
  <p class="meta">Última escena: «<?= escapar((string) $ultimaEscena['escena']) ?>» por <?= escapar((string) $ultimaEscena['quien']) ?> (<?= escapar((string) $ultimaEscena['ts']) ?>).</p>
  <form class="boton" method="post" action="index.php"><input type="hidden" name="accion" value="deshacer"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><button type="submit" class="sw"<?= $puedeCambiar ? '' : ' disabled' ?>>Deshacer la última escena</button></form>
<?php endif; ?>
    <?php
}
