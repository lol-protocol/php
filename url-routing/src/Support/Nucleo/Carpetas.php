<?php

declare(strict_types=1);

namespace App\Support\Nucleo;

/**
 * Where things live on disk. Every path the application builds starts here, so moving a folder means
 * changing this class and not hunting for `dirname(__DIR__, N)` across the code.
 *
 *   src/        the code (namespace App\)
 *   resources/  static data that ships with the code: views/ and lang/
 *   database/   the schema: one folder of migrations per site
 *   config/     route tables
 *   public/     what the web server serves: index.php and the assets
 *   var/        dynamic data written at run time (SQLite files, caches); never committed
 */
final class Carpetas
{
    public static function raiz(): string
    {
        return dirname(__DIR__, 3);
    }

    public static function vistas(): string
    {
        return self::raiz() . '/resources/views';
    }

    /** @deprecated desde el 23 dic 2026: solo la llamaba Assets/Versionado.php, que está en _Garbage/. */
    public static function publica(): string
    {
        return self::raiz() . '/public';
    }

    public static function idiomas(): string
    {
        return self::raiz() . '/resources/lang';
    }

    public static function migraciones(string $sitio): string
    {
        return self::raiz() . "/database/{$sitio}";
    }

    public static function datos(): string
    {
        return self::raiz() . '/var';
    }

    public static function env(): string
    {
        return self::raiz() . '/.env';
    }
}
