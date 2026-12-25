<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\Coleccion;

use App\Support\Dominio\FiltroPedidos;

/**
 * Changing the name and the description of a tree. Both go through the defamation filter: a visitor does not read a new
 * description until it is published at /0/5/, but she reads the name at once, so a name the filter marks has to be confirmed.
 *
 * Part of App\Controllers\Genealogy\ColeccionController (its constants and state): it only holds the methods.
 */
trait Textos
{
    /**
     * @param array<string, mixed> $coleccion
     * @return string the redirect, or the page again (422) with what was sent and why it was not saved
     */
    private function guardarTextos(array $coleccion): string
    {
        $antes = self::textos((string)$coleccion['nombre'], (string)$coleccion['descripcion']);
        $valores = self::textos($this->postString('nombre'), $this->postString('descripcion'));
        $cambios = array_diff_assoc($valores, $antes);
        $errores = array_intersect_key(self::erroresDeTextos($valores), $cambios);
        $marcas = $errores === [] ? array_filter(array_map(FiltroPedidos::marcas(...), $cambios)) : [];
        // The checkbox carries the name it was shown for: it does not confirm another one.
        $porConfirmar = isset($marcas['nombre']) && $this->postString('nombre_leido') !== $valores['nombre'];
        if ($porConfirmar) {
            $errores['nombre'] = "El filtro marcó este nombre ({$marcas['nombre']}). Un visitante lo leería en cuanto la colección sea pública.";
        }
        if ($errores !== []) {
            http_response_code(422);

            return $this->paginaDeEdicion($coleccion, $valores, $errores, $porConfirmar);
        }

        return $this->redirectConAviso($this->aplicarTextos((int)$coleccion['id'], $valores, $cambios, $marcas), accion('coleccion', $coleccion['id'], 2));
    }

    /**
     * @param array{nombre: string, descripcion: string} $valores
     * @param array<string, string> $cambios the ones that are new
     * @param array<string, string> $marcas field => what the filter found
     * @return string what the owner is told
     */
    private function aplicarTextos(int $id, array $valores, array $cambios, array $marcas): string
    {
        if ($cambios === []) {
            return 'No cambiaste nada.';
        }

        $porRevisar = isset($cambios['descripcion']);
        $this->repo()->fijarTextos($id, $valores['nombre'], $valores['descripcion'], $porRevisar);
        // Which fields, never what they say.
        log_info('colecciones texts changed', ['coleccion_id' => $id, 'campos' => implode(', ', array_keys($cambios))]);

        return 'Cambios guardados.'
            . ($porRevisar && $valores['descripcion'] !== '' ? ' Un visitante no leerá la descripción hasta que la publiques en ' . cuenta(5) . '.' : '')
            . (isset($marcas['descripcion']) ? " El filtro marcó en ella: {$marcas['descripcion']}." : '');
    }

    /**
     * As they are stored and compared: the name in one line, and the description with the line breaks a browser changes put back.
     *
     * @return array{nombre: string, descripcion: string}
     */
    private static function textos(string $nombre, string $descripcion): array
    {
        return ['nombre' => trim((string)preg_replace('/\s+/', ' ', $nombre)), 'descripcion' => trim(str_replace(["\r\n", "\r"], "\n", $descripcion))];
    }

    /**
     * @param array{nombre: string, descripcion: string} $valores
     * @return array<string, string> field => message
     */
    private static function erroresDeTextos(array $valores): array
    {
        $vale = static fn(string $texto, int $maximo): bool => mb_check_encoding($texto, 'UTF-8') && !str_contains($texto, "\0") && mb_strlen($texto) <= $maximo;

        return ($valores['nombre'] !== '' && $vale($valores['nombre'], self::MAX_NOMBRE) ? [] : ['nombre' => 'Escribe un nombre de hasta ' . self::MAX_NOMBRE . ' caracteres.'])
            + ($vale($valores['descripcion'], self::MAX_DESCRIPCION) ? [] : ['descripcion' => 'La descripción puede tener hasta ' . self::MAX_DESCRIPCION . ' caracteres.']);
    }
}
