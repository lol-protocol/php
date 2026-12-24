<?php

declare(strict_types=1);

namespace Efemerides\Nucleo;

/**
 * El movimiento de cada cuerpo en longitud: su velocidad y si va directo, retrocede (retrógrado) o está casi detenido. El
 * retroceso es aparente: es la Tierra, que adelanta al planeta o es adelantada por él. Port de js/nucleo/movimiento.js.
 */
final class Movimiento
{
    /** Medio paso, en días, con que se mide la velocidad. */
    private const MEDIO_PASO = 0.5;
    /** Un astro que cambia de sentido a menos de estos días se da por «casi detenido»: el cálculo no fija el momento exacto. */
    private const DIAS_CASI_DETENIDO = 1;

    /**
     * `$otro` si se puede comparar con `$jd`, o `$jd` si no: fuera del rango no hay datos, y al pasar de una tabla del JPL a
     * la otra (1800 y 2050) la longitud da un salto que parecería un retroceso.
     */
    private static function vecinoComparable(float $jd, float $otro): float
    {
        if ($otro < Calendario::jdMinimo() || $otro > Calendario::jdMaximo()) {
            return $jd;
        }
        $mismaTabla = Planetas::usaTabla1En(Tiempo::siglosDesdeJ2000($jd)) === Planetas::usaTabla1En(Tiempo::siglosDesdeJ2000($otro));
        return $mismaTabla ? $otro : $jd;
    }

    /**
     * La velocidad en longitud de cada cuerpo, en grados por día: negativa si retrocede.
     *
     * @return array<string, float>
     */
    private static function velocidades(float $jdUT): array
    {
        $desde = self::vecinoComparable($jdUT, $jdUT - self::MEDIO_PASO);
        $hasta = self::vecinoComparable($jdUT, $jdUT + self::MEDIO_PASO);
        $antes = Posiciones::longitudes($desde);
        $despues = Posiciones::longitudes($hasta);
        $resultado = [];
        foreach (Modelo::cuerpos() as $cuerpo) {
            $resultado[$cuerpo] = Matematicas::giroCorto($antes[$cuerpo], $despues[$cuerpo]) / ($hasta - $desde);
        }
        return $resultado;
    }

    /**
     * Hacia dónde se mueve cada cuerpo visto desde la Tierra. El estado es «directo», «retrogrado» (parece retroceder) o
     * «estacionario» (cambia de sentido en un día o menos). El Sol y la Luna van siempre directos.
     *
     * @return array<string, array{velocidad: float, estado: string}>
     */
    public static function movimientos(float $jdUT): array
    {
        Calendario::comprobarDiaJulianoEnRango($jdUT);
        $ahora = self::velocidades($jdUT);
        $antes = self::velocidades(max(Calendario::jdMinimo(), $jdUT - self::DIAS_CASI_DETENIDO));
        $despues = self::velocidades(min(Calendario::jdMaximo(), $jdUT + self::DIAS_CASI_DETENIDO));
        $resultado = [];
        foreach (Modelo::cuerpos() as $cuerpo) {
            $cambia = ($antes[$cuerpo] < 0) !== ($despues[$cuerpo] < 0);
            $estado = $cambia ? 'estacionario' : ($ahora[$cuerpo] < 0 ? 'retrogrado' : 'directo');
            $resultado[$cuerpo] = ['velocidad' => $ahora[$cuerpo], 'estado' => $estado];
        }
        return $resultado;
    }
}
