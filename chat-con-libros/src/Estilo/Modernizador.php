<?php
declare(strict_types=1);

namespace ChatLibros\Estilo;

use ChatLibros\Libros\CarpetaDeLibros;
use ChatLibros\Texto\Mayusculas;
use ChatLibros\Texto\Normalizador;

/**
 * Pone en español de hoy un texto en español antiguo, solo con reglas y tablas: es opcional y va por libro
 * (<libro>.modernizar.json junto al .txt; para una colección, modernizar.json dentro de su carpeta). Un libro sin
 * tabla no se modifica.
 *
 * Qué hace: cambia ortografía y palabras antiguas con las tablas («vuestra merced» → «usted», «mesmo» → «mismo»,
 * «decille» → «decirle»), pasa los pronombres pegados al verbo a su lugar («díjole» → «le dijo») y convierte el diálogo
 * con raya en «Sancho respondió: «…»». Lo único que puede agregar al texto del libro es lo que sale de la tabla, de
 * una forma «pronombre + verbo» o del verbo que dice quién habla; Parafraseador descarta la paráfrasis si sale otra
 * cosa. Es solo para español: en otro idioma no hace nada. Solo PHP.
 *
 * Formato de la tabla (ver pruebas/datos/modernizar-ejemplo.json): «frases» (se aplican antes), «palabras», «infinitivos»
 * («decille» → «decirle») y «sinonimos» (palabras que ya no se usan por otras de hoy con la misma concordancia).
 */
final class Modernizador
{
    /** @var array<string,string> */
    private array $frases;

    /** @var array<string,string> */
    private array $palabras;

    /** @var array<string,true> palabras que pueden salir sin estar en el pasaje: las de las tablas */
    private array $deTablas = [];

    /** @var array<string,true> y las de «le dijo», del último texto que pasó por aplicar(): las de uno anterior no valen para otro */
    private array $deEncliticos = [];

    /** @throws \RuntimeException si el archivo no es un JSON con la forma esperada */
    public function __construct(string $rutaTablas)
    {
        $tablas = json_decode(Normalizador::leer($rutaTablas) ?? '', true);
        if (!is_array($tablas)) {
            throw new \RuntimeException('La tabla de modernización no es un JSON válido: ' . basename($rutaTablas));
        }
        $this->frases = self::tabla($tablas, 'frases', $rutaTablas);
        $this->palabras = self::tabla($tablas, 'palabras', $rutaTablas) + self::tabla($tablas, 'infinitivos', $rutaTablas)
            + self::tabla($tablas, 'sinonimos', $rutaTablas);
        foreach ([$this->frases, $this->palabras] as $tabla) {
            foreach ($tabla as $nueva) {
                $this->deTablas += self::palabrasDe($nueva);
            }
        }
    }

    /**
     * Una de las tablas del archivo (vacía si no está): palabra antigua → palabra de hoy.
     *
     * @param array<mixed> $tablas
     * @return array<string,string>
     */
    private static function tabla(array $tablas, string $nombre, string $rutaTablas): array
    {
        $tabla = $tablas[$nombre] ?? [];
        if (!is_array($tabla) || array_filter($tabla, 'is_string') !== $tabla || ($tabla !== [] && array_is_list($tabla))) {
            throw new \RuntimeException("«{$nombre}» debe ser una lista de palabra → palabra en " . basename($rutaTablas));
        }
        return $tabla;
    }

    /** La tabla de un libro o de una colección si existe junto a él; null si no. */
    public static function paraRuta(string $ruta): ?self
    {
        $tabla = CarpetaDeLibros::junto($ruta, 'modernizar.json');
        return is_file($tabla) ? new self($tabla) : null;
    }

    /**
     * Las palabras que la modernización puede haber agregado (para la garantía de Parafraseador).
     *
     * @return array<string,true>
     */
    public function permitidas(): array
    {
        return $this->deTablas + $this->deEncliticos;
    }

    /** Las rayas de un diálogo a comillas (ver RayasDeDialogo). */
    public function dialogo(string $texto): string
    {
        return RayasDeDialogo::aComillas($texto);
    }

    /** «díjole» → «le dijo» (ver Enclitico); lo que agrega se anota como permitido. */
    public function enclitico(string $palabra): ?string
    {
        $nueva = Enclitico::separar($palabra);
        if ($nueva !== null) {
            $this->deEncliticos += self::palabrasDe($nueva);
        }
        return $nueva;
    }

    /** Las tablas y los pronombres pegados al verbo, palabra por palabra. */
    public function modernizar(string $texto): string
    {
        foreach ($this->frases as $vieja => $nueva) {
            $texto = self::reemplazarPalabra($texto, (string) $vieja, $nueva);
        }
        return preg_replace_callback('/\b\p{L}+\b/u', function (array $m): string {
            $min = mb_strtolower($m[0]);
            $nueva = $this->palabras[$min] ?? $this->enclitico($min);
            return $nueva === null ? $m[0] : self::comoMayuscula($m[0], $nueva);
        }, $texto) ?? $texto;
    }

    /** Dialogo y tablas, en ese orden: lo que Parafraseador muestra en el estilo «moderno». */
    public function aplicar(string $texto): string
    {
        $this->deEncliticos = [];
        return $this->modernizar($this->dialogo($texto));
    }

    /** @return array<string,true> */
    private static function palabrasDe(string $texto): array
    {
        return array_fill_keys(Normalizador::palabrasTalCual($texto), true);
    }

    private static function reemplazarPalabra(string $texto, string $vieja, string $nueva): string
    {
        return preg_replace_callback(
            '/(?<!\p{L})' . preg_quote($vieja, '/') . '(?!\p{L})/iu',
            static fn (array $m): string => self::comoMayuscula($m[0], $nueva),
            $texto,
        ) ?? $texto;
    }

    private static function comoMayuscula(string $original, string $nueva): string
    {
        $primera = mb_substr($original, 0, 1);
        return $primera !== mb_strtolower($primera) ? Mayusculas::inicial($nueva) : $nueva;
    }
}
