<?php

declare(strict_types=1);

namespace App\Consulta;

use App\Vista\Avisos;

final class FiltroDePeriodo
{
    /**
     * Los periodos que ofrece el selector, con el texto que se muestra: la unica
     * lista, la que lee meses() para validar y la que dibuja views/_campos_de_periodo.php
     * (el <select> estaba copiado en cinco vistas, y los valores validos aparte).
     */
    public const OPCIONES_MESES = [3 => 'Últimos 3 meses', 6 => 'Últimos 6 meses', 12 => 'Últimos 12 meses'];
    public const MESES_POR_DEFECTO = 6;

    public static function meses(): int
    {
        $pedido = self::mesesPedido();

        return $pedido !== null && self::mesesEsValido($pedido) ? (int) $pedido : self::MESES_POR_DEFECTO;
    }

    /** Lo que vino en ?meses=, o null si no vino (vacio cuenta como que no vino). */
    private static function mesesPedido(): ?string
    {
        $pedido = Filtros::texto('meses');

        return $pedido === '' ? null : $pedido;
    }

    private static function mesesEsValido(string $pedido): bool
    {
        return ctype_digit($pedido) && array_key_exists((int) $pedido, self::OPCIONES_MESES);
    }

    /** El rango Desde/Hasta si se puede usar (ver RangoPersonalizado); null para usar el de meses. @return array{0: string, 1: string}|null */
    public static function rangoPersonalizado(): ?array
    {
        return RangoPersonalizado::valido();
    }

    /**
     * Lo pedido por URL que no se pudo respetar (un periodo que no existe, un
     * rango incompleto, invalido o al reves), para decirlo en pantalla: antes
     * cada caso se resolvia distinto y todos en silencio, y un rango al reves
     * ademas borraba lo tipeado.
     * @return list<array{tipo: string, texto: string}>
     */
    public static function avisos(): array
    {
        $avisos = [];

        $pedido = self::mesesPedido();
        if ($pedido !== null && !self::mesesEsValido($pedido)) {
            $avisos[] = Avisos::atencion('El período pedido no es válido; se muestran los últimos ' . self::MESES_POR_DEFECTO . ' meses.');
        }

        $motivo = RangoPersonalizado::motivoIgnorado();
        if ($motivo !== null) {
            $avisos[] = Avisos::atencion($motivo . '; mientras tanto se muestra el período elegido.');
        }

        return $avisos;
    }

    /**
     * meses + el rango activo (personalizado si esta presente y es valido,
     * si no el de meses) + si ese rango activo es el personalizado: el combo
     * que Dashboard/Cobros/Pagos/Funnel/Cohortes repetian cada uno por su
     * cuenta en 3 lineas. Ademas, lo que necesita views/_campos_de_periodo.php
     * (lo tipeado en Desde/Hasta) y los avisos de lo que se ignoro.
     * @return array{meses: int, desde: string, hasta: string, personalizado: bool, desdeIngresado: string, hastaIngresado: string, avisos: list<array{tipo: string, texto: string}>}
     */
    public static function rangoActivo(): array
    {
        $meses = self::meses();
        $personalizado = self::rangoPersonalizado();
        [$desde, $hasta] = $personalizado ?? RangosDeFechas::rango($meses);
        [$desdeIngresado, $hastaIngresado] = RangoPersonalizado::ingresado();

        return [
            'meses' => $meses,
            'desde' => $desde,
            'hasta' => $hasta,
            'personalizado' => $personalizado !== null,
            'desdeIngresado' => $desdeIngresado,
            'hastaIngresado' => $hastaIngresado,
            'avisos' => self::avisos(),
        ];
    }
}
