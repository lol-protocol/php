<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/**
 * Lee catalogo.json y lo deja normalizado y comprobado: ids únicos, plataformas que existen, políticas válidas y
 * dependencias que apuntan a algo que existe. Un catálogo malo falla al cargar, no cuando alguien pulsa un botón.
 */
final class CargadorCatalogo
{
    /**
     * @return array{plataformas: array<string, string>, funciones: array<string, array<string, mixed>>}
     * @throws \RuntimeException si el catálogo no se puede leer o no es coherente
     */
    public static function cargar(string $ruta): array
    {
        $crudo = @file_get_contents($ruta);
        if ($crudo === false) {
            throw new \RuntimeException("No se puede leer el catálogo: {$ruta}");
        }
        $datos = json_decode($crudo, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($datos) || !isset($datos['funciones'], $datos['plataformas'])) {
            throw new \RuntimeException('El catálogo no tiene «funciones» ni «plataformas».');
        }
        $funciones = [];
        foreach ($datos['funciones'] as $f) {
            $id = (string) ($f['id'] ?? '');
            if ($id === '' || str_contains($id, ':') || isset($funciones[$id])) {
                throw new \RuntimeException("Id de función vacío, repetido o con «:»: «{$id}».");
            }
            if (!isset($datos['plataformas'][$f['plataforma'] ?? ''])) {
                throw new \RuntimeException("«{$id}» apunta a una plataforma que no existe.");
            }
            $funciones[$id] = NormalizadorFuncion::normalizar($id, $f);
        }
        self::comprobarDependencias($funciones);
        return ['plataformas' => $datos['plataformas'], 'funciones' => $funciones];
    }

    /** @param array<string, array<string, mixed>> $funciones */
    private static function comprobarDependencias(array $funciones): void
    {
        foreach ($funciones as $id => $f) {
            $quienes = [$id => $f['depende_de']];
            foreach ($f['opciones'] as $o) {
                $quienes["{$id}:{$o['id']}"] = $o['depende_de'];
            }
            foreach ($quienes as $quien => $deps) {
                foreach ($deps as $dep) {
                    if ($dep === $quien) {
                        throw new \RuntimeException("«{$quien}» depende de sí misma.");
                    }
                    if (!self::existe($funciones, $dep)) {
                        throw new \RuntimeException("«{$quien}» depende de «{$dep}», que no existe.");
                    }
                }
            }
        }
    }

    /** @param array<string, array<string, mixed>> $funciones */
    private static function existe(array $funciones, string $ref): bool
    {
        [$id, $opcion] = array_pad(explode(':', $ref, 2), 2, null);
        if (!isset($funciones[$id])) {
            return false;
        }
        return $opcion === null || in_array($opcion, array_column($funciones[$id]['opciones'], 'id'), true);
    }
}
