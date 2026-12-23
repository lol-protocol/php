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

    private CarpetaDeCopias $copias;

    private const VERSION = 1;

    /** Lo que decide cómo se lleva un texto a términos: si cambia, la copia ya no vale (el texto ya partido va aparte en la clave). */
    public const FUENTES = [
        'src/Texto/Idioma.php', 'src/Texto/Plegado.php', 'src/Texto/Raiz.php', 'src/Texto/Cjk.php', 'src/Texto/Lineas.php',
        'src/Texto/Normalizador.php', 'src/Busqueda/PreparadorDeTerminos.php', 'datos/estaticos/plegado.tsv',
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
        $json = $this->copias->leer($clave);
        $datos = $json === null ? null : json_decode($json, true);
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
        $json = json_encode($preparado, JSON_UNESCAPED_UNICODE);
        if ($json !== false) {
            $this->copias->guardar($clave, $json);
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
