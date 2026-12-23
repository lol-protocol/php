<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** La última escena aplicada (var/ultima-escena.json) y cómo se deshace. */
trait EscenasUltima
{
    /** @return array{escena: string, quien: string, ts: string, antes: array<string, bool>, despues?: array<string, bool>}|null */
    public function ultima(): ?array
    {
        if (!is_file($this->rutaUltima)) {
            return null;
        }
        $datos = json_decode((string) file_get_contents($this->rutaUltima), true);
        if (!is_array($datos) || !is_string($datos['escena'] ?? null)) {
            return null;
        }
        $antes = self::soloBooleanos($datos['antes'] ?? null);
        if ($antes === null) {
            return null;
        }
        $ultima = [
            'escena' => $datos['escena'],
            'quien' => is_string($datos['quien'] ?? null) ? $datos['quien'] : '',
            'ts' => is_string($datos['ts'] ?? null) ? $datos['ts'] : '',
            'antes' => $antes,
        ];
        $despues = self::soloBooleanos($datos['despues'] ?? null);
        return $despues === null ? $ultima : $ultima + ['despues' => $despues];
    }

    /** @return array<string, bool>|null el mapa ref => valor, o null si no es uno (un archivo dañado no se deshace a medias) */
    private static function soloBooleanos(mixed $mapa): ?array
    {
        if (!is_array($mapa)) {
            return null;
        }
        $limpio = [];
        foreach ($mapa as $ref => $valor) {
            if (!is_bool($valor)) {
                return null;
            }
            $limpio[(string) $ref] = $valor;
        }
        return $limpio;
    }

    /**
     * Vuelve al estado anterior a la última escena aplicada, pero solo en lo que sigue como la escena lo dejó: lo que
     * alguien cambió después a mano se respeta y se cuenta aparte. (Un archivo de una versión anterior, sin `despues`,
     * restaura todo, como hacía antes.)
     *
     * @return array{restaurados: array<string, bool>, saltados: list<string>} restaurados: ref => valor que tenía justo
     *         antes de deshacer; saltados: las refs que no se tocaron porque alguien las cambió después
     * @throws \RuntimeException si no hay nada que deshacer.
     * @throws DependenciaRota si, desde entonces, restaurar rompería algo.
     */
    public function deshacer(string $quien): array
    {
        $ultima = $this->ultima();
        if ($ultima === null) {
            throw new \RuntimeException('No hay ninguna escena que deshacer.');
        }
        $despues = $ultima['despues'] ?? null;
        $actuales = $this->interruptores->interruptores();
        $restaurar = [];
        $saltados = [];
        foreach ($ultima['antes'] as $ref => $valorAnterior) {
            if ($despues === null || ($actuales[$ref] ?? null) === ($despues[$ref] ?? null)) {
                $restaurar[$ref] = $valorAnterior;
            } else {
                $saltados[] = (string) $ref;
            }
        }
        $cambiado = $this->interruptores->aplicar($restaurar, $quien, "deshacer:{$ultima['escena']}");
        @unlink($this->rutaUltima);
        return ['restaurados' => $cambiado, 'saltados' => $saltados];
    }

    /** @param array<string, mixed> $datos */
    private function guardarUltima(array $datos): void
    {
        Archivos::crearCarpeta(dirname($this->rutaUltima));
        Archivos::escribirAtomico($this->rutaUltima, Archivos::aJson($datos));
    }
}
