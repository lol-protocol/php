<?php

declare(strict_types=1);

namespace App\Dominio;

/** Los chequeos de un monto que llega de un formulario: que la base lo acepte y que la moneda lo admita. */
final class ValidacionDeMontos
{
    /** Tope de NUMERIC(15, 3) (migracion 019): por encima la base rechaza el INSERT con un 500. */
    public const MONTO_MAXIMO = 999_999_999_999.999;

    /**
     * La base guarda montos NUMERIC(15, 3) con CHECK (monto > 0): un 0.0004
     * se redondea a 0.000 y viola el CHECK, y un 1e20 o INF desborda la
     * columna. Ambos terminaban en 500 en vez de en un error de formulario.
     */
    public static function montoEnRango(float $monto, int $decimales = 2): bool
    {
        // El minimo es la unidad menor de la moneda: un centavo, o una milesima en las de tres decimales. Las de cero
        // decimales usan el centavo (ahi lo rechaza montoCabeEnLosDecimales(), con un mensaje mas claro).
        $decimalesDelMinimo = max($decimales, 2);

        return is_finite($monto) && round($monto, $decimalesDelMinimo) >= 1 / (10 ** $decimalesDelMinimo) && $monto <= self::MONTO_MAXIMO;
    }

    /**
     * true si el monto no trae mas decimales de los que tiene la moneda ($decimales, de
     * MonedaRepository::decimales()): en yenes, wones o pesos chilenos no existe la fraccion. Se compara
     * en milesimas enteras, como el resto de las reglas de dinero. Es un bool, igual que montoEnRango() y
     * ValidacionDeFechas::fechaEsValida(), que son sus vecinas y con las que se compone en Validacion::faltanCampos(). El monto ya paso
     * por montoEnRango(): es finito y positivo.
     */
    public static function montoCabeEnLosDecimales(float $monto, int $decimales): bool
    {
        return $decimales > 0 || Dinero::milesimas($monto) % 1000 === 0;
    }
}
