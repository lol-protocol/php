<?php

declare(strict_types=1);

namespace Efemerides;

use InvalidArgumentException;
use RuntimeException;

/**
 * Port a PHP de js/efemerides.js: dónde estaban el Sol, la Luna y los planetas en una fecha, con un error de una
 * fracción de grado (menos de 1° entre 3000 a. C. y 3000 d. C.; ver el README). Lee datos/modelo.json, el mismo que usa JS.
 *
 * Las respuestas coinciden con las de JS: lo comprueba pruebas/ejecutar.php con datos/vectores.json. Ante una entrada
 * no válida lanza InvalidArgumentException (y TypeError si el tipo es otro, con strict_types).
 *
 * Los años son astronómicos (con año 0: 1 a. C. = 0). No es una lectura astrológica: son posiciones astronómicas.
 *
 * Aviso de privacidad: para personas vivas el cálculo se hace en el navegador (js/), sin que la fecha llegue a ningún
 * servidor. Este port es para el lado del servidor: úsalo con fechas de personas fallecidas o con datos ya de la casa,
 * no para recibir fechas de nacimiento de personas vivas.
 */
final class Efemerides
{
    public const ANIO_MINIMO = -3000;
    public const ANIO_MAXIMO = 3000;
    public const CALENDARIOS = ['juliano', 'gregoriano'];
    public const SISTEMAS = ['tropical', 'sideral'];
    /** El día juliano de 1582-10-15 (gregoriano): el primer día de la reforma. */
    public const JD_REFORMA = 2299160.5;

    private const RAD = M_PI / 180;
    private const J2000 = 2451545.0;
    private const DIAS_POR_SIGLO = 36525.0;

    /** @var array<string, mixed>|null */
    private static ?array $modelo = null;

    /** @return array<string, mixed> */
    private static function modelo(): array
    {
        if (self::$modelo === null) {
            $ruta = __DIR__ . '/../../datos/modelo.json';
            $texto = @file_get_contents($ruta);
            if ($texto === false) {
                throw new RuntimeException("no se puede leer $ruta");
            }
            /** @var array<string, mixed> $modelo */
            $modelo = json_decode($texto, true, 512, JSON_THROW_ON_ERROR);
            self::$modelo = $modelo;
        }
        return self::$modelo;
    }

    /** @return list<string> */
    public static function cuerpos(): array
    {
        return self::modelo()['cuerpos'];
    }

    /** @return list<string> */
    public static function signos(): array
    {
        return self::modelo()['signos'];
    }

    /** @return list<string> */
    public static function fases(): array
    {
        return self::modelo()['fases'];
    }

    public static function version(): string
    {
        return self::modelo()['version'];
    }

    private static function normalizar(float $grados): float
    {
        $r = fmod($grados, 360.0);
        return $r < 0 ? $r + 360.0 : $r;
    }

    /** @param list<float|int> $c */
    private static function polinomio(array $c, float $t): float
    {
        $r = 0.0;
        for ($i = count($c) - 1; $i >= 0; $i--) {
            $r = $r * $t + $c[$i];
        }
        return $r;
    }

    private static function comprobarCalendario(string $calendario): void
    {
        if (!in_array($calendario, self::CALENDARIOS, true)) {
            throw new InvalidArgumentException("calendario debe ser 'juliano' o 'gregoriano', no '$calendario'");
        }
    }

    private static function comprobarSistema(string $sistema): void
    {
        if (!in_array($sistema, self::SISTEMAS, true)) {
            throw new InvalidArgumentException("sistema debe ser 'tropical' o 'sideral', no '$sistema'");
        }
    }

    /** Año astronómico desde un año «a. C.» («aC») o «d. C.» («dC»): 1 a. C. es el año 0. */
    public static function anioAstronomico(int $anio, string $era): int
    {
        if ($anio < 1) {
            throw new InvalidArgumentException('anio debe ser 1 o más (la era se indica aparte)');
        }
        return match ($era) {
            'dC' => $anio,
            'aC' => 1 - $anio,
            default => throw new InvalidArgumentException("era debe ser 'aC' o 'dC', no '$era'"),
        };
    }

    /** El día juliano (a las 0 h UT del día dado; con decimales en el día, la hora) de una fecha de un calendario. */
    public static function diaJuliano(int $anio, int $mes, float $dia, string $calendario): float
    {
        self::comprobarCalendario($calendario);
        $a = $anio;
        $m = $mes;
        if ($m <= 2) {
            $a -= 1;
            $m += 12;
        }
        $b = 0.0;
        if ($calendario === 'gregoriano') {
            $s = floor($a / 100);
            $b = 2 - $s + floor($s / 4);
        }
        return floor(365.25 * ($a + 4716)) + floor(30.6001 * ($m + 1)) + $dia + $b - 1524.5;
    }

    /**
     * La fecha de un día juliano en un calendario: ['anio' => int, 'mes' => int, 'dia' => float] con el día fraccionario.
     *
     * @return array{anio: int, mes: int, dia: float}
     */
    public static function fechaDeDiaJuliano(float $jd, string $calendario): array
    {
        self::comprobarCalendario($calendario);
        $z = floor($jd + 0.5);
        $f = $jd + 0.5 - $z;
        $a = $z;
        if ($calendario === 'gregoriano') {
            $alfa = floor(($z - 1867216.25) / 36524.25);
            $a = $z + 1 + $alfa - floor($alfa / 4);
        }
        $b = $a + 1524;
        $c = floor(($b - 122.1) / 365.25);
        $d = floor(365.25 * $c);
        $e = floor(($b - $d) / 30.6001);
        $dia = $b - $d - floor(30.6001 * $e) + $f;
        $mes = (int) ($e < 14 ? $e - 1 : $e - 13);
        return ['anio' => (int) ($mes > 2 ? $c - 4716 : $c - 4715), 'mes' => $mes, 'dia' => $dia];
    }

    /**
     * Comprueba que la fecha existe en ese calendario (el 29 de febrero de 1900 existe en el juliano y no en el gregoriano;
     * el 31 de abril no existe en ninguno) y que cae en el rango que cubren las tablas. Devuelve el día juliano de sus 0 h.
     */
    public static function validarFecha(int $anio, int $mes, int $dia, string $calendario): float
    {
        self::comprobarCalendario($calendario);
        if ($anio < self::ANIO_MINIMO || $anio > self::ANIO_MAXIMO) {
            throw new InvalidArgumentException('anio debe estar entre ' . self::ANIO_MINIMO . ' y ' . self::ANIO_MAXIMO . " (año astronómico), no $anio");
        }
        if ($mes < 1 || $mes > 12) {
            throw new InvalidArgumentException("mes debe estar entre 1 y 12, no $mes");
        }
        if ($dia < 1 || $dia > 31) {
            throw new InvalidArgumentException("dia debe estar entre 1 y 31, no $dia");
        }
        $jd = self::diaJuliano($anio, $mes, (float) $dia, $calendario);
        $vuelta = self::fechaDeDiaJuliano($jd, $calendario);
        if ($vuelta['anio'] !== $anio || $vuelta['mes'] !== $mes || $vuelta['dia'] !== (float) $dia) {
            throw new InvalidArgumentException("el $dia/$mes/$anio no existe en el calendario $calendario");
        }
        return $jd;
    }

    /**
     * La misma fecha en el otro calendario (o en el mismo: la devuelve igual).
     *
     * @return array{anio: int, mes: int, dia: int}
     */
    public static function convertirFecha(int $anio, int $mes, int $dia, string $desde, string $hacia): array
    {
        $jd = self::validarFecha($anio, $mes, $dia, $desde);
        $f = self::fechaDeDiaJuliano($jd, $hacia);
        return ['anio' => $f['anio'], 'mes' => $f['mes'], 'dia' => (int) round($f['dia'])];
    }

    private static function anioDecimal(float $jd): float
    {
        return 2000 + ($jd - self::J2000) / 365.25;
    }

    /** ΔT = TT − UT en segundos: la parábola de largo plazo de Morrison y Stephenson. */
    public static function deltaT(float $jd): float
    {
        $t = (self::anioDecimal($jd) - 1820) / 100;
        return -20 + 32 * $t * $t;
    }

    private static function ecuacionDeKepler(float $mGrados, float $e): float
    {
        $m = $mGrados * self::RAD;
        $u = $m + $e * sin($m);
        for ($i = 0; $i < 50; $i++) {
            $d = ($m - ($u - $e * sin($u))) / (1 - $e * cos($u));
            $u += $d;
            if (abs($d) < 1e-12) {
                break;
            }
        }
        return $u;
    }

    /**
     * Posición heliocéntrica (x, y, z) de un cuerpo en la eclíptica media de J2000, en ua.
     *
     * @return array{x: float, y: float, z: float}
     */
    private static function vectorHeliocentrico(string $nombre, float $t): array
    {
        $modelo = self::modelo();
        $usaTabla1 = $t >= $modelo['tabla1']['desde_T'] && $t <= $modelo['tabla1']['hasta_T'];
        $el = ($usaTabla1 ? $modelo['tabla1']['elementos'] : $modelo['tabla2']['elementos'])[$nombre];
        $v = [];
        foreach ($modelo['orden_elementos'] as $k) {
            $v[$k] = $el[$k][0] + $el[$k][1] * $t;
        }
        $omega = $v['varpi'] - $v['Omega'];
        $anomalia = $v['L'] - $v['varpi'];
        if (!$usaTabla1 && isset($modelo['tabla2']['terminos_m'][$nombre])) {
            $x = $modelo['tabla2']['terminos_m'][$nombre];
            $anomalia += $x['b'] * $t * $t + $x['c'] * cos($x['f'] * $t * self::RAD) + $x['s'] * sin($x['f'] * $t * self::RAD);
        }
        $anomalia = fmod(fmod($anomalia + 180, 360) + 360, 360) - 180;
        $u = self::ecuacionDeKepler($anomalia, $v['e']);
        $xp = $v['a'] * (cos($u) - $v['e']);
        $yp = $v['a'] * sqrt(1 - $v['e'] * $v['e']) * sin($u);
        $cw = cos($omega * self::RAD);
        $sw = sin($omega * self::RAD);
        $cO = cos($v['Omega'] * self::RAD);
        $sO = sin($v['Omega'] * self::RAD);
        $ci = cos($v['I'] * self::RAD);
        $si = sin($v['I'] * self::RAD);
        return [
            'x' => ($cw * $cO - $sw * $sO * $ci) * $xp + (-$sw * $cO - $cw * $sO * $ci) * $yp,
            'y' => ($cw * $sO + $sw * $cO * $ci) * $xp + (-$sw * $sO + $cw * $cO * $ci) * $yp,
            'z' => ($sw * $si) * $xp + ($cw * $si) * $yp,
        ];
    }

    private static function precesion(float $t): float
    {
        $p = self::modelo()['precesion_segundos'];
        return ($p[0] * $t + $p[1] * $t * $t) / 3600;
    }

    /** Longitud eclíptica tropical de la Luna (equinoccio de la fecha) para $t siglos TT desde J2000. */
    private static function longitudLuna(float $t): float
    {
        $modelo = self::modelo();
        $L = $modelo['luna'];
        $media = self::polinomio($L['media'], $t);
        $d = self::polinomio($L['d'], $t) * self::RAD;
        $m = self::polinomio($L['m'], $t) * self::RAD;
        $mp = self::polinomio($L['mp'], $t) * self::RAD;
        $f = self::polinomio($L['f'], $t) * self::RAD;
        $e = self::polinomio($L['excentricidad'], $t);
        $suma = 0.0;
        foreach ($modelo['terminos_lunares'] as $x) {
            $suma += $x[4] * ($e ** abs($x[1])) * sin($x[0] * $d + $x[1] * $m + $x[2] * $mp + $x[3] * $f);
        }
        $suma += $L['aditivos'][0] * sin(($L['a1'][0] + $L['a1'][1] * $t) * self::RAD)
            + $L['aditivos'][1] * sin($media * self::RAD - $f)
            + $L['aditivos'][2] * sin(($L['a2'][0] + $L['a2'][1] * $t) * self::RAD);
        return self::normalizar($media + $suma / 1e6);
    }

    /** Distancia entre el equinoccio tropical y el origen sideral (ayanamsa de Lahiri), en grados. */
    public static function ayanamsa(float $jd): float
    {
        $a = self::modelo()['ayanamsa_lahiri'];
        return $a['j2000'] + ($jd - self::J2000) / 365.25 * $a['por_anio_segundos'] / 3600;
    }

    private static function comprobarDiaJuliano(float $jd): void
    {
        if (!is_finite($jd)) {
            throw new InvalidArgumentException('jd debe ser un número finito');
        }
        // Los límites cubren el primer día de ANIO_MINIMO y el último de ANIO_MAXIMO en los dos calendarios (que ahí se
        // llevan decenas de días), y dos o tres días más para la hora y el huso (hasta 14 h).
        $minimo = min(self::diaJuliano(self::ANIO_MINIMO, 1, 1.0, 'juliano'), self::diaJuliano(self::ANIO_MINIMO, 1, 1.0, 'gregoriano')) - 2;
        $maximo = max(self::diaJuliano(self::ANIO_MAXIMO, 12, 31.0, 'juliano'), self::diaJuliano(self::ANIO_MAXIMO, 12, 31.0, 'gregoriano')) + 3;
        if ($jd < $minimo || $jd > $maximo) {
            throw new InvalidArgumentException('la fecha debe estar entre los años ' . self::ANIO_MINIMO . ' y ' . self::ANIO_MAXIMO);
        }
    }

    /**
     * Las longitudes eclípticas tropicales (0 a 360°) del Sol, la Luna y los siete planetas en un día juliano en tiempo
     * universal. Son geocéntricas y aparentes, salvo la nutación y la aberración (menos de 0,01°).
     *
     * @return array<string, float>
     */
    public static function longitudes(float $jdUT): array
    {
        self::comprobarDiaJuliano($jdUT);
        $t = ($jdUT + self::deltaT($jdUT) / 86400 - self::J2000) / self::DIAS_POR_SIGLO;
        $p = self::precesion($t);
        $tierra = self::vectorHeliocentrico('tierra_luna', $t);
        $r = [
            'sol' => self::normalizar(atan2(-$tierra['y'], -$tierra['x']) / self::RAD + $p),
            'luna' => self::longitudLuna($t),
        ];
        foreach (['mercurio', 'venus', 'marte', 'jupiter', 'saturno', 'urano', 'neptuno'] as $c) {
            $v = self::vectorHeliocentrico($c, $t);
            $r[$c] = self::normalizar(atan2($v['y'] - $tierra['y'], $v['x'] - $tierra['x']) / self::RAD + $p);
        }
        return $r;
    }

    /**
     * El signo de una longitud tropical, o sideral (Lahiri) si se pide.
     *
     * @return array{signo: string, indice: int, grado: float}
     */
    public static function signoDeLongitud(float $longitud, string $sistema = 'tropical', float $jdUT = self::J2000): array
    {
        self::comprobarSistema($sistema);
        $l = self::normalizar($longitud - ($sistema === 'sideral' ? self::ayanamsa($jdUT) : 0.0));
        $indice = min(11, (int) floor($l / 30));
        return ['signo' => self::signos()[$indice], 'indice' => $indice, 'grado' => $l - $indice * 30];
    }

    /**
     * La fase de la Luna a partir de las longitudes del Sol y de la Luna.
     *
     * @return array{fase: string, elongacion: float, iluminacion: float}
     */
    public static function faseLunar(float $lonSol, float $lonLuna): array
    {
        $elongacion = self::normalizar($lonLuna - $lonSol);
        return [
            'fase' => self::fases()[(int) floor(self::normalizar($elongacion + 22.5) / 45)],
            'elongacion' => $elongacion,
            'iluminacion' => (1 - cos($elongacion * self::RAD)) / 2,
        ];
    }

    /**
     * Todo para un instante (día juliano en UT): longitud, signo y grado de cada cuerpo, y la fase de la Luna.
     *
     * @return array{jd: float, sistema: string, cuerpos: array<string, array{longitud: float, signo: string, grado: float}>, luna: array{fase: string, elongacion: float, iluminacion: float}}
     */
    public static function posiciones(float $jdUT, string $sistema = 'tropical'): array
    {
        self::comprobarSistema($sistema);
        $lon = self::longitudes($jdUT);
        $cuerpos = [];
        foreach (self::cuerpos() as $c) {
            $g = self::signoDeLongitud($lon[$c], $sistema, $jdUT);
            $cuerpos[$c] = [
                'longitud' => self::normalizar($lon[$c] - ($sistema === 'sideral' ? self::ayanamsa($jdUT) : 0.0)),
                'signo' => $g['signo'],
                'grado' => $g['grado'],
            ];
        }
        return ['jd' => $jdUT, 'sistema' => $sistema, 'cuerpos' => $cuerpos, 'luna' => self::faseLunar($lon['sol'], $lon['luna'])];
    }

    /**
     * Las posiciones de una fecha. Con «hora» (0 a 24, hora local) y «zona» (horas de diferencia con UT: -5 para Colombia),
     * son las de ese instante. Sin hora, lo único honesto es el día entero: la Luna recorre unos 13° al día y puede
     * cambiar de signo, así que se devuelve la posición al mediodía local y los signos posibles («signos», uno solo si no
     * cambia ese día). «zona» es 0 si no se da. «sistema» es «tropical» (por omisión) o «sideral».
     *
     * @param array{hora?: float|int|null, zona?: float|int, sistema?: string} $opciones
     * @return array<string, mixed>
     */
    public static function posicionesDeUnaFecha(int $anio, int $mes, int $dia, string $calendario, array $opciones = []): array
    {
        $sistema = $opciones['sistema'] ?? 'tropical';
        self::comprobarSistema($sistema);
        $zona = (float) ($opciones['zona'] ?? 0);
        if (!is_finite($zona) || $zona < -14 || $zona > 14) {
            throw new InvalidArgumentException('zona debe estar entre -14 y 14 horas');
        }
        $jd0 = self::validarFecha($anio, $mes, $dia, $calendario) - $zona / 24;
        $hora = $opciones['hora'] ?? null;
        $cuerpos = self::cuerpos();
        if ($hora !== null) {
            $hora = (float) $hora;
            if (!is_finite($hora) || $hora < 0 || $hora >= 24) {
                throw new InvalidArgumentException('hora debe estar entre 0 (incluida) y 24');
            }
            $uno = self::posiciones($jd0 + $hora / 24, $sistema);
            $uno['preciso'] = true;
            $uno['signos'] = [];
            foreach ($cuerpos as $c) {
                $uno['signos'][$c] = [$uno['cuerpos'][$c]['signo']];
            }
            return $uno;
        }
        $mediodia = self::posiciones($jd0 + 0.5, $sistema);
        $inicio = self::posiciones($jd0, $sistema);
        $fin = self::posiciones($jd0 + 1 - 1e-9, $sistema);
        $mediodia['preciso'] = false;
        $mediodia['signos'] = [];
        foreach ($cuerpos as $c) {
            $s = [$inicio['cuerpos'][$c]['signo']];
            if ($fin['cuerpos'][$c]['signo'] !== $s[0]) {
                $s[] = $fin['cuerpos'][$c]['signo'];
            }
            $mediodia['signos'][$c] = $s;
        }
        return $mediodia;
    }
}
