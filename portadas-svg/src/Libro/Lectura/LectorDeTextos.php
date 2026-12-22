<?php

declare(strict_types=1);

namespace PortadasSvg\Libro\Lectura;

use PortadasSvg\Libro\Campos;
use PortadasSvg\Libro\Ficha;
use PortadasSvg\Libro\Textos;

/**
 * Los textos de un libro, con el largo máximo de cada uno y la ficha que rellena lo que quedó vacío, y las clasificaciones (tradición y categoría) que se buscan en un catálogo.
 */
final class LectorDeTextos
{
    /** Largo máximo de cada texto, en caracteres: pasarse casi seguro es un texto pegado en la celda equivocada. */
    public const MAXIMOS = [
        'titulo' => 300, 'subtitulo' => 300, 'autor' => 200, 'traductor' => 200, 'editorial' => 200, 'coleccion' => 200,
        'isbn' => 40, 'issn' => 20, 'complemento' => 10, 'epoca' => 100, 'cita' => 1000, 'contratapa' => 5000, 'solapa_contratapa' => 3000, 'solapa_portada' => 3000,
    ];
    public const MAXIMO_POR_DEFECTO = 200;

    /**
     * Los textos del libro. Lo que se escribe a mano manda; la ficha rellena solo lo que quedó vacío, y solo si hay datos
     * con los que armarla.
     *
     * @param array{slug: string, nombre: string}|null $tradicion
     * @param array{slug: string, nombre: string, familia: string, tono: int}|null $categoria
     */
    public static function leer(Campos $campos, string $titulo, string $autor, ?array $tradicion, ?array $categoria, string $idioma): Textos
    {
        $subtitulo = self::texto($campos, 'subtitulo');
        $traductor = self::texto($campos, 'traductor');
        $cita = self::texto($campos, 'cita');
        $paginas = $campos->tiene('paginas') && (is_int($campos->crudo('paginas')) || is_float($campos->crudo('paginas'))) ? (int) $campos->crudo('paginas') : null;
        $ficha = new Ficha($titulo, $subtitulo, $autor, $traductor, self::texto($campos, 'epoca'), $cita, $tradicion, $categoria, $paginas, $idioma);
        $hayFicha = $ficha->hayDatos();

        return new Textos(
            titulo: $titulo,
            subtitulo: $subtitulo,
            autor: $autor,
            traductor: $traductor,
            editorial: self::texto($campos, 'editorial'),
            coleccion: self::texto($campos, 'coleccion'),
            isbn: self::texto($campos, 'isbn'),
            contratapa: self::texto($campos, 'contratapa', $hayFicha ? $ficha->contratapa() : ''),
            solapaContratapa: self::texto($campos, 'solapa_contratapa', $hayFicha ? $ficha->solapaContratapa() : ''),
            solapaPortada: self::texto($campos, 'solapa_portada', $hayFicha ? $ficha->solapaPortada() : ''),
            cita: $cita,
            volumen: self::texto($campos, 'volumen'),
            issn: self::texto($campos, 'issn'),
            complemento: self::texto($campos, 'complemento'),
        );
    }

    /** Un texto del libro, con el largo máximo que le toca (ver `MAXIMOS`). */
    public static function texto(Campos $campos, string $campo, string $defecto = ''): string
    {
        return $campos->cadena($campo, $defecto, self::MAXIMOS[$campo] ?? self::MAXIMO_POR_DEFECTO);
    }

    /**
     * Busca en un catálogo lo que el libro dice en `$campo`, o null si no dice nada.
     *
     * @template T of array{slug: string, nombre: string}
     * @param callable(string): T $buscar
     * @return T|null
     */
    public static function clasificacion(Campos $campos, string $campo, callable $buscar): ?array
    {
        $clave = self::texto($campos, $campo);
        if ($clave === '') {
            return null;
        }
        try {
            return $buscar($clave);
        } catch (\InvalidArgumentException $error) {
            throw $campos->error("'$campo': " . $error->getMessage());
        }
    }

    /** El idioma del libro como código BCP 47 (`es`, `en`, `pt-BR`); `es` si no se da. */
    public static function idioma(Campos $campos): string
    {
        $idioma = self::texto($campos, 'idioma', 'es');
        if (preg_match('/^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$/D', $idioma) !== 1) {
            throw $campos->error("'idioma' debe ser un código como es, en o pt-BR.");
        }

        return $idioma;
    }
}
