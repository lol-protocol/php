<?php
declare(strict_types=1);

namespace ChatLibros\Busqueda;

use ChatLibros\Rutas;
use ChatLibros\Texto\Idioma;

/**
 * Guarda en disco los índices de un libro largo ya armados, para que la web (que arranca un proceso por pedido) no los vuelva
 * a armar en cada pregunta: en un libro largo en chino eran varios segundos y cientos de MB.
 *
 * Es solo una ayuda: si la carpeta no se puede usar, si un archivo no se lee o no tiene el formato esperado, se calcula como
 * siempre. Se guardan datos, nunca código ni objetos serializados: una línea JSON con los temas, el largo de cada sección de
 * los índices y una suma de comprobación, y detrás las secciones (ver IndiceCompacto). La clave es un resumen del texto, de los
 * ajustes y del código y los datos que lo normalizan, así que cambiar cualquiera de ellos deja la copia vieja sin uso.
 *
 * @phpstan-type Preparado array{temas:list<string>, indice:Indice, texto:Indice|null}
 */
final class CacheDeTerminos
{
    /** Debajo de esto el cálculo es tan rápido que no vale la pena guardar nada. */
    public const MIN_UNIDADES = 500;

    /** Cuántas copias se guardan como máximo (se borran las más viejas). */
    public const MAX_COPIAS = 16;

    private CarpetaDeCopias $copias;

    private const VERSION = 2;

    /** Suma de comprobación rápida: descarta una copia cortada o dañada (de quien escribe en la carpeta cuida CarpetaDeCopias). */
    private const SUMA = 'xxh3';

    /**
     * El resumen con que se nombra una copia. Se calcula sobre el libro entero en cada pregunta, así que tiene que ser rápido, y no
     * hace falta que sea criptográfico: solo distingue los libros de esta persona dentro de su carpeta.
     */
    private const RESUMEN = 'xxh128';

    /** Lo que decide cómo se lleva un texto a términos y cómo se arma el índice: si cambia, la copia ya no vale (el texto ya partido va aparte en la clave). */
    public const FUENTES = [
        'src/Texto/Idioma.php', 'src/Texto/PalabrasDeIdioma.php', 'src/Texto/Plegado.php', 'src/Texto/Raiz.php', 'src/Texto/Cjk.php', 'src/Texto/Lineas.php',
        'src/Texto/Normalizador.php', 'src/Busqueda/PreparadorDeTerminos.php', 'src/Busqueda/Indice.php', 'src/Busqueda/IndiceCompacto.php',
        'datos/estaticos/plegado.tsv',
    ];

    public function __construct(string $carpeta)
    {
        $this->copias = new CarpetaDeCopias($carpeta, self::MAX_COPIAS);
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
        $h = hash_init(self::RESUMEN);
        hash_update($h, self::VERSION . '|' . $idioma->codigo . '|' . $ajustes->ventana . '|' . $ajustes->solape . '|' . $ajustes->corto
            . '|' . (int) $ajustes->titulo . '|' . (int) $ajustes->dosPasos . '|' . PHP_VERSION_ID . "\n");
        $proyecto = Rutas::raiz();
        foreach (array_merge(self::FUENTES, ["datos/estaticos/idiomas/{$idioma->codigo}.tsv"]) as $fuente) {
            hash_update($h, $fuente . ':' . (is_file("$proyecto/$fuente") ? (string) hash_file(self::RESUMEN, "$proyecto/$fuente") : '-') . "\n");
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
        $copia = $this->copias->leer($clave);
        $fin = $copia === null ? false : strpos($copia, "\n");
        if ($copia === null || $fin === false) {
            return null;
        }
        $datos = json_decode(substr($copia, 0, $fin), true);
        $temas = is_array($datos) ? ($datos['temas'] ?? null) : null;
        $largos = is_array($datos) ? ($datos['largos'] ?? null) : null;
        if (!is_array($temas) || !array_is_list($temas) || array_filter($temas, 'is_string') !== $temas
            || !is_array($largos) || array_filter($largos, static fn (mixed $l): bool => is_int($l) && $l >= 0) !== $largos
            || array_sum($largos) !== strlen($copia) - $fin - 1) {
            return null;
        }
        $suma = hash_init(self::SUMA);
        $secciones = [];
        $desde = $fin + 1;
        foreach (array_values($largos) as $largo) {
            $secciones[] = $seccion = substr($copia, $desde, $largo);
            hash_update($suma, $seccion);
            $desde += $largo;
        }
        unset($copia);
        if (hash_final($suma) !== ($datos['suma'] ?? null)) {
            return null;
        }
        $porIndice = count(IndiceCompacto::SECCIONES);
        $indices = [];
        foreach (array_chunk($secciones, $porIndice) as $delIndice) {
            $compacto = count($delIndice) === $porIndice
                ? IndiceCompacto::desdeSecciones(array_combine(IndiceCompacto::SECCIONES, $delIndice), $unidades)
                : null;
            if ($compacto === null) {
                return null;
            }
            $indices[] = new Indice($compacto);
        }
        return $indices === [] ? null : ['temas' => $temas, 'indice' => $indices[0], 'texto' => $indices[1] ?? null];
    }

    /** @param Preparado $preparado */
    public function guardar(string $clave, array $preparado): void
    {
        $secciones = array_values($preparado['indice']->datos()->secciones());
        if ($preparado['texto'] !== null) {
            array_push($secciones, ...array_values($preparado['texto']->datos()->secciones()));
        }
        $suma = hash_init(self::SUMA);
        foreach ($secciones as $seccion) {
            hash_update($suma, $seccion);
        }
        $cabecera = json_encode(
            ['temas' => $preparado['temas'], 'largos' => array_map('strlen', $secciones), 'suma' => hash_final($suma)],
            JSON_UNESCAPED_UNICODE,
        );
        if ($cabecera !== false) {
            $this->copias->guardar($clave, [$cabecera . "\n", ...$secciones]);
        }
    }
}
