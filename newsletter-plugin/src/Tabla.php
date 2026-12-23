<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs;

/** Helpers para leer tablas Markdown (`| a | b |`) y los nombres de tabla de base de datos entre comillas invertidas. */
final class Tabla
{
    /**
     * Las filas cuya primera celda es un número (`| 12 | …`), con el texto de la fila.
     * @return array<int,string> número => fila completa
     */
    public static function filasNumeradas(string $texto): array
    {
        return array_combine(self::numerosDeFila($texto), array_column(Patron::coincidencias('/^\| \d+ \|.*$/m', $texto), 0));
    }

    /**
     * El número de cada fila numerada, en orden y sin quitar los repetidos (así se nota una fila duplicada).
     * @return list<int>
     */
    public static function numerosDeFila(string $texto): array
    {
        return Patron::numeros('/^\| (\d+) \|/m', $texto);
    }

    /**
     * Las celdas de una fila, sin los bordes.
     * @return list<string>
     */
    public static function celdas(string $fila): array
    {
        return array_map('trim', explode('|', trim(trim($fila), '|')));
    }

    /** La última celda de una fila: en docs/00 es el estado. */
    public static function ultimaCelda(string $fila): string
    {
        $celdas = self::celdas($fila);
        return $celdas[count($celdas) - 1];
    }

    /**
     * La primera celda de cada fila de datos de un texto (las que empiezan con «| `»).
     * @return list<string>
     */
    public static function primerasCeldasConCodigo(string $texto): array
    {
        $primeras = [];
        foreach (Markdown::lineas($texto) as $linea) {
            if (str_starts_with($linea, '| `')) {
                $primeras[] = self::celdas($linea)[0];
            }
        }
        return $primeras;
    }

    /**
     * Los nombres entre comillas invertidas con forma de tabla (`sensitive_event`, `send_log`).
     * @return list<string>
     */
    public static function nombres(string $texto): array
    {
        return Patron::unicos('/`([a-z]+(?:_[a-z]+)+|subscriptions)`/', $texto);
    }
}
