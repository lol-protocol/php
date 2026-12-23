<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores\Panel;

use LolProtocol\Interruptores\DependenciaRota;
use LolProtocol\Interruptores\Tiempo;
use LolProtocol\Interruptores\UnknownInterruptor;

function accionCambiar(Contexto $contexto): never
{
    $ref = (string) ($_POST['ref'] ?? '');
    $encender = ($_POST['valor'] ?? '') === '1';
    try {
        $contexto->interruptores()->cambiar($ref, $encender, (string) $_SESSION['usuario']);
        volver(($encender ? 'Encendido: ' : 'Apagado: ') . $ref . '.');
    } catch (DependenciaRota | UnknownInterruptor $e) {
        volver($e->getMessage());
    } catch (\Throwable $e) {
        error_log('interruptores: ' . $e->getMessage());
        volver('No se pudo guardar. Revisa el registro del servidor.');
    }
}

/** Escenas y cambios programados: aplicar, deshacer, agendar y cancelar. */
function accionEscenas(Contexto $contexto, string $accion): never
{
    $quien = (string) $_SESSION['usuario'];
    try {
        $escenas = $contexto->escenas($contexto->interruptores());
        volver(match ($accion) {
            'escena' => mensajeEscena($escenas, (string) ($_POST['escena'] ?? ''), $quien),
            'deshacer' => mensajeDeshacer($escenas->deshacer($quien)),
            'agendar' => agendar($contexto, $escenas, $quien),
            default => cancelar($contexto),
        });
    } catch (DependenciaRota | UnknownInterruptor | \InvalidArgumentException | \RuntimeException $e) {
        volver($e->getMessage());
    }
}

function mensajeEscena(\LolProtocol\Interruptores\Escenas $escenas, string $id, string $quien): string
{
    if (($escenas->escenas()[$id]['confirmar'] ?? false) && ($_POST['confirmo'] ?? '') !== '1') {
        return 'Esta escena pide confirmación: marca la casilla «Confirmo».';
    }
    $cambiados = $escenas->aplicar($id, $quien);
    return "Escena «{$escenas->escenas()[$id]['nombre']}» aplicada: " . count($cambiados) . ' interruptor(es) cambiado(s).';
}

/** @param array{restaurados: array<string, bool>, saltados: list<string>} $resultado */
function mensajeDeshacer(array $resultado): string
{
    $saltados = count($resultado['saltados']);
    return 'Escena deshecha: ' . count($resultado['restaurados']) . ' interruptor(es) restaurado(s)'
        . ($saltados > 0 ? ", y {$saltados} no se tocaron porque alguien los cambió después" : '') . '.';
}

function agendar(Contexto $contexto, \LolProtocol\Interruptores\Escenas $escenas, string $quien): string
{
    $cuando = (string) ($_POST['cuando'] ?? '');
    if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}\z/', $cuando) !== 1 || ($marca = strtotime($cuando . ':00 UTC')) === false) {
        return 'La fecha no es válida (UTC).';
    }
    $escena = (string) ($_POST['escena'] ?? '');
    $escenas->cambios($escena); // falla si la escena no existe
    $contexto->programados()->agendar($marca, ['escena' => $escena], $quien);
    return 'Programada la escena «' . $escenas->escenas()[$escena]['nombre'] . '» para ' . Tiempo::corto($marca) . ' UTC.';
}

function cancelar(Contexto $contexto): string
{
    $contexto->programados()->cancelar((string) ($_POST['id'] ?? ''));
    return 'Cambio programado cancelado.';
}
