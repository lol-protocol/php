<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** Pone una función del catálogo en su forma completa (valores por defecto) y comprueba lo que se puede ver sin las demás. */
final class NormalizadorFuncion
{
    /** Qué hace el sitio con una función apagada. */
    public const POLITICAS_AL_APAGAR = ['ocultar', 'no_disponible'];

    /**
     * @param array<string, mixed> $f
     * @return array<string, mixed>
     */
    public static function normalizar(string $id, array $f): array
    {
        $f['opciones'] = self::opciones($id, $f['opciones'] ?? []);
        $f['depende_de'] = array_values($f['depende_de'] ?? []);
        $f['por_defecto'] = (bool) ($f['por_defecto'] ?? true);
        $f['min_opciones'] = (int) ($f['min_opciones'] ?? 0);
        if ($f['min_opciones'] > count($f['opciones'])) {
            throw new \RuntimeException("«{$id}» pide {$f['min_opciones']} opciones pero tiene " . count($f['opciones']) . '.');
        }
        $f['al_apagar'] = (string) ($f['al_apagar'] ?? 'ocultar');
        if (!in_array($f['al_apagar'], self::POLITICAS_AL_APAGAR, true)) {
            throw new \RuntimeException("«{$id}» tiene una política al apagar desconocida: «{$f['al_apagar']}».");
        }
        $f['supuesto'] = (bool) ($f['supuesto'] ?? false);
        $f['origen'] = (string) ($f['origen'] ?? 'repo');
        $f['carpetas'] = array_values($f['carpetas'] ?? []);
        return $f;
    }

    /**
     * @param array<int, array<string, mixed>> $crudas
     * @return list<array{id: string, nombre: string, por_defecto: bool, depende_de: list<string>}>
     */
    private static function opciones(string $id, array $crudas): array
    {
        $opciones = [];
        foreach ($crudas as $o) {
            $oid = (string) ($o['id'] ?? '');
            if ($oid === '' || str_contains($oid, ':') || isset($opciones[$oid])) {
                throw new \RuntimeException("Opción vacía, repetida o con «:» en «{$id}»: «{$oid}».");
            }
            $opciones[$oid] = [
                'id' => $oid,
                'nombre' => (string) ($o['nombre'] ?? $oid),
                'por_defecto' => (bool) ($o['por_defecto'] ?? true),
                'depende_de' => array_values($o['depende_de'] ?? []),
            ];
        }
        return array_values($opciones);
    }
}
