<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\ExclusionSolicitud;

use App\Repositories\Genealogy\ExclusionRepository;

/**
 * The errors of the form: both answers are one of a closed list.
 *
 * Part of App\Controllers\Genealogy\ExclusionSolicitudController (its constants and state): it only holds the method.
 */
trait ErroresDelFormulario
{
    /**
     * @param array<string, string> $valores
     * @return array<string, string> field => message
     */
    private static function errores(array $valores): array
    {
        $errores = [];
        foreach (['solicitante' => ExclusionRepository::SOLICITANTES, 'motivo' => ExclusionRepository::MOTIVOS] as $campo => $lista) {
            if (!in_array($valores[$campo], $lista, true)) {
                $errores[$campo] = 'Elige una de las opciones.';
            }
        }

        return $errores;
    }
}
