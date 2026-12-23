<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\Solicitud;

use App\Repositories\Genealogy\SolicitudRepository;
use App\Support\Web\FormularioPublico;

/**
 * The errors of the form (the 429 is ConLimites').
 *
 * Part of App\Controllers\Genealogy\SolicitudController (its constants and state): it only holds the methods.
 */
trait ErroresDelFormulario
{
    /**
     * @param array{derecho: string, detalle: string, contacto: string} $valores
     * @return array<string, string> field => message
     */
    private static function errores(array $valores): array
    {
        $errores = [];
        if (!isset(SolicitudRepository::DERECHOS[$valores['derecho']])) {
            $errores['derecho'] = 'Elige qué quieres pedir.';
        }
        if (FormularioPublico::detalleInvalido($valores['detalle'])) {
            $errores['detalle'] = 'Cuéntanos qué datos y de qué persona, en hasta ' . FormularioPublico::MAX_DETALLE . ' caracteres.';
        }
        if (FormularioPublico::contactoInvalido($valores['contacto'])) {
            $errores['contacto'] = 'Escribe un correo donde podamos responderte.';
        }

        return $errores;
    }
}
