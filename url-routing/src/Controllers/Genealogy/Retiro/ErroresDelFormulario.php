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
        return (isset(RetiroRepository::MOTIVOS[$valores['motivo']]) ? [] : ['motivo' => Textos::t('retiro.err.motivo')]) + FormularioPublico::errores(
            $valores,
            Textos::t('retiro.err.detalle', ['max' => FormularioPublico::MAX_DETALLE]),
            Textos::t('retiro.err.contacto')
        );
    }
}
