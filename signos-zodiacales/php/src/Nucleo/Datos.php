<?php

declare(strict_types=1);

namespace SignosZodiacales\Nucleo;

use RuntimeException;

/** Los JSON de datos/, leídos una sola vez cada uno, y la versión y la revisión de las traducciones. Uso interno: la API es Zodiaco. */
final class Datos
{
    /** @var array<string, array<string, mixed>> Lo ya leído, por nombre de archivo. */
    private static array $leidos = [];

    /** @var non-empty-array<int, string>|null */
    private static ?array $anioNuevo = null;

    /** @return array<string, mixed> Lee datos/signos.json una sola vez. */
    public static function cargarDatos(): array
    {
        return self::leerJson('signos');
    }

    /** @return array<string, mixed> Lee datos/espiritus.json una sola vez: los 72 ángeles y los 72 demonios. */
    public static function cargarEspiritus(): array
    {
        return self::leerJson('espiritus');
    }

    /** @return array<string, mixed> Lee datos/arboles.json una sola vez: el calendario celta, el horóscopo y los nakshatras. */
    public static function cargarArboles(): array
    {
        return self::leerJson('arboles');
    }

    /** @return array<string, mixed> Lee datos/numerologia.json una sola vez: los 12 números del camino de vida y sus rasgos. */
    public static function cargarNumerologia(): array
    {
        return self::leerJson('numerologia');
    }

    /** @return non-empty-array<int, string> {año: fecha ISO del Año Nuevo lunar}, de 1900 a 2099. */
    public static function fechasAnioNuevo(): array
    {
        if (self::$anioNuevo === null) {
            $fechas = [];
            foreach (self::leerJson('anio-nuevo-lunar')['fechas'] as $anio => $fecha) {
                $fechas[(int) $anio] = $fecha;
            }
            if ($fechas === []) {
                throw new RuntimeException('datos/anio-nuevo-lunar.json no trae ninguna fecha');
            }
            self::$anioNuevo = $fechas;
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
        Validacion::exigirIdioma($idioma, $revision);
        return $revision[$idioma];
    }

    /** @return array<string, mixed> Lee datos/$nombre.json una sola vez. */
    private static function leerJson(string $nombre): array
    {
        if (!isset(self::$leidos[$nombre])) {
            $ruta = __DIR__ . "/../../../datos/$nombre.json";
            $texto = file_get_contents($ruta);
            if ($texto === false) {
                throw new RuntimeException("no puedo leer $ruta");
            }
            self::$leidos[$nombre] = json_decode($texto, true, 512, JSON_THROW_ON_ERROR);
        }
        return self::$leidos[$nombre];
    }
}
