<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** Lo que `Programados` sabe de una acción programada y de la lista: normalizarla y quitar los terminados más viejos. */
final class AccionProgramada
{
    /**
     * @param array<string, mixed> $accion
     * @return array<string, mixed>
     */
    public static function normalizar(array $accion): array
    {
        if (isset($accion['escena'])) {
            return ['escena' => (string) $accion['escena']];
        }
        if (isset($accion['ref']) && array_key_exists('valor', $accion)) {
            return ['ref' => (string) $accion['ref'], 'valor' => (bool) $accion['valor']];
        }
        throw new \InvalidArgumentException('Hay que dar una escena, o una ref con su valor.');
    }

    /**
     * Cómo se lee una acción en una lista: «escena silencio» o «gen.pagos → off».
     *
     * @param array<string, mixed> $accion
     */
    public static function describir(array $accion): string
    {
        return isset($accion['escena']) ? 'escena ' . $accion['escena'] : $accion['ref'] . ' → ' . ($accion['valor'] ? 'on' : 'off');
    }

    /**
     * @param list<array<string, mixed>> $lista
     * @return list<array<string, mixed>>
     */
    public static function podar(array $lista): array
    {
        $terminados = array_values(array_filter($lista, static fn (array $p): bool => $p['estado'] !== 'pendiente'));
        if (count($terminados) <= Programados::MAX_TERMINADOS) {
            return $lista;
        }
        usort($terminados, static fn (array $a, array $b): int => $b['cuando'] <=> $a['cuando']);
        $quedan = array_flip(array_column(array_slice($terminados, 0, Programados::MAX_TERMINADOS), 'id'));
        return array_values(array_filter($lista, static fn (array $p): bool => $p['estado'] === 'pendiente' || isset($quedan[$p['id']])));
    }
}
