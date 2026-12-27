<?php

declare(strict_types=1);

namespace ParsingFbInMas;

use RuntimeException;

/**
 * Lee un volcado de Wikidata (`latest-all.json` o `.json.gz`, un archivo local) línea a
 * línea, sin cargarlo en memoria, y entrega las personas que constan como fallecidas.
 * Los datos de Wikidata son CC0. No toca ningún sitio web: usa el volcado que tú bajaste.
 *
 * Los lugares y los parientes salen como identificadores (`Q2887`): el volcado no trae
 * sus nombres en la misma línea, y resolverlos pide un segundo recorrido.
 */
final class Wikidata
{
        /**
     * Primer paso: lee el volcado línea por línea y entrega a `$cada` cada persona fallecida.
     *
     * `lineas` son todas las líneas del archivo que se leyeron; `leidas`, las que tienen fecha de muerte;
     * `decodificadas`, las que pasaron el prefiltro de texto (humano y, si se pidió, país) y costaron un
     * `json_decode`; `corruptas`, las decodificadas que no eran JSON (se saltan, no detienen la corrida);
     * `aceptadas`, las personas entregadas; `completo`, si el volcado llegó a su `]` final (o se paró por `$maximo`):
     * falso quiere decir que el archivo está cortado (una descarga a medias), y lo leído es solo una parte.
     *
     * @param callable(Perfil): void $cada
     * @param ?string $pais identificador del país de ciudadanía (`Q298` es Chile), o null para todos
     * @param ?callable(int, int): void $progreso se llama cada `$cadaLineas` líneas con (líneas leídas, personas aceptadas)
     * @return array{lineas: int, leidas: int, decodificadas: int, corruptas: int, aceptadas: int, completo: bool}
     */
    public static function recorrer(string $ruta, callable $cada, ?string $pais = null, ?int $maximo = null, ?string $capturado = null, ?callable $progreso = null, int $cadaLineas = 1_000_000): array
    {
        $f = self::abrir($ruta);
        $lineas = 0;
        $corruptas = 0;
        $leidas = 0;
        $decodificadas = 0;
        $aceptadas = 0;
        $completo = false;
        // Prefiltros de texto: nunca descartan a alguien que luego `persona()` aceptaría (esperan el
        // identificador, con o sin espacios), solo evitan decodificar lo que seguro no sirve.
        $humano = '/"id"\s*:\s*"Q5"/';
        $delPais = $pais === null ? null : '/"id"\s*:\s*"' . preg_quote($pais, '/') . '"/';
        while (($linea = fgets($f)) !== false) {
            $lineas++;
            if ($progreso !== null && $lineas % $cadaLineas === 0) {
                $progreso($lineas, $aceptadas);
            }
            $linea = rtrim($linea, ",\r\n ");
            if ($linea === ']') {
                $completo = true;
            }
            // Casi ninguna línea es de una persona fallecida: se descarta antes de decodificar.
            if ($linea === '' || $linea === '[' || $linea === ']' || !str_contains($linea, '"P570"')) {
                continue;
            }
            $leidas++;
            if (preg_match($humano, $linea) !== 1 || ($delPais !== null && preg_match($delPais, $linea) !== 1)) {
                continue;
            }
            $decodificadas++;
            $entidad = json_decode($linea, true);
            if (!is_array($entidad)) {
                $corruptas++;
                continue;
            }
            $perfil = WikidataEntidad::persona($entidad, $pais, $capturado);
            if ($perfil === null) {
                continue;
            }
            $cada($perfil);
            $aceptadas++;
            if ($maximo !== null && $aceptadas >= $maximo) {
                $completo = true;
                break;
            }
        }
        fclose($f);
        return ['lineas' => $lineas, 'leidas' => $leidas, 'decodificadas' => $decodificadas, 'corruptas' => $corruptas, 'aceptadas' => $aceptadas, 'completo' => $completo];
    }

    /**
     * Abre un volcado: texto plano, `.gz` (siempre disponible) o `.bz2` (pide la extensión bz2 de PHP, que no
     * viene en todas las instalaciones).
     *
     * @return resource
     * @throws RuntimeException si no existe, no se puede abrir o es `.bz2` y falta la extensión
     */
    private static function abrir(string $ruta)
    {
        if (!is_file($ruta)) {
            throw new RuntimeException("No se pudo abrir $ruta");
        }
        $url = $ruta;
        if (str_ends_with($ruta, '.gz')) {
            $url = 'compress.zlib://' . $ruta;
        } elseif (str_ends_with($ruta, '.bz2')) {
            if (!function_exists('bzopen')) {
                throw new RuntimeException("$ruta es .bz2 y a PHP le falta la extensión bz2: descomprímelo o usa el .gz");
            }
            $url = 'compress.bzip2://' . $ruta;
        }
        $f = @fopen($url, 'rb');
        if ($f === false) {
            throw new RuntimeException("No se pudo abrir $ruta");
        }
        return $f;
    }

    /**
     * Segundo recorrido del volcado: pone nombre a los lugares y parientes que `recorrer()` dejó como
     * identificadores (`Q2887`). Lee el volcado una vez, solo decodifica las líneas que se pidieron y
     * se detiene al encontrarlas todas.
     *
     * - Los lugares ganan `lugar_nacimiento_nombre` y `lugar_muerte_nombre`.
     * - **El nombre de un pariente solo se resuelve si el volcado lo da por fallecido** (tiene fecha de
     *   muerte): un hijo o una hija de alguien que murió puede estar vivo, y de una persona viva no se
     *   saca el nombre. Los demás quedan con su identificador y `nombre` en null.
     * - Un pariente que está en la lista de exclusión se quita del perfil.
     *
     * @param list<array<string, mixed>> $perfiles perfiles de Wikidata como los escribe `recorrer()`
     * @return array{perfiles: list<array<string, mixed>>, resueltos: int, pendientes: list<string>}
     *         pendientes: los identificadores que pidieron los perfiles y no están en el volcado
     */
    public static function resolverNombres(string $ruta, array $perfiles, ?Exclusiones $excluidos = null): array
    {
        $quiero = self::identificadoresPedidos($perfiles);
        $datos = self::leerNombres($ruta, $quiero);
        $salida = [];
        foreach ($perfiles as $p) {
            $salida[] = self::completarNombres($p, $datos, $excluidos);
        }

        return ['perfiles' => $salida, 'resueltos' => self::contarResueltos($datos), 'pendientes' => array_values(array_diff(array_keys($quiero), array_keys($datos)))];
    }

    /**
     * Primer paso de `resolverNombres()` por separado, para quien lee los perfiles en streaming:
     * los identificadores (`Q…`) de lugares y parientes que piden los perfiles. Solo guarda
     * identificadores, no los perfiles.
     *
     * @param iterable<array<string, mixed>> $perfiles
     * @param array<string, true> $quiero se va completando; se devuelve
     * @return array<string, true>
     */
    public static function identificadoresPedidos(iterable $perfiles, array $quiero = []): array
    {
        foreach ($perfiles as $p) {
            foreach (['lugar_nacimiento', 'lugar_muerte'] as $campo) {
                $v = $p[$campo] ?? null;
                if (is_string($v) && self::esId($v)) {
                    $quiero[$v] = true;
                }
            }
            foreach (Json::lista($p, 'parientes') as $pariente) {
                $id = Json::texto($pariente, 'id');
                if ($id !== null && self::esId($id)) {
                    $quiero[$id] = true;
                }
            }
        }

        return $quiero;
    }

    /**
     * Segundo paso: lee el volcado una vez y devuelve nombre y si está fallecido de cada identificador
     * pedido que encuentre. Sin identificadores no abre el volcado.
     *
     * @param array<string, true> $quiero
     * @param bool $completo se llena con true si salió todo lo pedido o el volcado llegó a su «]» final; con false, el archivo está cortado
     * @return array<string, array{nombre: ?string, fallecido: bool}>
     */
    public static function leerNombres(string $ruta, array $quiero, bool &$completo = true): array
    {
        $datos = [];
        $completo = true;
        if ($quiero === []) {
            return $datos;
        }
        $f = self::abrir($ruta);
        $completo = false;
        while (count($datos) < count($quiero) && ($linea = fgets($f)) !== false) {
            if (rtrim($linea, ",\r\n ") === ']') {
                $completo = true;
            }
            // El identificador de la entidad es el primer «id» de la línea: se mira sin decodificar.
            if (preg_match('/"id"\s*:\s*"(Q\d+)"/', substr($linea, 0, 200), $m) !== 1
                || !isset($quiero[$m[1]]) || isset($datos[$m[1]])) {
                continue;
            }
            $entidad = json_decode(rtrim($linea, ",\r\n "), true);
            if (is_array($entidad)) {
                $datos[$m[1]] = ['nombre' => WikidataEntidad::texto($entidad, 'labels'), 'fallecido' => WikidataEntidad::fecha($entidad, 'P570') !== null];
            }
        }
        // Se encontró todo lo pedido: no hace falta llegar al final. Si no, el volcado tiene que terminar en su «]».
        $completo = $completo || count($datos) >= count($quiero);
        fclose($f);

        return $datos;
    }

    /**
     * @param array<string, array{nombre: ?string, fallecido: bool}> $datos
     */
    public static function contarResueltos(array $datos): int
    {
        $resueltos = 0;
        foreach ($datos as $d) {
            $resueltos += $d['nombre'] !== null ? 1 : 0;
        }

        return $resueltos;
    }

    /**
     * Tercer paso: aplica los nombres a un perfil (las reglas de `resolverNombres()`: el pariente solo
     * se nombra si está fallecido; el excluido se quita).
     *
     * @param array<string, mixed> $p
     * @param array<string, array{nombre: ?string, fallecido: bool}> $datos
     * @return array<string, mixed>
     */
    public static function completarNombres(array $p, array $datos, ?Exclusiones $excluidos = null): array
    {
        foreach (['lugar_nacimiento' => 'lugar_nacimiento_nombre', 'lugar_muerte' => 'lugar_muerte_nombre'] as $campo => $destino) {
            $v = $p[$campo] ?? null;
            if (is_string($v) && self::esId($v)) {
                $p[$destino] = $datos[$v]['nombre'] ?? null;
            }
        }
        $nuevos = [];
        $sinNombre = false;
        $parientes = $p['parientes'] ?? null;
        foreach (is_array($parientes) ? $parientes : [] as $pariente) {
            $id = Json::texto($pariente, 'id');
            if ($id !== null && $excluidos !== null && $excluidos->contiene(self::referencia($id))) {
                continue;
            }
            $nombre = $id !== null && ($datos[$id]['fallecido'] ?? false) ? ($datos[$id]['nombre'] ?? null) : null;
            $sinNombre = $sinNombre || $nombre === null;
            $nuevos[] = ['relacion' => Json::texto($pariente, 'relacion') ?? '', 'nombre' => $nombre, 'id' => $id];
        }
        if (is_array($parientes)) {
            $p['parientes'] = $nuevos;
        }
        if ($sinNombre) {
            $avisos = Json::en($p, 'avisos');
            $p['avisos'] = [...(is_array($avisos) ? array_filter($avisos, 'is_string') : []),
                'hay parientes sin nombre: pueden estar vivos o no estar en el volcado'];
        }

        return $p;
    }

    /**
     * Lo mínimo de una entidad para preguntarle a la lista de exclusión si está excluida: su red, su identificador y su
     * dirección.
     *
     * @return array{red: string, usuario: string, url: string}
     */
    public static function referencia(string $id): array
    {
        return ['red' => 'wikidata', 'usuario' => $id, 'url' => 'https://www.wikidata.org/wiki/' . $id];
    }

    /** Si el texto es un identificador de entidad de Wikidata completo («Q42»), no una palabra que empieza por Q. */
    public static function esId(string $texto): bool
    {
        return preg_match('/^Q\d+\z/', $texto) === 1;
    }
}
