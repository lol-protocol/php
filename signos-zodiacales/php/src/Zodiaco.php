<?php

declare(strict_types=1);

namespace SignosZodiacales;

use DateTimeInterface;
use SignosZodiacales\Nucleo\Arboles;
use SignosZodiacales\Nucleo\Calendario;
use SignosZodiacales\Nucleo\Chino;
use SignosZodiacales\Nucleo\Compatibilidad;
use SignosZodiacales\Nucleo\Datos;
use SignosZodiacales\Nucleo\Espiritus;
use SignosZodiacales\Nucleo\Frases;
use SignosZodiacales\Nucleo\Luna;
use SignosZodiacales\Nucleo\Numerologia;
use SignosZodiacales\Nucleo\Occidental;
use SignosZodiacales\Nucleo\Signos;
use SignosZodiacales\Nucleo\Tramos;

require_once __DIR__ . '/Nucleo/Validacion.php';
require_once __DIR__ . '/Nucleo/Datos.php';
require_once __DIR__ . '/Nucleo/Calendario.php';
require_once __DIR__ . '/Nucleo/Tramos.php';
require_once __DIR__ . '/Nucleo/Signos.php';
require_once __DIR__ . '/Nucleo/Occidental.php';
require_once __DIR__ . '/Nucleo/Chino.php';
require_once __DIR__ . '/Nucleo/Compatibilidad.php';
require_once __DIR__ . '/Nucleo/Espiritus.php';
require_once __DIR__ . '/Nucleo/Frases.php';
require_once __DIR__ . '/Nucleo/Arboles.php';
require_once __DIR__ . '/Nucleo/Luna.php';
require_once __DIR__ . '/Nucleo/Numerologia.php';

/**
 * Port a PHP de zodiaco.py: el signo occidental de una fecha y el animal chino de un año, desde
 * datos/signos.json. Las funciones devuelven los arrays de los datos tal cual y lanzan excepción ante
 * una entrada no válida (InvalidArgumentException; TypeError si el tipo es otro, con strict_types).
 *
 * Las respuestas coinciden con las de Python: lo comprueba pruebas/ejecutar.php con datos/vectores.json.
 *
 * Esta clase es solo la API: cada método llama a la clase de Nucleo/ que lo hace (Occidental, Chino, Espiritus,
 * Arboles, Luna, Numerologia…), que son de uso interno.
 *
 * Sin Composer, pero necesita la extensión mbstring (mb_strtolower, mb_substr y mb_strtoupper); intl es
 * opcional y solo la usa claveDeNombre() para quitar acentos. En Ubuntu, mbstring es el paquete php-mbstring.
 *
 * Las fechas son DateTimeInterface y se toman por su día en su propio huso (la hora no cuenta), salvo en
 * animalChinoDeInstante(), que las pasa a la hora de China. PHP no distingue una fecha «sin huso» de otra
 * con huso, como sí hace Python con date y datetime; por eso son dos funciones.
 */
final class Zodiaco
{
    public const SISTEMAS = ['tropical', 'sideral'];

    /** Orden caldeo de los siete astros: regentes de los 36 decanatos, desde Marte en el primero de Aries. */
    public const ORDEN_CALDEO = ['marte', 'sol', 'venus', 'mercurio', 'luna', 'saturno', 'jupiter'];

    public const AFINIDADES = ['alta', 'media', 'neutra', 'baja'];

    /** Los 72 ángeles van de ocho en ocho en nueve coros, de los Serafines a los Ángeles; las Potestades (33–40), antes que las Virtudes (41–48). */
    public const COROS = ['serafines', 'querubines', 'tronos', 'dominaciones', 'potestades', 'virtudes', 'principados', 'arcangeles', 'angeles'];

    /** @deprecated desde 1.5.0: estaba mal escrito; usa COROS. */
    public const CHOROS = self::COROS;

    public const TIPOS_DE_ESPIRITU = ['angel', 'demonio'];

    public const RANGOS = ['rey', 'duque', 'principe', 'marques', 'conde', 'presidente', 'caballero'];

    public const SISTEMAS_DE_ARBOLES = ['celta', 'horoscopo', 'nakshatra'];

    public const NUMEROS_MAESTROS = [11, 22, 33];

    /** @return array<string, mixed> Lee datos/signos.json una sola vez. */
    public static function cargarDatos(): array { return Datos::cargarDatos(); }

    /** @return array<string, mixed> Lee datos/espiritus.json una sola vez: los 72 ángeles y los 72 demonios. */
    public static function cargarEspiritus(): array { return Datos::cargarEspiritus(); }

    /** @return array<string, mixed> Lee datos/arboles.json una sola vez: el calendario celta, el horóscopo y los nakshatras. */
    public static function cargarArboles(): array { return Datos::cargarArboles(); }

    /** @return array<string, mixed> Lee datos/numerologia.json una sola vez: los 12 números del camino de vida y sus rasgos. */
    public static function cargarNumerologia(): array { return Datos::cargarNumerologia(); }

    /** @return array<int, string> {año: fecha ISO del Año Nuevo lunar}, de 1900 a 2099. */
    public static function fechasAnioNuevo(): array { return Datos::fechasAnioNuevo(); }

    /** La versión de los datos (X.Y.Z, la de CHANGELOG.md). */
    public static function version(): string { return Datos::version(); }

    /**
     * El estado de revisión de las traducciones de un idioma.
     *
     * @return array<string, string> ['estado' => 'sin_revisar'] o ['estado' => 'revisado', 'por' => …, 'fecha' => …]
     */
    public static function revision(string $idioma): array { return Datos::revision($idioma); }

    /**
     * El signo occidental de una fecha. Sistema: «tropical» (el habitual) o «sideral» (astrología védica,
     * unos 24 días más tarde). Las fechas límite son aproximadas: varían un día según el año y la hora.
     *
     * @return array<string, mixed>
     */
    public static function signoOccidental(DateTimeInterface $fecha, string $sistema = 'tropical'): array { return Occidental::signoOccidental($fecha, $sistema); }

    /**
     * Los dos signos entre los que cae una fecha si está a $margen días o menos de un cambio de signo
     * ([anterior, siguiente]), o null. Sirve para no afirmar un signo que puede estar mal.
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}|null
     */
    public static function cuspide(DateTimeInterface $fecha, string $sistema = 'tropical', int $margen = 1): ?array { return Occidental::cuspide($fecha, $sistema, $margen); }

    /** Si la fecha está a $margen días o menos de un cambio de signo. */
    public static function esCuspide(DateTimeInterface $fecha, string $sistema = 'tropical', int $margen = 1): bool { return Occidental::esCuspide($fecha, $sistema, $margen); }

    /**
     * Como animalChino(), desde una fecha del calendario gregoriano (1900–2099): una fecha anterior al Año
     * Nuevo lunar de su año pertenece al año lunar anterior. Se toma el día de la fecha en su propio huso;
     * para un instante exacto, animalChinoDeInstante().
     *
     * @return array<string, mixed> Lo de animalChino() más «anio_lunar».
     */
    public static function animalChinoDeFecha(DateTimeInterface $fecha): array { return Chino::animalChinoDeFecha($fecha); }

    /**
     * Como animalChinoDeFecha(), pero pasando antes el instante a la hora de China (UTC+8), que es la de las
     * fechas del Año Nuevo: las 20:00 UTC del 16/02/2026 ya son el 17/02 en China, año del Caballo.
     *
     * @return array<string, mixed>
     */
    public static function animalChinoDeInstante(DateTimeInterface $instante): array { return Chino::animalChinoDeInstante($instante); }

    /**
     * El animal, el tronco celeste y el elemento de un año del calendario chino (el año lunar, que empieza con
     * el Año Nuevo chino). Devuelve «signo», «tronco», «elemento_del_anio» (el del ciclo de 60, no el fijo del
     * animal) y «polaridad» del año.
     *
     * @return array{signo: array<string, mixed>, tronco: array<string, string>, elemento_del_anio: string, polaridad: string}
     */
    public static function animalChino(int $anioLunar): array { return Chino::animalChino($anioLunar); }

    /** El nombre del año en el ciclo de 60 en un idioma: «Caballo de Fuego», «Fire Horse», «火马». */
    public static function nombreDelAnio(int $anioLunar, string $idioma): string { return Chino::nombreDelAnio($anioLunar, $idioma); }

    /**
     * La afinidad tradicional entre dos signos del mismo zodiaco: «relaciones» (mismo_signo, mismo_elemento,
     * elementos_complementarios, opuestos, cuadratura; o, en el chino, mismo_signo, trino, amigos_secretos,
     * choque) y «afinidad» (alta, media, neutra o baja). Es lo que dice la tradición; no tiene respaldo científico.
     *
     * @return array{relaciones: list<string>, afinidad: string}
     */
    public static function compatibilidad(string $idA, string $idB): array { return Compatibilidad::compatibilidad($idA, $idB); }

    /**
     * El decanato de una fecha: cada signo se parte en tres tramos de unos 10 días. «signo», «numero» (1 a 3),
     * «regente» (el astro en el orden caldeo; clave de «terminos») y «signo_regente» (el del mismo elemento que
     * lo rige por triplicidad: Aries, Leo, Sagitario). Los tramos son los mismos todos los años: el 29/02 cuenta con
     * el 28/02.
     *
     * @return array{signo: array<string, mixed>, numero: int, regente: string, signo_regente: array<string, mixed>}
     */
    public static function decanato(DateTimeInterface $fecha, string $sistema = 'tropical'): array { return Occidental::decanato($fecha, $sistema); }

    /** @return list<string> Los astros regentes de los tres decanatos de un signo, en el orden caldeo. */
    public static function regentesDeDecanatos(string $idSigno): array { return Occidental::regentesDeDecanatos($idSigno); }

    /**
     * Los tres tramos de un signo como [[mes, día] desde, [mes, día] hasta]. Son los mismos todos los años (el 29/02
     * cuenta con el 28/02). El parámetro $anio está @deprecated desde 1.3.1: antes elegía el año con que se calculaban
     * las fechas, y ahora no cambia nada; se conserva para no romper quien lo pasaba.
     *
     * @param array<string, mixed> $signo
     * @return list<array{0: array{0: int, 1: int}, 1: array{0: int, 1: int}}>
     */
    public static function tramosDeDecanatos(array $signo, string $sistema = 'tropical', ?int $anio = null): array { return Occidental::tramosDeDecanatos($signo, $sistema, $anio); }

    /** @return list<int> Los años lunares entre $desde y $hasta (inclusive) que corresponden a un animal. */
    public static function aniosDelAnimal(string $idAnimal, int $desde, int $hasta): array { return Chino::aniosDelAnimal($idAnimal, $desde, $hasta); }

    /**
     * Los seis tramos de un signo occidental como [[mes, día] desde, [mes, día] hasta]. Aries tiene los números 1 a
     * 6, Tauro del 7 al 12… Son los mismos todos los años: el 29/02 cuenta con el 28/02. El parámetro $anio
     * (solo él, no el método) está obsoleto desde 1.3.1: antes elegía el año de las fechas y ahora no cambia nada.
     *
     * @return list<array{0: array{0: int, 1: int}, 1: array{0: int, 1: int}}>
     */
    public static function tramosDeEspiritus(string $idSigno, ?int $anio = null): array { return Espiritus::tramosDeEspiritus($idSigno, $anio); }

    /**
     * El ángel del Shem ha-Mephorash que rige una fecha (zodiaco tropical): «angel», «signo», «coro» (uno de
     * COROS) y «tramo» (las fechas de ese ángel; el 29/02 cuenta con el 28/02). Las fechas son aproximadas.
     *
     * @return array{angel: array<string, mixed>, signo: array<string, mixed>, coro: string, tramo: array<int, array<int, int>>}
     */
    public static function angelDeFecha(DateTimeInterface $fecha): array { return Espiritus::angelDeFecha($fecha); }

    /**
     * El nombre sin mayúsculas, acentos, guiones ni espacios: «Nith-Haiah» y «nithhaiah» son la misma clave. Los
     * acentos se quitan con la extensión intl; sin ella, una letra con acento se descarta (los nombres de los
     * datos son todos ASCII).
     */
    public static function claveDeNombre(string $nombre): string { return Espiritus::claveDeNombre($nombre); }

    /**
     * El ángel o el demonio que lleva ese nombre o una de sus grafías alternativas (el campo «alias»), o null si
     * ninguno: «tipo» («angel» o «demonio») y «entrada». Ignora mayúsculas, guiones y espacios.
     *
     * @return array{tipo: string, entrada: array<string, mixed>}|null
     */
    public static function espirituPorNombre(string $nombre): ?array { return Espiritus::espirituPorNombre($nombre); }

    /**
     * El demonio de la Goetia que se atribuye a una fecha: el del mismo número que su ángel. Esa correspondencia
     * es del esoterismo moderno, no de los grimorios.
     *
     * @return array{demonio: array<string, mixed>, signo: array<string, mixed>, tramo: array<int, array<int, int>>}
     */
    public static function demonioDeFecha(DateTimeInterface $fecha): array { return Espiritus::demonioDeFecha($fecha); }

    /**
     * Las cualidades de un ángel o demonio en un idioma, en una frase: «Construcción, protección, nobleza».
     * $tipo es «angel» o «demonio»; $numero, de 1 a 72.
     */
    public static function cualidadesDe(string $tipo, int $numero, string $idioma): string { return Espiritus::cualidadesDe($tipo, $numero, $idioma); }

    /** El texto con la primera letra en mayúscula; en turco, la i pasa a İ. */
    public static function mayusculaInicial(string $texto, string $idioma): string { return Frases::mayusculaInicial($texto, $idioma); }

    /**
     * El mes del calendario celta de los árboles (el de Robert Graves, 1948) al que pertenece una fecha: «mes» (con su
     * letra ogham, sus fechas y sus rasgos) y «arbol» («id», «cientifico», «nombres»). El 23 de diciembre no pertenece
     * a ningún mes (es el «día del año») y devuelve null.
     *
     * @return array{mes: array<string, mixed>, arbol: array<string, mixed>}|null
     */
    public static function arbolCelta(DateTimeInterface $fecha): ?array { return Arboles::arbolCelta($fecha); }

    /**
     * El árbol del horóscopo de los árboles (el «druídico» o «galo», popular y de creación moderna) de una fecha:
     * «arbol», «tramo» (el tramo de fechas que contiene a $fecha; un árbol tiene uno, dos o tres) y «rasgos».
     *
     * @return array{arbol: array<string, mixed>, tramo: array<int, array<int, int>>, rasgos: list<string>}
     */
    public static function arbolDeFecha(DateTimeInterface $fecha): array { return Arboles::arbolDeFecha($fecha); }

    /**
     * La longitud eclíptica tropical de la Luna, en grados (0 a 360), en un instante. Es la serie abreviada de Meeus
     * (32 términos): comparada con una efeméride real entre 1900 y 2100, no se aleja más de 0,05°. No corrige la
     * diferencia entre el tiempo universal y el terrestre (≈ 1 minuto).
     */
    public static function longitudDeLaLuna(DateTimeInterface $instante): float { return Luna::longitudDeLaLuna($instante); }

    /**
     * El nakshatra (mansión lunar) por el que pasa la Luna en un instante, y su árbol (zodiaco sideral, Lahiri):
     * «nakshatra» y «longitud_sideral». La Luna cambia de nakshatra casi cada día, así que la fecha no basta:
     * hace falta el instante del nacimiento (con su huso horario). Un DateTime de PHP siempre es un instante.
     *
     * @return array{nakshatra: array<string, mixed>, longitud_sideral: float}
     */
    public static function nakshatraDeInstante(DateTimeInterface $instante): array { return Luna::nakshatraDeInstante($instante); }

    /**
     * Los rasgos de un mes celta, un árbol del horóscopo o un nakshatra en un idioma, en una frase. $sistema es «celta»
     * (clave: el id del mes, «beth»), «horoscopo» (clave: el id del árbol, «olivo») o «nakshatra» (su id, «ashlesha»).
     */
    public static function rasgosDe(string $sistema, string $clave, string $idioma): string { return Arboles::rasgosDe($sistema, $clave, $idioma); }

    /** Suma los dígitos de $n una y otra vez hasta dejar uno solo. Con $maestros, 11, 22 y 33 no se reducen. */
    public static function reducirNumero(int $n, bool $maestros = true): int { return Numerologia::reducirNumero($n, $maestros); }

    /**
     * El número del camino de vida de una fecha de nacimiento: 1 a 9, o uno de los maestros 11, 22 y 33. Se suman
     * todos los dígitos del día, el mes y el año, y se repite con el resultado hasta quedar en un dígito, salvo que
     * salga 11, 22 o 33. Existen otras formas de calcularlo (reducir antes cada parte, por ejemplo) que a veces dan
     * otro número: esta es la de «sumar todos los dígitos».
     */
    public static function caminoDeVida(DateTimeInterface $fecha): int { return Numerologia::caminoDeVida($fecha); }

    /**
     * El número del año personal (1 a 9) de quien nació en $fecha, en el año $anio: se suman los dígitos del día y el
     * mes de nacimiento y los del año que se consulta, y se reducen a uno solo (aquí sin números maestros).
     */
    public static function anioPersonal(DateTimeInterface $fecha, int $anio): int { return Numerologia::anioPersonal($fecha, $anio); }

    /** Los rasgos de un número de la numerología (1–9, 11, 22 o 33) en un idioma, en una frase. */
    public static function rasgosDeNumero(int $numero, string $idioma): string { return Numerologia::rasgosDeNumero($numero, $idioma); }
}
