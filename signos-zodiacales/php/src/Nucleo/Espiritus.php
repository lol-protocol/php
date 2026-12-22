<?php

declare(strict_types=1);

namespace SignosZodiacales\Nucleo;

use DateTimeInterface;
use InvalidArgumentException;
use SignosZodiacales\Zodiaco;

/** Los 72 ángeles del Shem ha-Mephorash y los 72 demonios de la Goetia. Cada uno se atribuye a un tramo de 5° del zodiaco tropical: seis por signo, desde Aries; cada signo se parte en seis tramos de fechas casi iguales (los primeros se llevan el día que sobre en los signos de 31 o 32 días), los mismos todos los años. Un ángel y el demonio del mismo número comparten tramo. Uso interno: la API es Zodiaco. */
final class Espiritus
{
    /**
     * Ver Zodiaco::tramosDeEspiritus().
     *
     * @deprecated desde 1.3.1: antes elegía el año de las fechas y ahora no cambia nada.
     *
     * @return list<array{0: array{0: int, 1: int}, 1: array{0: int, 1: int}}>
     */
    public static function tramosDeEspiritus(string $idSigno, ?int $anio = null): array
    {
        return Tramos::tramosDelSigno(Signos::signoOccidentalPorId($idSigno), 'tropical', Tramos::largosDeTramos(...));
    }

    /**
     * Ver Zodiaco::angelDeFecha().
     *
     * @return array{angel: array<string, mixed>, signo: array<string, mixed>, coro: string, tramo: array<int, array<int, int>>}
     */
    public static function angelDeFecha(DateTimeInterface $fecha): array
    {
        [$numero, $signo, $tramo] = self::espirituDeFecha($fecha);
        return [
            'angel' => Datos::cargarEspiritus()['angeles'][$numero - 1],
            'signo' => $signo,
            'coro' => Zodiaco::CHOROS[intdiv($numero - 1, 8)],
            'tramo' => $tramo,
        ];
    }

    /** Ver Zodiaco::claveDeNombre(). */
    public static function claveDeNombre(string $nombre): string
    {
        $minusculas = mb_strtolower($nombre, 'UTF-8');
        if (class_exists(\Normalizer::class)) {
            $minusculas = \Normalizer::normalize($minusculas, \Normalizer::FORM_KD) ?: $minusculas;
        }
        return (string) preg_replace('/[^a-z]/', '', $minusculas);
    }

    /**
     * Ver Zodiaco::espirituPorNombre().
     *
     * @return array{tipo: string, entrada: array<string, mixed>}|null
     */
    public static function espirituPorNombre(string $nombre): ?array
    {
        $clave = self::claveDeNombre($nombre);
        if ($clave === '') {
            return null;
        }
        $datos = Datos::cargarEspiritus();
        foreach (['angel' => $datos['angeles'], 'demonio' => $datos['demonios']] as $tipo => $lista) {
            foreach ($lista as $entrada) {
                foreach ([$entrada['nombre'], ...($entrada['alias'] ?? [])] as $candidato) {
                    if (self::claveDeNombre($candidato) === $clave) {
                        return ['tipo' => $tipo, 'entrada' => $entrada];
                    }
                }
            }
        }
        return null;
    }

    /**
     * Ver Zodiaco::demonioDeFecha().
     *
     * @return array{demonio: array<string, mixed>, signo: array<string, mixed>, tramo: array<int, array<int, int>>}
     */
    public static function demonioDeFecha(DateTimeInterface $fecha): array
    {
        [$numero, $signo, $tramo] = self::espirituDeFecha($fecha);
        return ['demonio' => Datos::cargarEspiritus()['demonios'][$numero - 1], 'signo' => $signo, 'tramo' => $tramo];
    }

    /** Ver Zodiaco::cualidadesDe(). */
    public static function cualidadesDe(string $tipo, int $numero, string $idioma): string
    {
        if (!in_array($tipo, Zodiaco::TIPOS_DE_ESPIRITU, true)) {
            throw new InvalidArgumentException("tipo debe ser uno de angel, demonio, no '$tipo'");
        }
        if ($numero < 1 || $numero > 72) {
            throw new InvalidArgumentException("numero debe estar entre 1 y 72, no $numero");
        }
        $esp = Datos::cargarEspiritus();
        return Frases::fraseDe($esp[$tipo === 'angel' ? 'angeles' : 'demonios'], 'numero', $numero, $idioma, [$esp['cualidades']], $esp['terminos'], $tipo);
    }

    /**
     * El número (1–72), el signo y el tramo de una fecha, en el zodiaco tropical.
     *
     * @return array{0: int, 1: array<string, mixed>, 2: array{0: array{0: int, 1: int}, 1: array{0: int, 1: int}}}
     */
    private static function espirituDeFecha(DateTimeInterface $fecha): array
    {
        $signo = Occidental::signoOccidental($fecha, 'tropical');
        $tramos = Tramos::tramosDelSigno($signo, 'tropical', Tramos::largosDeTramos(...));
        $k = Tramos::tramoQueContiene($fecha, $tramos);
        $posicion = (int) array_search($signo['id'], array_column(Signos::occidentales(), 'id'), true);
        return [$posicion * 6 + $k + 1, $signo, $tramos[$k]];
    }
}
