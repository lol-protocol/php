<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\ExclusionSolicitud;

use App\Repositories\Genealogy\ExclusionRepository;
use App\Support\Web\FormularioPublico;

/**
 * The errors of the form: both answers are one of a closed list, and the contact is an e-mail.
 *
 * Part of App\Controllers\Genealogy\ExclusionSolicitudController (its constants and state): it only holds the method.
 */
trait ErroresDelFormulario
{
    /**
     * @param array{solicitante: string, motivo: string, contacto: string, bloqueo: string} $valores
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

        return $errores + FormularioPublico::errorDeContacto($valores['contacto'], 'Escribe un correo donde podamos responderte.');
    }
}
