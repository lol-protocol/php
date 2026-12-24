<?php

declare(strict_types=1);

namespace App\Dominio;

use App\Nucleo\Database;
use App\Repositories\Catalogos\MonedaRepository;
use PDOException;

/** Chequeos repetidos entre los distintos formularios de alta/edicion. */
final class Validacion
{
    /**
     * true si algun campo de texto requerido vino vacio, o si $monto (cuando
     * se pasa) no es mayor a cero. Mismo chequeo que se repetia a mano en
     * cada controller de alta/edicion.
     */
    public static function faltanCampos(array $camposTexto, ?float $monto = null, int $decimales = 2): bool
    {
        foreach ($camposTexto as $valor) {
            if (trim((string) $valor) === '') {
                return true;
            }
        }
        return $monto !== null && !self::montoEnRango($monto, $decimales);
    }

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
     * fechaEsValida(), que son sus vecinas y con las que se compone en faltanCampos(). El monto ya paso
     * por montoEnRango(): es finito y positivo.
     */
    public static function montoCabeEnLosDecimales(float $monto, int $decimales): bool
    {
        return $decimales > 0 || Dinero::milesimas($monto) % 1000 === 0;
    }

    /**
     * Largos maximos de los textos libres de los formularios. Las columnas son
     * TEXT, asi que sin tope cabia cualquier cosa: un nombre o una ciudad de
     * 100.000 caracteres se guardaban sin queja.
     */
    /** El mayor valor de una columna INTEGER de PostgreSQL, el tipo de todos los ids. */
    public const ID_MAXIMO = 2147483647;

    /**
     * Lo que se chequea primero en el alta y la edicion de una boleta y de un pago: que no falte ningun campo y que
     * el monto entre en los decimales de su $moneda. El mensaje para el formulario, o null. Sin moneda solo se mira el rango.
     *
     * @param list<string> $campos
     */
    public static function errorDeCamposYMonto(array $campos, float $monto, ?string $moneda): ?string
    {
        $decimales = $moneda === null ? 2 : MonedaRepository::decimales($moneda);
        if (self::faltanCampos($campos, $monto, $decimales)) {
            return 'Completá todos los campos con un monto válido.';
        }

        return $moneda === null || self::montoCabeEnLosDecimales($monto, $decimales) ? null : sprintf('En %s los montos van sin decimales.', $moneda);
    }

    /** El id que dice $texto (un entero de 1 a ID_MAXIMO, con espacios alrededor o no), o null si no es un id. */
    public static function idDesdeTexto(string $texto): ?int
    {
        $id = filter_var(trim($texto), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => self::ID_MAXIMO]]);

        return $id === false ? null : $id;
    }

    public const MAX_NOMBRE = 120;
    public const MAX_EMAIL = 254;
    public const MAX_CIUDAD = 100;
    public const MAX_IDIOMA = 40;
    public const MAX_CONCEPTO = 200;

    /**
     * El mensaje del primer texto que se pasa de su largo maximo, o null si todos
     * entran. Cada campo es [etiqueta con articulo ("El nombre"), valor, maximo];
     * se cuentan caracteres, no bytes.
     * @param list<array{string, string, int}> $campos
     */
    public static function primerTextoLargo(array $campos): ?string
    {
        foreach ($campos as [$etiqueta, $valor, $maximo]) {
            if (mb_strlen($valor) > $maximo) {
                return "{$etiqueta} no puede superar los {$maximo} caracteres.";
            }
        }

        return null;
    }

    /**
     * true si $fecha es una fecha real en formato Y-m-d (rechaza "2026-02-30", texto suelto, etc.). El anio 0000
     * tambien se rechaza: PHP lo da por bueno, pero PostgreSQL no lo tiene y la consulta terminaba en un 500.
     */
    public static function fechaEsValida(string $fecha): bool
    {
        $leida = \DateTimeImmutable::createFromFormat('Y-m-d', $fecha);

        return $leida !== false && $leida->format('Y-m-d') === $fecha && $fecha >= '0001-01-01';
    }

    /**
     * true si $fecha (Y-m-d, ya validada) no es posterior a $hoy. Un solo lugar para "no puede ser futura": nacimientos,
     * pagos y devoluciones lo usaban cada uno por su lado. Sin $hoy se usa el dia real.
     */
    public static function fechaNoEsFutura(string $fecha, ?string $hoy = null): bool
    {
        return $fecha <= ($hoy ?? date('Y-m-d'));
    }

    /** El formato del email: el <input type="email"> solo lo revisa el navegador. */
    public static function emailEsValido(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Mensaje de error para el catch de un alta que puede chocar con una regla
     * de la base: un email duplicado (constraint UNIQUE) o, en un cliente, la
     * mayoria de edad (trigger de las migraciones 007 y 010; llega hasta aca solo
     * si el alta se salto la validacion de ReglasDeCliente, que si sabe el pais
     * y lo dice). Usado por ReglasDeCliente.
     */
    public static function mensajeDeConflicto(PDOException $e, string $entidad): string
    {
        if (Database::esValorRepetido($e)) {
            return "Ya existe un {$entidad} con ese email.";
        }
        if (str_contains($e->getMessage(), 'mayores de edad')) {
            return MayoriaDeEdad::mensajeGeneral();
        }

        return "No se pudo crear el {$entidad}.";
    }
}
