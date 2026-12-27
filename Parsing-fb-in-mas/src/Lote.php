<?php

declare(strict_types=1);

namespace ParsingFbInMas;

/** Procesar muchas páginas ya guardadas: carpetas enteras y sin repetir la misma URL. */
final class Lote
{
    /** Formato JSON de todo lo que escriben los programas de `bin/`. */
    public const JSON = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    /** El contenido de un archivo, o false si no existe, no es un archivo o no se pudo leer. */
    public static function leer(string $ruta): string|false
    {
        return is_file($ruta) ? file_get_contents($ruta) : false;
    }

    /** El texto sin la marca BOM con la que algunos programas de Windows empiezan los archivos UTF-8. */
    public static function sinBom(string $texto): string
    {
        return str_starts_with($texto, "\xEF\xBB\xBF") ? substr($texto, 3) : $texto;
    }

    /**
     * Abre un archivo para leerlo, o false si no existe, no es un archivo o no se pudo abrir.
     *
     * @return resource|false
     */
    public static function abrir(string $ruta)
    {
        return is_file($ruta) ? @fopen($ruta, 'rb') : false;
    }

    /**
     * Las líneas no vacías de un archivo abierto, de una en una y sin el salto de línea (`\n` ni `\r\n`): en memoria solo hay una.
     *
     * @param resource $f
     * @return \Generator<int, string>
     */
    public static function lineas($f): \Generator
    {
        while (($linea = fgets($f)) !== false) {
            $texto = rtrim($linea, "\r\n");
            if ($texto !== '') {
                yield $texto;
            }
        }
    }

    /** Si el argumento es una dirección (`https://…`): los programas de `bin/` no descargan nada. */
    public static function esUrl(string $texto): bool
    {
        return preg_match('#^[a-z][a-z0-9+.-]*://#i', $texto) === 1;
    }

    /**
     * Expande carpetas (de forma recursiva) a sus archivos `.html` y `.htm`, en orden.
     *
     * @param list<string> $rutas archivos o carpetas
     * @return list<string>
     */
    public static function archivos(array $rutas): array
    {
        $salida = [];
        foreach ($rutas as $ruta) {
            if (!is_dir($ruta)) {
                $salida[] = $ruta;
                continue;
            }
            $encontrados = [];
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($ruta, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $archivo) {
                if ($archivo instanceof \SplFileInfo && $archivo->isFile()
                    && in_array(strtolower($archivo->getExtension()), ['html', 'htm'], true)) {
                    $encontrados[] = $archivo->getPathname();
                }
            }
            sort($encontrados, SORT_STRING);
            array_push($salida, ...$encontrados);
        }
        return $salida;
    }

    /** Parámetros que solo siguen el rastro de quién hizo clic, en cualquier sitio: no cambian la página. */
    private const RASTREO_GENERAL = ['fbclid', 'igshid', 'gclid', 'mibextid', 'ref_src', 'ref_url'];

    /**
     * Parámetros de rastreo que lo son solo en ese sitio: en otro, `s`, `t` o `ref` pueden elegir la página.
     *
     * @var array<string, list<string>>
     */
    private const RASTREO_POR_SITIO = [
        'facebook.com' => ['ref', 'locale', 'locale2'],
        'tiktok.com' => ['lang'],
        'twitter.com' => ['s', 't'],
        'linkedin.com' => ['trk', 'trkemail', 'originalsubdomain'],
        'instagram.com' => ['hl', 'igsh'],
        'wikidata.org' => ['uselang'],
        // `t` es desde qué segundo se ve el video, `feature`/`pp`/`ab_channel`, de dónde se llegó: el video es el mismo.
        'youtube.com' => ['si', 't', 'feature', 'pp', 'ab_channel'],
        'youtu.be' => ['si', 't', 'feature'],
        'threads.com' => ['xmt', 'slof'],
        'threads.net' => ['xmt', 'slof'],
    ];

    /**
     * Una clave tal que dos direcciones de la MISMA página den lo mismo: sin `http(s)://`, sin `www.`, `m.`,
     * `mobile.`, `web.` ni `touch.`, sin fragmento (`#about`; el de los enlaces antiguos `#!/usuario` sí cuenta),
     * sin la barra final y sin los parámetros que solo rastrean el clic (`utm_*`, `fbclid`, y `ref` en Facebook,
     * `s` y `t` en X…). Los demás parámetros se conservan, en orden: `profile.php?id=1` y `?id=2` son personas distintas.
     *
     * Por defecto todo va en minúsculas: para una lista de exclusión es el error seguro (excluir de más antes que de
     * menos). Con `$distinguirMayusculas` solo el dominio y el primer tramo de la ruta (el usuario, que no distingue
     * mayúsculas) van en minúsculas, y se respetan los identificadores que sí las distinguen (`watch?v=AbC`,
     * `/p/AbC`): es lo que usa {@see repetida()}, donde confundir dos páginas pierde un perfil en silencio.
     */
    public static function claveUrl(string $url, bool $distinguirMayusculas = false): string
    {
        $url = (string) preg_replace('/#(?![!\/]).*$/s', '', trim($url));
        $url = (string) preg_replace('#^https?://(?:(?:www|m|mobile|web|touch)\.)?#i', '', $url);
        // Los nombres cortos del mismo sitio: x.com es twitter.com (el cambio de nombre), fb.com y fb.me son facebook.com, instagr.am es instagram.com y threads.net es threads.com.
        $url = (string) preg_replace(['#^x\.com(?=/|$|\?)#i', '#^fb\.(?:com|me)(?=/|$|\?)#i', '#^instagr\.am(?=/|$|\?)#i', '#^threads\.net(?=/|$|\?)#i'], ['twitter.com', 'facebook.com', 'instagram.com', 'threads.com'], $url);
        // Facebook, LinkedIn, Pinterest y Find a Grave sirven la misma página en subdominios de idioma o país («es-la.facebook.com», «cl.linkedin.com»):
        // es el mismo perfil, y una persona excluida no puede escaparse por haber guardado esa copia.
        $url = (string) preg_replace('#^[a-z]{2,3}(?:-[a-z]{2})?\.(?=(?:facebook|linkedin|pinterest|findagrave)\.com(?:/|$|\?))#i', '', $url);
        // (Va antes de quitar pestañas y nombres: esas reglas miran el dominio ya sin el subdominio.)
        // Para excluir (no para detectar repetidas: ahí cada pestaña es una página distinta) la pestaña de un perfil es el perfil.
        if (!$distinguirMayusculas) {
            // Find a Grave: el número del memorial es la página; lo que le sigue (el nombre, o «photo») es adorno o una pestaña.
            $url = (string) preg_replace('#^(findagrave\.com/memorial/\d+)/[^/?]+(?=/?$|\?)#i', '$1', $url);
            $url = (string) preg_replace(
                ['#^(facebook\.com/(?!(?:groups|pages|people|events|watch|marketplace|profile\.php)(?:/|$|\?))[^/?]+)/(?:about|photos|friends|videos|posts|followers|following|reels)(?=/|$|\?)#i',
                    '#^(twitter\.com/[^/?]+)/(?:with_replies|media|likes|highlights)(?=/|$|\?)#i',
                    '#^(github\.com/[^/?]+)/?\?tab=[a-z]+$#i'],
                '$1',
                $url,
            );
        }
        // Wikidata nombra la misma entidad de tres maneras: /wiki/Q42, /entity/Q42 y /wiki/Special:EntityData/Q42(.json).
        $url = (string) preg_replace('#^(wikidata\.org)/(?:entity|wiki/Special:EntityData)/(Q\d+)(?:\.json)?(?=/|$|\?)#i', '$1/wiki/$2', $url);
        // LinkedIn muestra un perfil traducido en «/in/usuario/es»: es el mismo perfil.
        $url = (string) preg_replace('#^(linkedin\.com/in/[^/?]+)/[a-z]{2}(?=/|$|\?)#i', '$1', $url);
        $partes = explode('?', $url, 2);
        $segmentos = explode('/', rtrim($partes[0], '/'));
        $descartables = [...self::RASTREO_GENERAL, ...(self::RASTREO_POR_SITIO[strtolower($segmentos[0])] ?? [])];

        $parametros = [];
        foreach (explode('&', $partes[1] ?? '') as $parametro) {
            $nombre = strtolower(explode('=', $parametro, 2)[0]);
            if ($parametro === '' || str_starts_with($nombre, 'utm_') || in_array($nombre, $descartables, true)) {
                continue;
            }
            $valor = str_contains($parametro, '=') ? '=' . explode('=', $parametro, 2)[1] : '';
            $parametros[] = $distinguirMayusculas ? $nombre . $valor : strtolower($nombre . $valor);
        }
        sort($parametros);

        foreach ($distinguirMayusculas ? [0, 1] : array_keys($segmentos) as $posicion) {
            if (isset($segmentos[$posicion])) {
                $segmentos[$posicion] = strtolower($segmentos[$posicion]);
            }
        }
        return implode('/', $segmentos) . ($parametros === [] ? '' : '?' . implode('&', $parametros));
    }

    /**
     * Si una URL ya se vio (según {@see claveUrl()}, distinguiendo mayúsculas en los identificadores); si no, la anota en `$vistos`. Una URL nula nunca cuenta
     * como repetida: no hay con qué compararla.
     *
     * @param array<string, true> $vistos
     */
    public static function repetida(?string $url, array &$vistos): bool
    {
        if ($url === null) {
            return false;
        }
        $clave = self::claveUrl($url, true);
        if (isset($vistos[$clave])) {
            return true;
        }
        $vistos[$clave] = true;
        return false;
    }
}
