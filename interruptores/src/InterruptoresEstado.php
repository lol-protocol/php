<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** Lectura y escritura de var/estado.json, y las consultas que salen de él (propio, efectivo). */
trait InterruptoresEstado
{
    /** @var array<string, bool>|null Instantánea del estado mientras está congelado; null si no hay o aún no se leyó. */
    private ?array $instantanea = null;
    private bool $congelado = false;

    /**
     * Congela el estado: se lee una sola vez y las consultas siguientes usan esa instantánea, en vez de releer el archivo
     * en cada una. Hace falta para recorrer todos los interruptores (el panel, bin/estado.php): cada uno calcula sus
     * dependencias con cientos de consultas. Un cambio de otro proceso no se ve hasta descongelar(); cambiar() descongela.
     */
    public function congelar(): void
    {
        $this->congelado = true;
        $this->instantanea = null;
    }

    public function descongelar(): void
    {
        $this->congelado = false;
        $this->instantanea = null;
    }

    /**
     * Interruptor propio de cada ref (sin tener en cuenta la función padre).
     *
     * @return array<string, bool>
     */
    public function interruptores(): array
    {
        $salida = [];
        $guardado = $this->leerEstado();
        foreach ($this->todasLasRefs() as $ref) {
            $salida[$ref] = $guardado[$ref] ?? $this->valorPorDefecto($ref);
        }
        return $salida;
    }

    /**
     * Estado efectivo de una ref: si el sitio la debe usar.
     *
     * @throws UnknownInterruptor si la ref no existe.
     */
    public function activo(string $ref): bool
    {
        [$id, $opcion] = $this->partir($ref);
        $propio = $this->propio($ref);
        return $opcion === null ? $propio : $propio && $this->propio($id);
    }

    /** Interruptor propio de una ref (lo que dice el estado o el catálogo). */
    private function propio(string $ref): bool
    {
        return $this->leerEstado()[$ref] ?? $this->valorPorDefecto($ref);
    }

    /** @return array<string, bool> */
    private function leerEstado(): array
    {
        if ($this->congelado && $this->instantanea !== null) {
            return $this->instantanea;
        }
        $estado = $this->leerEstadoDelArchivo();
        if ($this->congelado) {
            $this->instantanea = $estado;
        }
        return $estado;
    }

    /** @return array<string, bool> */
    private function leerEstadoDelArchivo(): array
    {
        $datos = Archivos::leerJson($this->rutaEstado, 'estado');
        $validas = array_flip($this->todasLasRefs());
        $salida = [];
        foreach ($datos as $ref => $valor) {
            // Las refs que ya no existen en el catálogo se ignoran.
            if (isset($validas[(string) $ref]) && is_bool($valor)) {
                $salida[(string) $ref] = $valor;
            }
        }
        return $salida;
    }

    /** @param array<string, bool> $estado */
    private function escribirEstado(array $estado): void
    {
        Archivos::crearCarpeta(dirname($this->rutaEstado));
        ksort($estado);
        Archivos::escribirAtomico($this->rutaEstado, Archivos::aJson($estado));
    }
}
