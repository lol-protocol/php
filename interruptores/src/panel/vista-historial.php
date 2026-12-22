<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores\Panel;

/**
 * Los últimos cambios.
 *
 * @param list<array{ts: string, quien: string, ref: string, antes: bool, despues: bool}> $historial
 */
function vistaHistorial(array $historial): void
{
    ?>
<h2>Últimos cambios</h2>
<?php if ($historial === []): ?>
  <p class="meta">Todavía no hay cambios.</p>
<?php else: ?>
  <table>
    <thead><tr><th>Cuándo (UTC)</th><th>Quién</th><th>Interruptor</th><th>Cambio</th></tr></thead>
    <tbody>
    <?php foreach ($historial as $e): ?>
      <tr>
        <td><?= escapar((string) $e['ts']) ?></td>
        <td><?= escapar((string) $e['quien']) ?></td>
        <td><code><?= escapar((string) $e['ref']) ?></code></td>
        <td><?= $e['antes'] ? 'encendido' : 'apagado' ?> → <?= $e['despues'] ? 'encendido' : 'apagado' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
    <?php
}
