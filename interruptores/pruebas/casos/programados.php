<?php

declare(strict_types=1);

// Cambios programados (la carga pruebas/ejecutar.php: comparte sus variables y funciones).

use LolProtocol\Interruptores\Escenas;
use LolProtocol\Interruptores\Programados;


@unlink($estado);
$ahoraP = 3000000;
$relojP = function () use (&$ahoraP): int {
    return $ahoraP;
};
$i = $nuevo();
$esc = new Escenas($raiz . '/escenas.json', $i, $ultima);
$prog = new Programados($tmp . '/programados.json', $relojP);
comprobar('no se programa en el pasado', lanza(fn () => $prog->agendar($ahoraP - 1, ['escena' => 'silencio'], 'ana'), \InvalidArgumentException::class));
comprobar('no se programa con más de un año de adelanto', lanza(fn () => $prog->agendar($ahoraP + Programados::MAX_ADELANTO_SEGUNDOS + 1, ['escena' => 'silencio'], 'ana'), \InvalidArgumentException::class));
comprobar('hay que dar una escena o una ref con su valor', lanza(fn () => $prog->agendar($ahoraP + 60, ['x' => 1], 'ana'), \InvalidArgumentException::class));
$idEscena = $prog->agendar($ahoraP + 60, ['escena' => 'silencio'], 'ana');
$idRef = $prog->agendar($ahoraP + 120, ['ref' => 'gen.pagos', 'valor' => false], 'ana');
$idMalo = $prog->agendar($ahoraP + 180, ['ref' => 'gen.privacidad', 'valor' => false], 'ana');
$idCancelado = $prog->agendar($ahoraP + 240, ['ref' => 'gen.exportar', 'valor' => false], 'ana');
$prog->cancelar($idCancelado);
$listaP = $prog->listar();
comprobar('listar trae los pendientes primero', $listaP[0]['estado'] === 'pendiente' && end($listaP)['estado'] === 'cancelado');
comprobar('antes de la hora no se ejecuta nada', $prog->ejecutarVencidos($i, $esc) === [] && $i->activo('gen.pagos'));
$ahoraP += 125;
$hechos = $prog->ejecutarVencidos($i, $esc);
comprobar('pasada la hora se ejecutan los vencidos, en orden', array_column($hechos, 'id') === [$idEscena, $idRef] && !$i->activo('gen.pagos') && !$i->activo('gen.marketing'));
comprobar('lo ejecutado queda anotado como programado', $i->historial(1)[0]['quien'] === 'programado:ana');
comprobar('lo ya ejecutado no se repite', $prog->ejecutarVencidos($i, $esc) === []);
$ahoraP += 60;
$hechos = $prog->ejecutarVencidos($i, $esc);
comprobar('un cambio que ya no es válido queda en error, con el motivo, y no cambia nada',
    count($hechos) === 1 && $hechos[0]['estado'] === 'error' && str_contains($hechos[0]['resultado'], 'necesita') && $i->activo('gen.privacidad'));
comprobar('un cancelado no se ejecuta ni se puede cancelar de nuevo', $i->activo('gen.exportar') && lanza(fn () => $prog->cancelar($idCancelado), \RuntimeException::class));
comprobar('cancelar un cambio que no existe lanza error', lanza(fn () => $prog->cancelar('zzzz'), \RuntimeException::class));
comprobar('lo ya hecho no se cancela', lanza(fn () => $prog->cancelar($idEscena), \RuntimeException::class));

// bin/programados.php: una fecha sin zona cuenta como UTC aunque el servidor use otra zona.
$varProg = $tmp . '/prog-cli';
$diaProg = gmdate('Y-m-d', time() + 30 * 86400);
mkdir($varProg);
$cli = 'INTERRUPTORES_VAR=' . escapeshellarg($varProg) . ' ' . escapeshellarg(PHP_BINARY) . ' -d date.timezone=America/Bogota '
    . escapeshellarg($raiz . '/bin/programados.php');
exec($cli . ' agendar ' . $diaProg . 'T03:00:00 ref gen.pagos off 2>&1', $salidaCli, $codigoCli);
comprobar('agendar sin zona programa esa hora en UTC, no en la zona del servidor',
    $codigoCli === 0 && str_contains(implode("\n", $salidaCli), 'para ' . $diaProg . 'T03:00:00Z'), implode(' ', $salidaCli));
exec($cli . ' agendar ' . $diaProg . 'T03:00:00-05:00 ref gen.pagos off 2>&1', $salidaCli2, $codigoCli2);
comprobar('agendar con zona explícita la respeta', $codigoCli2 === 0 && str_contains(implode("\n", $salidaCli2), 'para ' . $diaProg . 'T08:00:00Z'), implode(' ', $salidaCli2));
exec($cli . ' agendar mañana-no ref gen.pagos off 2>&1', $salidaCli3, $codigoCli3);
comprobar('agendar con una fecha ilegible sale con el uso (2)', $codigoCli3 === 2);
foreach (glob($varProg . '/*') ?: [] as $archivo) {
    @unlink($archivo);
}
@rmdir($varProg);
