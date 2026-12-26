<?php

use App\Repositories\Cartera\CarteraAbierta;
use App\Repositories\Cartera\CobranzaRepository;

/** @var list<array{tipo: string, texto: string}> $avisos */
/** @var string $alcance */
/** @var string $orden */
/** @var array{clientes: int, saldo_usd: float, vencido_usd: float} $resumen */
/** @var array $clientes */
/** @var int $totalClientes */
/** @var int $totalPaginas */
/** @var int $pagina */
/** @var array{ultima: ?DateTimeImmutable, fuente: ?string, pendientes: list<string>} $tasas */

// El color de cada tramo es el de las insignias de estado: verde al dia, ambar hasta 30
// dias, naranja hasta 60 y rojo mas alla.
$claseDelTramo = ['Al día' => 'pagada', '1-30 días' => 'pendiente', '31-60 días' => 'parcial', '61+ días' => 'vencida'];
?>

<h1>Cobranza</h1>
<p class="subtitulo">Quién debe, cuánto y desde cuándo: la cartera pendiente del Dashboard, cliente por cliente.</p>
<?php include __DIR__ . '/../_tasas_de_cambio.php'; ?>

<form class="filtros" method="get">
    <input type="hidden" name="page" value="cobranza">
    <label for="alcance">Mostrar</label>
    <select name="alcance" id="alcance">
        <?= opciones(CobranzaRepository::ALCANCES, $alcance) ?>
    </select>
    <label for="orden">Ordenar por</label>
    <select name="orden" id="orden">
        <?= opciones(CobranzaRepository::ORDENES, $orden) ?>
    </select>
    <button type="submit">Aplicar</button>
</form>
<?php include __DIR__ . '/../_avisos.php'; ?>

<div class="grid grid-kpis">
    <?= tarjeta_kpi('Saldo abierto (USD)', dinero_usd($resumen['saldo_usd']), 'La cartera pendiente, a la tasa de hoy') ?>
    <?= tarjeta_kpi(
        'Ya vencido (USD)',
        dinero_usd($resumen['vencido_usd']),
        $resumen['vencido_usd'] > 0 ? 'Boletas con el vencimiento ya pasado' : 'Nada vencido',
        alerta: $resumen['vencido_usd'] > 0
    ) ?>
    <?= tarjeta_kpi('Clientes con saldo', $resumen['clientes']) ?>
</div>

<div class="panel">
    <h2><?= e(CobranzaRepository::ALCANCES[$alcance]) ?> (<?= $totalClientes ?>)</h2>
    <?= enlace_csv('cobranza-csv', 'todas las filas con estos filtros, no solo esta página') ?>
    <div class="table-wrap" tabindex="0">
        <table>
            <thead>
            <tr><th scope="col">Cliente</th><th scope="col">Email</th><th scope="col">País</th><th scope="col" class="num">Boletas</th><th scope="col" class="num">Saldo</th><th scope="col" class="num">Vencido</th><th scope="col">Más vencida</th><th scope="col"><span class="solo-lectores">Acciones</span></th></tr>
            </thead>
            <tbody>
            <?php foreach ($clientes as $c): ?>
                <?php
                $dias = (int) $c['dias_mayor_vencimiento'];
                $tramo = CarteraAbierta::tramoDeAntiguedad($dias);
                ?>
                <tr>
                    <td><?= enlace_a_cliente($c['cliente_id'], $c['nombre']) ?></td>
                    <td><?php if ($c['anonimizado_en'] === null): ?><?= enlace_de_correo($c['email']) ?><?php else: ?>—<?php endif; ?></td>
                    <td><?= e($c['pais']) ?> · <?= e($c['ciudad']) ?></td>
                    <td class="num"><?= (int) $c['boletas'] ?></td>
                    <td class="num"><?= dinero_usd((float) $c['saldo_usd']) ?></td>
                    <td class="num"><?= (float) $c['vencido_usd'] > 0 ? dinero_usd((float) $c['vencido_usd']) : '—' ?></td>
                    <td>
                        <span class="badge <?= $claseDelTramo[$tramo] ?? 'pendiente' ?>"><?= $dias > 0 ? $dias . ' ' . ($dias === 1 ? 'día' : 'días') : 'Al día' ?></span>
                    </td>
                    <td class="acciones">
                        <?php if ($c['anonimizado_en'] === null): ?>
                            <a href="?page=pago-nuevo&amp;cliente_id=<?= (int) $c['cliente_id'] ?>">+ Registrar pago</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?= fila_vacia($clientes, 8, $alcance === 'vencidos' ? 'Ningún cliente tiene saldo vencido.' : 'Ningún cliente tiene saldo abierto.') ?>
            </tbody>
        </table>
    </div>
    <?php include __DIR__ . '/../_paginacion.php'; ?>
</div>
