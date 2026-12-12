<?php
declare(strict_types=1);

namespace ChatLibros\Busqueda;

use ChatLibros\Rutas;
use ChatLibros\Texto\Idioma;

/**
 * Guarda en disco los términos de un libro largo ya normalizados, para que la web (que arranca un proceso por pedido) no los
 * vuelva a calcular en cada pregunta: en un libro de unos 2.500 pasajes, eso era lo que más tardaba (casi 0,5 s de 0,6 s).
 *
 * Es solo una ayuda: si la carpeta no se puede usar, si un archivo no se lee o no tiene el formato esperado, el conversador
 * lo calcula como siempre. Se guarda JSON (datos, nunca código ni objetos serializados), y la clave es un resumen del texto, de
 * los ajustes y del código y los datos que lo normalizan, así que cambiar cualquiera de ellos deja la copia vieja sin uso.
 *
 * @phpstan-type Preparado array{temas:list<string>, texto:list<list<string>>, indice:list<list<string>>}
 */
final class CacheDeTerminos
{
    /** Debajo de esto el cálculo es tan rápido que no vale la pena guardar nada. */
    public const MIN_UNIDADES = 500;

    /** Cuántas copias se guardan como máximo (se borran las más viejas). */
    public const MAX_COPIAS = 16;

    private const VERSION = 1;

    /** Lo que decide cómo se normaliza un texto: si cambia, la copia ya no vale. */
    private const FUENTES = [
        'src/Texto/Idioma.php', 'src/Texto/Plegado.php', 'src/Texto/Normalizador.php', 'src/Libros/Ventanas.php', 'src/Chat/Conversador.php',
        'datos/estaticos/plegado.tsv', 'datos/estaticos/equivalencias.tsv',
    ];

    public function __construct(private readonly string $carpeta)
    {
    }

    /** La carpeta de la caché de este proyecto: una por raíz, dentro de la temporal del sistema. */
    public static function paraRaiz(string $raiz): self
    {
        return new self(sys_get_temp_dir() . '/chat-con-libros-' . hash('crc32b', $raiz));
    }

    /**
     * @param list<array{texto:string, capitulo:string}> $unidades
     */
    public function clave(Idioma $idioma, AjustesDeBusqueda $ajustes, array $unidades): string
    {
        $h = hash_init('sha256');
        hash_update($h, self::VERSION . '|' . $idioma->codigo . '|' . $ajustes->ventana . '|' . $ajustes->solape . '|' . $ajustes->corto
            . '|' . (int) $ajustes->titulo . '|' . (int) $ajustes->dosPasos . '|' . PHP_VERSION_ID . "\n");
        $proyecto = Rutas::raiz();
        foreach (array_merge(self::FUENTES, ["datos/estaticos/idiomas/{$idioma->codigo}.tsv"]) as $fuente) {
            hash_update($h, $fuente . ':' . (is_file("$proyecto/$fuente") ? (string) hash_file('sha256', "$proyecto/$fuente") : '-') . "\n");
        }
        foreach ($unidades as $unidad) {
            hash_update($h, $unidad['capitulo'] . "\0" . $unidad['texto'] . "\0");
        }
        return hash_final($h);
    }

    /**
     * @return Preparado|null null si no hay copia o no se puede confiar en ella
     */
    public function leer(string $clave, int $unidades): ?array
    {
        $ruta = $this->ruta($clave);
        if (!$this->carpetaSegura() || !is_file($ruta)) {
            return null;
        }
        $json = @file_get_contents($ruta);
        $datos = $json === false ? null : json_decode($json, true);
        if (!is_array($datos) || !isset($datos['temas'], $datos['texto'], $datos['indice'])
            || !self::listaDeListas($datos['texto'], $unidades) || !self::listaDeListas($datos['indice'], $unidades)
            || !is_array($datos['temas']) || !array_is_list($datos['temas']) || array_filter($datos['temas'], 'is_string') !== $datos['temas']) {
            return null;
        }
        return ['temas' => $datos['temas'], 'texto' => $datos['texto'], 'indice' => $datos['indice']];
    }

    /** @param Preparado $preparado */
    public function guardar(string $clave, array $preparado): void
    {
        if (!$this->carpetaSegura(true)) {
            return;
        }
        $json = json_encode($preparado, JSON_UNESCAPED_UNICODE);
        $temporal = tempnam($this->carpeta, 'tmp');
        if ($json === false || $temporal === false) {
            return;
        }
        // Se escribe aparte y se renombra, para que otro pedido nunca lea un archivo a medias.
        if (@file_put_contents($temporal, $json) === false || !@rename($temporal, $this->ruta($clave))) {
            @unlink($temporal);
            return;
        }
        $this->podar($this->ruta($clave));
    }

    private function ruta(string $clave): string
    {
        return $this->carpeta . '/' . $clave . '.json';
    }

    /** La carpeta es de esta persona, no es un enlace y no la puede escribir nadie más (otra cuenta podría dejar ahí una copia falsa). */
    private function carpetaSegura(bool $crear = false): bool
    {
        if ($crear && !is_dir($this->carpeta)) {
            @mkdir($this->carpeta, 0700, true);
        }
        if (!is_dir($this->carpeta) || is_link($this->carpeta)) {
            return false;
        }
        if (function_exists('posix_geteuid') && fileowner($this->carpeta) !== posix_geteuid()) {
            return false;
        }
        $permisos = fileperms($this->carpeta);
        return $permisos !== false && ($permisos & 0022) === 0;
    }

    /** Borra las copias más viejas hasta dejar MAX_COPIAS; nunca la que se acaba de guardar. */
    private function podar(string $conservar): void
    {
        $archivos = array_values(array_filter(glob($this->carpeta . '/*.json') ?: [], static fn (string $a): bool => $a !== $conservar));
        if (count($archivos) < self::MAX_COPIAS) {
            return;
        }
        usort($archivos, static fn (string $a, string $b): int => (int) filemtime($a) <=> (int) filemtime($b));
        foreach (array_slice($archivos, 0, count($archivos) - self::MAX_COPIAS + 1) as $viejo) {
            @unlink($viejo);
        }
    }

    /** @phpstan-assert-if-true list<list<string>> $valor */
    private static function listaDeListas(mixed $valor, int $largo): bool
    {
        if (!is_array($valor) || !array_is_list($valor) || count($valor) !== $largo) {
            return false;
        }
        foreach ($valor as $lista) {
            if (!is_array($lista) || !array_is_list($lista) || array_filter($lista, 'is_string') !== $lista) {
                return false;
            }
        }
        return true;
    }
}
