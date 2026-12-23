<?php

declare(strict_types=1);

namespace SignosZodiacales\Nucleo;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;

/** El animal y el año del calendario chino, y su nombre en cada idioma. Uso interno: la API es Zodiaco. */
final class Chino
{
    /** 1984 fue 甲子 (madera, rata): el ciclo de 60 años empieza en el año 4 de la era común. */
    private const ANIO_BASE = 4;

    /**
     * Ver Zodiaco::animalChinoDeFecha().
     *
     * @return array<string, mixed> Lo de animalChino() más «anio_lunar».
     */
    public static function animalChinoDeFecha(DateTimeInterface $fecha): array
    {
        $tabla = Datos::fechasAnioNuevo();
        $anio = (int) $fecha->format('Y');
        if (!isset($tabla[$anio])) {
            throw new InvalidArgumentException(sprintf(
                'solo hay fechas del Año Nuevo lunar de %d a %d, no de %d',
                min(array_keys($tabla)),
                max(array_keys($tabla)),
                $anio,
            ));
        }
        $anioLunar = Calendario::dia($fecha)->format('Y-m-d') >= $tabla[$anio] ? $anio : $anio - 1;
        return self::animalChino($anioLunar) + ['anio_lunar' => $anioLunar];
    }

    /**
     * Ver Zodiaco::animalChinoDeInstante().
     *
     * @return array<string, mixed>
     */
    public static function animalChinoDeInstante(DateTimeInterface $instante): array
    {
        $enChina = DateTimeImmutable::createFromInterface($instante)->setTimezone(new DateTimeZone('+08:00'));
        return self::animalChinoDeFecha($enChina);
    }

    /**
     * Ver Zodiaco::animalChino().
     *
     * @return array{signo: array<string, mixed>, tronco: array<string, string>, elemento_del_anio: string, polaridad: string}
     */
    public static function animalChino(int $anioLunar): array
    {
        $datos = Datos::cargarDatos();
        $chinos = Signos::signosDeTipo('chino');
        $tronco = $datos['troncos'][self::posicionEnElCiclo($anioLunar, 10)];
        return [
            'signo' => $chinos[self::posicionEnElCiclo($anioLunar, 12)],
            'tronco' => $tronco,
            'elemento_del_anio' => $tronco['elemento'],
            'polaridad' => $tronco['polaridad'],
        ];
    }

    /** Ver Zodiaco::nombreDelAnio(). */
    public static function nombreDelAnio(int $anioLunar, string $idioma): string
    {
        $datos = Datos::cargarDatos();
        if (!isset($datos['nombres_del_ciclo'][$idioma])) {
            throw new InvalidArgumentException("idioma desconocido: '$idioma'");
        }
        $regla = $datos['nombres_del_ciclo'][$idioma];
        $anio = self::animalChino($anioLunar);
        $elemento = $regla['elementos'][$anio['elemento_del_anio']] ?? $datos['terminos'][$anio['elemento_del_anio']][$idioma];
        $animal = $anio['signo']['nombres'][$idioma];
        $nombre = strtr($regla['plantilla'], [
            '{elemento}' => $elemento,
            '{animal}' => $animal,
            '{animal_minusculas}' => mb_strtolower($animal),
        ]);
        if (!empty($regla['elision'])) {
            // «Rat de Eau» → «Rat d'Eau», «Topo di Acqua» → «Topo d'Acqua».
            $nombre = preg_replace('/\b(?:de|di) (?=[AEIOUÉÈÊaeiouéèê])/u', "d'", $nombre);
        }
        return $nombre;
    }

    /** La posición (desde 0) de un año lunar en un ciclo de $largo: 10 troncos o 12 animales. */
    private static function posicionEnElCiclo(int $anioLunar, int $largo): int
    {
        return Calendario::modulo($anioLunar - self::ANIO_BASE, $largo);
    }

    /** @return list<int> Los años lunares entre $desde y $hasta (inclusive) que corresponden a un animal. */
    public static function aniosDelAnimal(string $idAnimal, int $desde, int $hasta): array
    {
        $indice = Signos::posicion('chino', $idAnimal);
        if ($indice === null) {
            throw new InvalidArgumentException("animal desconocido: '$idAnimal'");
        }
        $anios = [];
        for ($a = $desde; $a <= $hasta; $a++) {
            if (self::posicionEnElCiclo($a, 12) === $indice) {
                $anios[] = $a;
            }
        }
        return $anios;
    }
}
