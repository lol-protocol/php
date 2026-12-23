<?php

declare(strict_types=1);

namespace Efemerides\Nucleo;

use InvalidArgumentException;

/**
 * Las posiciones de una fecha de calendario (no de un día juliano): valida la fecha y las opciones, la pasa a día juliano y
 * calcula el instante exacto, si hay hora, o el día entero, si no.
 */
final class PosicionesDeUnaFecha
{
    /**
     * Valida y completa las opciones, sin mirar la hora: sistema, zona y «anioDesdeMarzo» (verdadero o falso, nada más).
     *
     * @param array<string, mixed> $opciones
     * @return array{sistema: string, zona: float, anioDesdeMarzo: bool}
     */
    private static function leerOpciones(array $opciones): array
    {
        $sistema = $opciones['sistema'] ?? 'tropical';
        Validacion::comprobarSistema($sistema);
        $zona = (float) ($opciones['zona'] ?? 0);
        if (!is_finite($zona) || $zona < -14 || $zona > 14) {
            throw new InvalidArgumentException('zona debe estar entre -14 y 14 horas');
        }
        if (isset($opciones['anioDesdeMarzo']) && !is_bool($opciones['anioDesdeMarzo'])) {
            throw new InvalidArgumentException('anioDesdeMarzo debe ser verdadero o falso');
        }
        return ['sistema' => $sistema, 'zona' => $zona, 'anioDesdeMarzo' => ($opciones['anioDesdeMarzo'] ?? false) === true];
    }

    /** El año con que se calcula: el escrito, o el siguiente si es de «estilo antiguo» (solo con el calendario juliano). */
    private static function anioDeCalculo(int $anio, int $mes, int $dia, string $calendario, bool $anioDesdeMarzo): int
    {
        if (!$anioDesdeMarzo) {
            return $anio;
        }
        Validacion::comprobarCalendario($calendario);
        if ($calendario !== 'juliano') {
            throw new InvalidArgumentException("anioDesdeMarzo solo vale con el calendario 'juliano'");
        }
        return EstiloAntiguo::anioDeEstiloAntiguo($anio, $mes, $dia);
    }

    /** La hora local como número entre 0 (incluida) y 24, o null si no se dio. Lanza si está fuera. */
    private static function leerHora(mixed $hora): ?float
    {
        if ($hora === null) {
            return null;
        }
        $hora = (float) $hora;
        if (!is_finite($hora) || $hora < 0 || $hora >= 24) {
            throw new InvalidArgumentException('hora debe estar entre 0 (incluida) y 24');
        }
        return $hora;
    }

    /**
     * Las posiciones de una fecha. Con «hora» (0 a 24, hora local) y «zona» (horas de diferencia con UT: -5 para Colombia),
     * son las de ese instante. Sin hora, lo único honesto es el día entero: la Luna recorre unos 13° al día y puede
     * cambiar de signo, así que se devuelve la posición al mediodía local y los signos posibles («signos», uno solo si no
     * cambia ese día; se miran cada hora). «zona» es 0 si no se da. «sistema» es «tropical» (por omisión) o «sideral».
     *
     * «anioDesdeMarzo»: true dice que el año de la fecha se escribió con el año empezando el 25 de marzo («estilo antiguo»):
     * de enero al 24 de marzo se calcula para el año siguiente. Solo vale con el calendario juliano. La fecha con que se
     * calculó queda en «fecha_calculada». Tiene que ser verdadero o falso: cualquier otro tipo lanza (como en JS), en vez de
     * tomarse por verdadero o por falso según el lenguaje.
     *
     * @param array{hora?: float|int|null, zona?: float|int, sistema?: string, anioDesdeMarzo?: mixed} $opciones
     * @return array<string, mixed>
     */
    public static function posicionesDeUnaFecha(int $anio, int $mes, int $dia, string $calendario, array $opciones = []): array
    {
        $o = self::leerOpciones($opciones);
        $anioCalculo = self::anioDeCalculo($anio, $mes, $dia, $calendario, $o['anioDesdeMarzo']);
        $jdMedianoche = Calendario::validarFecha($anioCalculo, $mes, $dia, $calendario) - $o['zona'] / 24;
        $hora = self::leerHora($opciones['hora'] ?? null);
        $resultado = Posiciones::posiciones($jdMedianoche + ($hora ?? 12) / 24, $o['sistema']);
        $resultado['preciso'] = $hora !== null;
        // Con la hora exacta cada cuerpo está en un solo signo: la misma forma que signosDelDia(), con listas de uno.
        $resultado['signos'] = $hora !== null
            ? array_map(static fn (array $cuerpo): array => [$cuerpo['signo']], $resultado['cuerpos'])
            : Posiciones::signosDelDia($jdMedianoche, $o['sistema']);
        $resultado['fecha_calculada'] = ['anio' => $anioCalculo, 'mes' => $mes, 'dia' => $dia, 'calendario' => $calendario];
        return $resultado;
    }
}
