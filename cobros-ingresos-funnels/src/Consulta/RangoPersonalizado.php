<?php

declare(strict_types=1);

namespace App\Consulta;

use App\Dominio\ValidacionDeFechas;

/** El rango exacto de los inputs Desde/Hasta: lo tipeado, si se puede usar y, si no, por que (FiltroDePeriodo decide que mostrar). */
final class RangoPersonalizado
{
    /**
     * Lo que se tipeo en Desde y Hasta, tal cual (sin los espacios de los bordes), valga o no: el formulario lo vuelve a
     * mostrar para que se corrija en vez de borrarlo.
     *
     * @return array{0: string, 1: string}
     */
    public static function ingresado(): array
    {
        return [Filtros::texto('desde'), Filtros::texto('hasta')];
    }

    /**
     * El rango, si esta completo y son fechas validas con desde <= hasta; null si no aplica (se usa el rango por meses).
     *
     * @return array{0: string, 1: string}|null
     */
    public static function valido(): ?array
    {
        [$desde, $hasta] = self::ingresado();

        if ($desde === '' || $hasta === '' || self::motivoIgnorado() !== null) {
            return null;
        }

        return [$desde, $hasta];
    }

    /** Por que se ignora lo tipeado, o null si no hay nada que ignorar: no se tipeo nada, o es un rango completo, valido y en orden. */
    public static function motivoIgnorado(): ?string
    {
        [$desde, $hasta] = self::ingresado();

        if ($desde === '' && $hasta === '') {
            return null;
        }
        if ($desde === '' || $hasta === '') {
            return 'Para usar un rango exacto completá «Desde» y «Hasta»';
        }
        if (!ValidacionDeFechas::fechaEsValida($desde) || !ValidacionDeFechas::fechaEsValida($hasta)) {
            return '«Desde» y «Hasta» tienen que ser fechas válidas';
        }
        if ($desde > $hasta) {
            return '«Desde» no puede ser posterior a «Hasta»';
        }

        return null;
    }
}
