<?php

declare(strict_types=1);

namespace SignosZodiacales\Nucleo;

use InvalidArgumentException;
use RuntimeException;

/** Los JSON de datos/, leídos una sola vez cada uno, y la versión y la revisión de las traducciones. Uso interno: la API es Zodiaco. */
final class Datos
{
    /** @var array<string, mixed>|null */
    private static ?array $datos = null;

    /** @var array<int, string>|null */
    private static ?array $anioNuevo = null;

    /** @var array<string, mixed>|null */
    private static ?array $espiritus = null;

    /** @var array<string, mixed>|null */
    private static ?array $arboles = null;

    /** @var array<string, mixed>|null */
    private static ?array $numerologia = null;

    /** @return array<string, mixed> Lee datos/signos.json una sola vez. */
    public static function cargarDatos(): array
    {
        return self::$datos ??= self::leerJson(__DIR__ . '/../../../datos/signos.json');
    }

    /** @return array<string, mixed> Lee datos/espiritus.json una sola vez: los 72 ángeles y los 72 demonios. */
    public static function cargarEspiritus(): array
    {
        return self::$espiritus ??= self::leerJson(__DIR__ . '/../../../datos/espiritus.json');
    }

    /** @return array<string, mixed> Lee datos/arboles.json una sola vez: el calendario celta, el horóscopo y los nakshatras. */
    public static function cargarArboles(): array
    {
        return self::$arboles ??= self::leerJson(__DIR__ . '/../../../datos/arboles.json');
    }

    /** @return array<string, mixed> Lee datos/numerologia.json una sola vez: los 12 números del camino de vida y sus rasgos. */
    public static function cargarNumerologia(): array
    {
        return self::$numerologia ??= self::leerJson(__DIR__ . '/../../../datos/numerologia.json');
    }

    /** @return array<int, string> {año: fecha ISO del Año Nuevo lunar}, de 1900 a 2099. */
    public static function fechasAnioNuevo(): array
    {
        if (self::$anioNuevo === null) {
            self::$anioNuevo = [];
            foreach (self::leerJson(__DIR__ . '/../../../datos/anio-nuevo-lunar.json')['fechas'] as $anio => $fecha) {
                self::$anioNuevo[(int) $anio] = $fecha;
            }
        }
        return self::$anioNuevo;
    }

    /** Ver Zodiaco::version(). */
    public static function version(): string
    {
        return self::cargarDatos()['version'];
    }

    /**
     * Ver Zodiaco::revision().
     *
     * @return array<string, string> ['estado' => 'sin_revisar'] o ['estado' => 'revisado', 'por' => …, 'fecha' => …]
     */
    public static function revision(string $idioma): array
    {
        $revision = self::cargarDatos()['revision'];
        if (!isset($revision[$idioma])) {
            throw new InvalidArgumentException("idioma desconocido: '$idioma'");
        }
        return $revision[$idioma];
    }

    /** @return array<string, mixed> */
    private static function leerJson(string $ruta): array
    {
        $texto = file_get_contents($ruta);
        if ($texto === false) {
            throw new RuntimeException("no puedo leer $ruta");
        }
        return json_decode($texto, true, 512, JSON_THROW_ON_ERROR);
    }
}
