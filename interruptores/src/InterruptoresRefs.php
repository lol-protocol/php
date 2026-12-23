<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** Las referencias («funcion» o «funcion:opcion»): listarlas, partirlas y buscar su definición en el catálogo. */
trait InterruptoresRefs
{
    /** @return list<string> */
    private function todasLasRefs(): array
    {
        $refs = [];
        foreach ($this->funciones as $id => $f) {
            $refs[] = $id;
            foreach ($f['opciones'] as $o) {
                $refs[] = "{$id}:{$o['id']}";
            }
        }
        return $refs;
    }

    /**
     * Separa una ref en [id, opción|null] y valida que exista.
     *
     * @return array{0: string, 1: ?string}
     * @throws UnknownInterruptor
     */
    private function partir(string $ref): array
    {
        $partes = explode(':', $ref, 2);
        $id = $partes[0];
        if (!isset($this->funciones[$id])) {
            throw new UnknownInterruptor("No hay ninguna función «{$id}» en el catálogo.");
        }
        if (count($partes) === 1) {
            return [$id, null];
        }
        if ($this->opcion($id, $partes[1]) === null) {
            throw new UnknownInterruptor("No hay ninguna opción «{$partes[1]}» en «{$id}».");
        }
        return [$id, $partes[1]];
    }

    /** @return array<string, mixed>|null la definición de la función, o la de una de sus opciones; null si la opción no existe */
    private function definicion(string $id, ?string $opcion): ?array
    {
        return $opcion === null ? $this->funciones[$id] : $this->opcion($id, $opcion);
    }

    /** @return array<string, mixed>|null la opción de una función, o null si no existe */
    private function opcion(string $id, string $opcion): ?array
    {
        foreach ($this->funciones[$id]['opciones'] as $o) {
            if ($o['id'] === $opcion) {
                return $o;
            }
        }
        return null;
    }

    /**
     * Las dependencias de una función o, si se da la opción, de esa opción.
     *
     * @return list<string>
     */
    private function dependenciasDe(string $id, ?string $opcion): array
    {
        return $this->definicion($id, $opcion)['depende_de'] ?? [];
    }

    private function valorPorDefecto(string $ref): bool
    {
        [$id, $opcion] = $this->partir($ref);
        return (bool) ($this->definicion($id, $opcion)['por_defecto'] ?? false);
    }
}
