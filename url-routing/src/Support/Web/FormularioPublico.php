<?php

declare(strict_types=1);

namespace App\Support\Web;

/**
 * Lo que comparten los formularios que cualquiera puede enviar (pedir un retiro, pedir los datos de una persona, pedir
 * una exclusión): el campo trampa para robots y los límites y comprobaciones del texto libre y del correo.
 */
final class FormularioPublico
{
    /** El campo señuelo: invisible para una persona, lo llena un robot que llena todos los campos. */
    public const CAMPO_TRAMPA = 'sitio_web';

    public const MAX_DETALLE = 2000;

    public const MAX_CONTACTO = 254;

    /** Un texto libre vale si no está vacío, cabe en MAX_DETALLE caracteres y es UTF-8 válido. */
    public static function detalleInvalido(string $detalle): bool
    {
        return $detalle === '' || mb_strlen($detalle) > self::MAX_DETALLE || !mb_check_encoding($detalle, 'UTF-8');
    }

    /** Un contacto vale si es un correo de a lo más MAX_CONTACTO bytes. */
    public static function contactoInvalido(string $contacto): bool
    {
        return strlen($contacto) > self::MAX_CONTACTO || filter_var($contacto, FILTER_VALIDATE_EMAIL) === false;
    }

    /**
     * Los errores del texto libre y del correo, con la frase de cada formulario.
     *
     * @param array{detalle: string, contacto: string, ...} $valores
     * @return array<string, string> campo => mensaje
     */
    public static function errores(array $valores, string $siElDetalle, string $siElContacto): array
    {
        return (self::detalleInvalido($valores['detalle']) ? ['detalle' => $siElDetalle] : [])
            + self::errorDeContacto($valores['contacto'], $siElContacto);
    }

    /** @return array<string, string> `contacto` => $frase si no es un correo; [] si vale */
    public static function errorDeContacto(string $contacto, string $frase): array
    {
        return self::contactoInvalido($contacto) ? ['contacto' => $frase] : [];
    }
}
