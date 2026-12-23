<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores\Panel;

use LolProtocol\Interruptores\Escenas;
use LolProtocol\Interruptores\Tiempo;

/**
 * Los cambios programados y, para quien puede cambiar, el formulario para agendar una escena.
 *
 * @param list<array<string, mixed>> $programadosLista
 */
function vistaProgramados(array $programadosLista, Escenas $escenasLista, string $csrf, bool $puedeCambiar): void
{
    ?>
<h2>Cambios programados (UTC)</h2>
<?php if ($puedeCambiar): ?>
  <form class="boton" method="post" action="index.php" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
    <input type="hidden" name="accion" value="agendar"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>">
    <select name="escena" required><?php foreach ($escenasLista->escenas() as $e): ?><option value="<?= escapar($e['id']) ?>"><?= escapar($e['nombre']) ?></option><?php endforeach; ?></select>
    <input type="datetime-local" name="cuando" required>
    <button type="submit" class="sw">Programar escena</button>
  </form>
<?php endif; ?>
<?php if ($programadosLista === []): ?>
  <p class="meta">No hay cambios programados. Se ejecutan con <code>php bin/programados.php ejecutar</code> en un cron.</p>
<?php else: ?>
  <table>
    <thead><tr><th>Cuándo (UTC)</th><th>Qué</th><th>Estado</th><th>Quién</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($programadosLista as $p): ?>
      <tr>
        <td><?= escapar(Tiempo::corto((int) $p['cuando'])) ?></td>
        <td><?= isset($p['accion']['escena']) ? 'escena ' . escapar((string) $p['accion']['escena']) : '<code>' . escapar((string) $p['accion']['ref']) . '</code> → ' . ($p['accion']['valor'] ? 'on' : 'off') ?></td>
        <td><?= escapar((string) $p['estado']) ?><?= $p['resultado'] !== '' ? ' · ' . escapar((string) $p['resultado']) : '' ?></td>
        <td><?= escapar((string) $p['creado_por']) ?></td>
        <td><?php if ($p['estado'] === 'pendiente' && $puedeCambiar): ?>
          <form class="boton" method="post" action="index.php"><input type="hidden" name="accion" value="cancelar_programado"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="id" value="<?= escapar((string) $p['id']) ?>"><button type="submit" class="sw">Cancelar</button></form>
        <?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
    <?php
}
