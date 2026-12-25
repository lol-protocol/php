<?php

declare(strict_types=1);

namespace App\Dominio;

use App\Nucleo\Database;
use App\Repositories\Catalogos\MonedaRepository;
use PDOException;

/**
 * Chequeos repetidos entre los distintos formularios de alta/edicion: los campos obligatorios, los ids y el error de una alta que choca con la base.
 * Los de un monto, un texto o una fecha estan en ValidacionDeMontos, ValidacionDeTextos y ValidacionDeFechas.
 */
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
        return $monto !== null && !ValidacionDeMontos::montoEnRango($monto, $decimales);
    }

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

        return $moneda === null || ValidacionDeMontos::montoCabeEnLosDecimales($monto, $decimales) ? null : sprintf('En %s los montos van sin decimales.', $moneda);
    }

    /** El id que dice $texto (un entero de 1 a ID_MAXIMO, con espacios alrededor o no), o null si no es un id. */
    public static function idDesdeTexto(string $texto): ?int
    {
        $id = filter_var(trim($texto), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => self::ID_MAXIMO]]);

        return $id === false ? null : $id;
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
