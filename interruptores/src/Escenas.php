<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

require_once __DIR__ . '/Archivos.php';
require_once __DIR__ . '/Tiempo.php';
require_once __DIR__ . '/CargadorEscenas.php';
require_once __DIR__ . '/EscenasUltima.php';

/**
 * Escenas: conjuntos de cambios con nombre (mantenimiento, apagado de emergencia, campaña…), definidos en escenas.json.
 *
 * Una escena puede:
 *  - `apagar` y `encender`: listas de refs (una función o una opción);
 *  - `apagar_tipos`: apagar todas las funciones de esos tipos (producto, interno…);
 *  - `mantener`: refs que la escena no apaga aunque entren por `apagar` o `apagar_tipos`;
 *  - `confirmar`: el panel pide una confirmación antes de aplicarla.
 *
 * Aplicar una escena es una sola operación (Interruptores::aplicar): se valida el estado final y, si rompería algo,
 * no cambia nada. Se recuerda lo que cambió, y a qué valor, para poder deshacer la última (var/ultima-escena.json).
 *
 * Deshacer respeta lo posterior: solo restaura lo que sigue como lo dejó la escena. Lo que alguien cambió después a
 * mano no se toca, y se informa de cuántos se saltaron.
 */
final class Escenas
{
    use EscenasUltima;

    /** @var array<string, array<string, mixed>> */
    private array $escenas = [];

    public function __construct(
        string $rutaEscenas,
        private readonly Interruptores $interruptores,
        private readonly string $rutaUltima,
    ) {
        $this->escenas = CargadorEscenas::cargar($rutaEscenas, $interruptores);
    }

    /** @return array<string, array<string, mixed>> */
    public function escenas(): array
    {
        return $this->escenas;
    }

    /**
     * Los cambios que haría una escena, ya expandidos: ref => valor.
     *
     * @return array<string, bool>
     * @throws UnknownInterruptor si la escena no existe.
     */
    public function cambios(string $id): array
    {
        $e = $this->exigir($id);
        $cambios = [];
        foreach ($this->interruptores->catalogo() as $fid => $f) {
            if (in_array($f['tipo'], $e['apagar_tipos'], true)) {
                $cambios[$fid] = false;
            }
        }
        foreach ($e['apagar'] as $ref) {
            $cambios[$ref] = false;
        }
        foreach ($e['encender'] as $ref) {
            $cambios[$ref] = true;
        }
        foreach ($e['mantener'] as $ref) {
            unset($cambios[$ref]);
        }
        return $cambios;
    }

    /**
     * Aplica una escena y recuerda lo que cambió, para poder deshacerla.
     *
     * @return array<string, bool> ref => valor anterior, de lo que cambió
     * @throws UnknownInterruptor|DependenciaRota
     */
    public function aplicar(string $id, string $quien): array
    {
        $cambios = $this->cambios($id);
        $antes = $this->interruptores->aplicar($cambios, $quien, "escena:{$id}");
        if ($antes !== []) {
            // `despues` es lo que la escena dejó: deshacer solo toca lo que sigue así.
            $despues = array_intersect_key($cambios, $antes);
            $this->guardarUltima(['escena' => $id, 'quien' => $quien, 'ts' => Tiempo::iso(), 'antes' => $antes, 'despues' => $despues]);
        }
        return $antes;
    }

    /** @return array<string, mixed> */
    private function exigir(string $id): array
    {
        if (!isset($this->escenas[$id])) {
            throw new UnknownInterruptor("No hay ninguna escena «{$id}».");
        }
        return $this->escenas[$id];
    }
}
