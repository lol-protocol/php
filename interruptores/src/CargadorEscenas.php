<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** Lee escenas.json y comprueba que cada escena nombre refs y tipos que existen en el catálogo. */
final class CargadorEscenas
{
    /**
     * @return array<string, array<string, mixed>> id de escena => escena completa
     * @throws \RuntimeException si el archivo no se puede leer o una escena no es válida
     */
    public static function cargar(string $ruta, Interruptores $interruptores): array
    {
        $escenas = [];
        $crudo = @file_get_contents($ruta);
        if ($crudo === false) {
            throw new \RuntimeException("No se puede leer las escenas: {$ruta}");
        }
        $datos = json_decode($crudo, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($datos) || !isset($datos['escenas']) || !is_array($datos['escenas'])) {
            throw new \RuntimeException('escenas.json no tiene la lista «escenas».');
        }
        $tipos = array_unique(array_column($interruptores->catalogo(), 'tipo'));
        $refs = array_flip(array_keys($interruptores->interruptores()));
        foreach ($datos['escenas'] as $e) {
            $id = (string) ($e['id'] ?? '');
            if (preg_match('/^[a-z0-9-]{2,32}$/', $id) !== 1 || isset($escenas[$id])) {
                throw new \RuntimeException("Escena sin id válido o repetida: «{$id}».");
            }
            $e['nombre'] = (string) ($e['nombre'] ?? $id);
            $e['descripcion'] = (string) ($e['descripcion'] ?? '');
            $e['confirmar'] = (bool) ($e['confirmar'] ?? false);
            foreach (['apagar', 'encender', 'mantener', 'apagar_tipos'] as $clave) {
                $e[$clave] = array_values($e[$clave] ?? []);
            }
            foreach (['apagar', 'encender', 'mantener'] as $clave) {
                foreach ($e[$clave] as $ref) {
                    if (!isset($refs[$ref])) {
                        throw new \RuntimeException("La escena «{$id}» nombra «{$ref}», que no existe.");
                    }
                }
            }
            foreach ($e['apagar_tipos'] as $tipo) {
                if (!in_array($tipo, $tipos, true)) {
                    throw new \RuntimeException("La escena «{$id}» usa el tipo «{$tipo}», que ninguna función tiene.");
                }
            }
            $escenas[$id] = $e;
        }
        return $escenas;
    }
}
