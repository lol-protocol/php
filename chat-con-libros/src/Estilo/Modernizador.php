<?php
declare(strict_types=1);

namespace ChatLibros\Estilo;

use ChatLibros\Libros\CarpetaDeLibros;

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

    /** @var array<string,true> palabras que pueden salir sin estar en el pasaje: las de las tablas y las de «le dijo» */
    private array $permitidas = [];

    public function __construct(string $rutaTablas)
    {
        $t = json_decode((string) file_get_contents($rutaTablas), true, 512, JSON_THROW_ON_ERROR);
        $this->frases = $t['frases'] ?? [];
        $this->palabras = ($t['palabras'] ?? []) + ($t['infinitivos'] ?? []) + ($t['sinonimos'] ?? []);
        foreach ([$this->frases, $this->palabras] as $tabla) {
            foreach ($tabla as $nueva) {
                $this->permitir($nueva);
            }
        }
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
        return $this->permitidas;
    }

    /** Las rayas de un diálogo a comillas (ver RayasDeDialogo). */
    public function dialogo(string $texto): string
    {
        return RayasDeDialogo::aComillas($texto);
    }

    /** «díjole» → «le dijo» (ver Enclitico); lo que agrega se anota como permitido. */
    public function enclitico(string $w): ?string
    {
        $nueva = Enclitico::separar($w);
        if ($nueva !== null) {
            $this->permitir($nueva);
        }
        return $nueva;
    }

    /** Las tablas y los pronombres pegados al verbo, palabra por palabra. */
    public function modernizar(string $texto): string
    {
        foreach ($this->frases as $vieja => $nueva) {
            $texto = self::reemplazarPalabra($texto, $vieja, $nueva);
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
        return $this->modernizar($this->dialogo($texto));
    }

    private function permitir(string $texto): void
    {
        preg_match_all('/\p{L}+/u', mb_strtolower($texto), $m);
        foreach ($m[0] as $w) {
            $this->permitidas[$w] = true;
        }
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
        return $primera !== mb_strtolower($primera) ? self::mayuscula($nueva) : $nueva;
    }

    private static function mayuscula(string $s): string
    {
        return mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1);
    }
}
