<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores\Panel;

use LolProtocol\Interruptores\Interruptores;

/**
 * Las funciones de cada plataforma, con sus opciones y sus botones.
 *
 * @param array<string, bool> $propios el interruptor propio de cada ref
 */
function vistaFunciones(Interruptores $interruptores, array $propios, string $csrf, bool $puedeCambiar): void
{
    $porPlataforma = [];
    foreach ($interruptores->catalogo() as $id => $f) {
        $porPlataforma[$f['plataforma']][$id] = $f;
    }
    ?>
<?php foreach ($interruptores->plataformas() as $clave => $titulo): ?>
  <?php if (empty($porPlataforma[$clave])) { continue; } ?>
  <h2><?= escapar($titulo) ?></h2>
  <?php foreach ($porPlataforma[$clave] as $id => $f): ?>
    <?php $on = $propios[$id]; ?>
    <div class="canal <?= $on ? 'on' : '' ?>">
      <div class="fila">
        <span class="led" aria-hidden="true"></span>
        <div>
          <div class="nombre"><?= escapar($f['nombre']) ?></div>
          <div class="meta"><code><?= escapar($id) ?></code> · <?= escapar($f['tipo']) ?><?= $f['opciones'] !== [] ? ' · ' . count($f['opciones']) . ' opciones' : '' ?><?= $f['al_apagar'] !== 'ocultar' ? ' · al apagar: no disponible' : '' ?><?= $f['supuesto'] ? ' · supuesto' : '' ?></div>
        </div>
        <div><?= boton($interruptores, $propios, $id, $csrf, $puedeCambiar) ?></div>
      </div>
      <?php if ($f['opciones'] !== []): ?>
        <div class="opciones">
          <?php foreach ($f['opciones'] as $op): ?>
            <?php $ref = $id . ':' . $op['id']; $efectiva = $interruptores->activo($ref); ?>
            <div class="opcion <?= $efectiva ? '' : 'inactiva' ?>">
              <div>
                <span class="nombre" style="font-weight:500"><?= escapar($op['nombre']) ?></span>
                <span class="meta"><code><?= escapar($ref) ?></code><?= $efectiva ? '' : ' · inactiva ahora' ?></span>
              </div>
              <div><?= boton($interruptores, $propios, $ref, $csrf, $puedeCambiar) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
<?php endforeach; ?>
    <?php
}
