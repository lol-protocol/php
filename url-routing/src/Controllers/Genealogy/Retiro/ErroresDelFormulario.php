<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\Retiro;

use App\Repositories\Genealogy\RetiroRepository;
use App\Support\Nucleo\Textos;
use App\Support\Web\FormularioPublico;

/**
 * The errors of the form (the 429 is ConLimites').
 *
 * Part of App\Controllers\Genealogy\RetiroController (its constants and state): it only holds the methods.
 */
trait ErroresDelFormulario
{
    /**
     * @param array{motivo: string, detalle: string, contacto: string} $valores
     * @return array<string, string> field => message
     */
    private static function errores(array $valores): array
    {
        $errores = [];
        if (!isset(RetiroRepository::MOTIVOS[$valores['motivo']])) {
            $errores['motivo'] = Textos::t('retiro.err.motivo');
        }
        if (FormularioPublico::detalleInvalido($valores['detalle'])) {
            $errores['detalle'] = Textos::t('retiro.err.detalle', ['max' => FormularioPublico::MAX_DETALLE]);
        }
        if (FormularioPublico::contactoInvalido($valores['contacto'])) {
            $errores['contacto'] = Textos::t('retiro.err.contacto');
        }

        return $errores;
    }
}
