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
        if ($r < 0) {
            $r += 360.0;
        }
        // Un negativo diminuto (-1e-15) suma 360 y se redondea a 360 exacto: fuera de [0, 360) y con «30°» de grado.
        return $r >= 360.0 ? 0.0 : $r;
    }

    private static function comprobarFinito(float $valor, string $nombre): void
    {
        if (!is_finite($valor)) {
            throw new InvalidArgumentException("$nombre debe ser un número finito");
        }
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
        if ($mes < 1 || $mes > 12) {
            throw new InvalidArgumentException("mes debe estar entre 1 y 12, no $mes");
        }
        self::comprobarFinito($dia, 'dia');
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
        self::comprobarFinito($jd, 'jd');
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
        self::comprobarFinito($jd, 'jd');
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
        self::comprobarFinito($jd, 'jd');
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
     * El signo de una longitud tropical, o sideral (Lahiri) si se pide. Con el zodiaco sideral hace falta `$jdUT`: la
     * ayanamsa crece unos 50″ al año y sin la fecha el resultado sería un signo equivocado.
     *
     * @return array{signo: string, indice: int, grado: float}
     */
    public static function signoDeLongitud(float $longitud, string $sistema = 'tropical', ?float $jdUT = null): array
    {
        self::comprobarSistema($sistema);
        if (!is_finite($longitud)) {
            throw new InvalidArgumentException('longitud debe ser un número finito');
        }
        if ($sistema === 'sideral') {
            if ($jdUT === null || !is_finite($jdUT)) {
                throw new InvalidArgumentException('con el zodiaco sideral hace falta jdUT, el día juliano: la ayanamsa cambia con los años');
            }
        }
        $l = self::normalizar($longitud - ($sistema === 'sideral' ? self::ayanamsa((float) $jdUT) : 0.0));
        $indice = min(11, (int) floor($l / 30));
        return ['signo' => self::signos()[$indice], 'indice' => $indice, 'grado' => $l - $indice * 30];
    }

    /**
     * La incertidumbre declarada, en grados, de la longitud de un cuerpo en un día juliano: el error máximo medido contra
     * JPL Horizons en ese tramo de años, con holgura (ver «incertidumbre_grados» en datos/modelo.json).
     */
    public static function incertidumbre(string $cuerpo, float $jd): float
    {
        self::comprobarFinito($jd, 'jd');
        $tabla = self::modelo()['incertidumbre_grados'];
        if (!isset($tabla['por_cuerpo'][$cuerpo])) {
            throw new InvalidArgumentException("cuerpo desconocido: '$cuerpo'");
        }
        $lista = $tabla['por_cuerpo'][$cuerpo];
        $anio = self::anioDecimal($jd);
        $lim = $tabla['tramos_hasta_anio'];
        return (float) $lista[$anio < $lim[0] ? 0 : ($anio < $lim[1] ? 1 : ($anio < $lim[2] ? 2 : 3))];
    }

    /**
     * Qué tan cerca está una longitud (ya en el zodiaco que se use) del límite de su signo: los grados que le faltan al
     * límite más cercano y el signo que hay al otro lado.
     *
     * @return array{margen: float, vecino: string}
     */
    public static function margenDeSigno(float $longitud): array
    {
        self::comprobarFinito($longitud, 'longitud');
        $l = self::normalizar($longitud);
        $indice = min(11, (int) floor($l / 30));
        $grado = $l - $indice * 30;
        $cercaDelInicio = $grado < 15;
        return [
            'margen' => $cercaDelInicio ? $grado : 30 - $grado,
            'vecino' => self::signos()[$cercaDelInicio ? ($indice + 11) % 12 : ($indice + 1) % 12],
        ];
    }

    /**
     * La fase de la Luna a partir de las longitudes del Sol y de la Luna.
     *
     * @return array{fase: string, elongacion: float, iluminacion: float}
     */
    public static function faseLunar(float $lonSol, float $lonLuna): array
    {
        self::comprobarFinito($lonSol, 'lonSol');
        self::comprobarFinito($lonLuna, 'lonLuna');
        $elongacion = self::normalizar($lonLuna - $lonSol);
        return [
            'fase' => self::fases()[(int) floor(self::normalizar($elongacion + 22.5) / 45)],
            'elongacion' => $elongacion,
            'iluminacion' => (1 - cos($elongacion * self::RAD)) / 2,
        ];
    }

    /**
     * Todo para un instante (día juliano en UT): longitud, signo y grado de cada cuerpo, y la fase de la Luna. Cada cuerpo
     * trae además qué tan cerca está del límite de su signo («margen_grados», y el «signo_vecino» al otro lado) y «dudoso»:
     * verdadero si ese margen es menor que la incertidumbre del cálculo, o sea, si el signo real podría ser el vecino.
     *
     * @return array{jd: float, sistema: string, cuerpos: array<string, array{longitud: float, signo: string, grado: float, margen_grados: float, signo_vecino: string, incertidumbre_grados: float, dudoso: bool}>, luna: array{fase: string, elongacion: float, iluminacion: float}}
     */
    public static function posiciones(float $jdUT, string $sistema = 'tropical'): array
    {
        self::comprobarSistema($sistema);
        $lon = self::longitudes($jdUT);
        $cuerpos = [];
        foreach (self::cuerpos() as $c) {
            $g = self::signoDeLongitud($lon[$c], $sistema, $jdUT);
            $mostrada = self::normalizar($lon[$c] - ($sistema === 'sideral' ? self::ayanamsa($jdUT) : 0.0));
            $m = self::margenDeSigno($mostrada);
            $inc = self::incertidumbre($c, $jdUT);
            $cuerpos[$c] = [
                'longitud' => $mostrada,
                'signo' => $g['signo'],
                'grado' => $g['grado'],
                'margen_grados' => $m['margen'],
                'signo_vecino' => $m['vecino'],
                'incertidumbre_grados' => $inc,
                'dudoso' => $m['margen'] < $inc,
            ];
        }
        return ['jd' => $jdUT, 'sistema' => $sistema, 'cuerpos' => $cuerpos, 'luna' => self::faseLunar($lon['sol'], $lon['luna'])];
    }

    /**
     * Los signos por los que pasa cada cuerpo entre dos instantes, en orden de aparición, mirando cada hora. No basta
     * comparar el principio con el final: un planeta que cruza el límite de un signo y retrocede el mismo día (movimiento
     * retrógrado en la cúspide) empieza y termina en el mismo signo, pero estuvo en el otro.
     *
     * @return array<string, list<string>>
     */
    private static function signosDelDia(float $jdInicio, string $sistema): array
    {
        $signos = [];
        foreach (self::cuerpos() as $c) {
            $signos[$c] = [];
        }
        for ($h = 0; $h <= 24; $h++) {
            $jd = $h === 24 ? $jdInicio + 1 - 1e-9 : $jdInicio + $h / 24;
            $lon = self::longitudes($jd);
            foreach (self::cuerpos() as $c) {
                $s = self::signoDeLongitud($lon[$c], $sistema, $jd)['signo'];
                if (!in_array($s, $signos[$c], true)) {
                    $signos[$c][] = $s;
                }
            }
        }
        return $signos;
    }

    /** El año de «estilo antiguo» solo existe desde el año 1 d. C.; el mes y el día, como en validarFecha (que no mira si existe). */
    private static function comprobarFechaDeEstiloAntiguo(int $anio, int $mes, int $dia): void
    {
        if ($anio < 1) {
            throw new InvalidArgumentException("el año de estilo antiguo solo existe desde el año 1 d. C., no $anio");
        }
        if ($mes < 1 || $mes > 12) {
            throw new InvalidArgumentException("mes debe estar entre 1 y 12, no $mes");
        }
        if ($dia < 1 || $dia > 31) {
            throw new InvalidArgumentException("dia debe estar entre 1 y 31, no $dia");
        }
    }

    private static function antesDel25DeMarzo(int $mes, int $dia): bool
    {
        return $mes < 3 || ($mes === 3 && $dia < 25);
    }

    /**
     * El año moderno de una fecha escrita en «estilo antiguo», con el año empezando el 25 de marzo (Inglaterra y sus
     * colonias hasta 1751, Escocia hasta 1599, y otros lugares con otras fechas): el 1 de febrero de «1731» es, para el
     * calendario de hoy, el 1 de febrero de 1732. Del 25 de marzo al 31 de diciembre, el año es el mismo.
     */
    public static function anioDeEstiloAntiguo(int $anio, int $mes, int $dia): int
    {
        self::comprobarFechaDeEstiloAntiguo($anio, $mes, $dia);
        return self::antesDel25DeMarzo($mes, $dia) ? $anio + 1 : $anio;
    }

    /**
     * La doble fecha con que se anotaban los días de enero al 24 de marzo («1731/32»), o null si la fecha no la lleva. Solo
     * tiene sentido para fechas del calendario juliano escritas en un lugar donde el año empezaba el 25 de marzo.
     */
    public static function dobleFecha(int $anio, int $mes, int $dia): ?string
    {
        self::comprobarFechaDeEstiloAntiguo($anio, $mes, $dia);
        if (!self::antesDel25DeMarzo($mes, $dia)) {
            return null;
        }
        $siguiente = $anio + 1;
        $sufijo = $siguiente % 100 === 0 ? (string) $siguiente : substr('0' . ((($siguiente % 100) + 100) % 100), -2);
        return $anio . '/' . $sufijo;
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
        $sistema = $opciones['sistema'] ?? 'tropical';
        self::comprobarSistema($sistema);
        $zona = (float) ($opciones['zona'] ?? 0);
        if (!is_finite($zona) || $zona < -14 || $zona > 14) {
            throw new InvalidArgumentException('zona debe estar entre -14 y 14 horas');
        }
        $anioCalculo = $anio;
        if (isset($opciones['anioDesdeMarzo']) && !is_bool($opciones['anioDesdeMarzo'])) {
            throw new InvalidArgumentException('anioDesdeMarzo debe ser verdadero o falso');
        }
        if (($opciones['anioDesdeMarzo'] ?? false) === true) {
            self::comprobarCalendario($calendario);
            if ($calendario !== 'juliano') {
                throw new InvalidArgumentException("anioDesdeMarzo solo vale con el calendario 'juliano'");
            }
            $anioCalculo = self::anioDeEstiloAntiguo($anio, $mes, $dia);
        }
        $jd0 = self::validarFecha($anioCalculo, $mes, $dia, $calendario) - $zona / 24;
        $fechaCalculada = ['anio' => $anioCalculo, 'mes' => $mes, 'dia' => $dia, 'calendario' => $calendario];
        $hora = $opciones['hora'] ?? null;
        if ($hora !== null) {
            $hora = (float) $hora;
            if (!is_finite($hora) || $hora < 0 || $hora >= 24) {
                throw new InvalidArgumentException('hora debe estar entre 0 (incluida) y 24');
            }
            $uno = self::posiciones($jd0 + $hora / 24, $sistema);
            $uno['preciso'] = true;
            $uno['signos'] = [];
            foreach (self::cuerpos() as $c) {
                $uno['signos'][$c] = [$uno['cuerpos'][$c]['signo']];
            }
            $uno['fecha_calculada'] = $fechaCalculada;
            return $uno;
        }
        $mediodia = self::posiciones($jd0 + 0.5, $sistema);
        $mediodia['preciso'] = false;
        $mediodia['signos'] = self::signosDelDia($jd0, $sistema);
        $mediodia['fecha_calculada'] = $fechaCalculada;
        return $mediodia;
    }
}
