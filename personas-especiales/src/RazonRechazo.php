<?php

declare(strict_types=1);

namespace PersonasEspeciales;

/**
 * Por qué se rechaza una solicitud. Una lista cerrada, igual que Motivo y por lo mismo: un texto libre
 * invita a escribir datos de quien pidió («no es judío», «no es hijo de tal político») en una columna
 * que nadie vigila. Quien revisa elige una; el detalle del caso se queda fuera del registro.
 */
enum RazonRechazo: string
{
    /** La prueba que se presentó no alcanza para verificar a quien pide. */
    case SinPruebaSuficiente = 'sin_prueba_suficiente';

    /** Quien pide no es la persona, ni un familiar directo, ni su apoderado. */
    case NoCorresponde = 'no_corresponde';

    /** Ya hay otra solicitud para la misma persona. */
    case Duplicada = 'duplicada';

    /** Otra razón; no se pide ni se guarda cuál. */
    case Otra = 'otra';
}
