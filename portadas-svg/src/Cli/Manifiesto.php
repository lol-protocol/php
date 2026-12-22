<?php

declare(strict_types=1);

namespace PortadasSvg\Cli;

use PortadasSvg\Apoyo\Numeros;

use PortadasSvg\Libro\Libro;

/**
 * El resumen de una corrida del generador: por libro, qué carpeta, si se escribió o estaba al día, qué archivos (con su
 * tamaño) y qué avisos; y en total, cuántos libros, bytes, avisos y segundos. Es lo que escribe `--manifiesto` y lo que
 * imprime `--json`.
 */
final class Manifiesto
{
    private const MEGABYTE = 1048576;

    /** @var list<array<string, mixed>> */
    private array $libros = [];
    private int $escritos = 0;
    private int $bytes = 0;
    private int $avisos = 0;
    private readonly float $inicio;

    /** @param list<string> $filasOmitidas las filas de lista que se saltaron con `--omitir-errores` */
    public function __construct(private readonly array $filasOmitidas = [])
    {
        $this->inicio = microtime(true);
    }

    /**
     * Anota un libro.
     *
     * @param array<string, int> $archivos nombre del archivo => tamaño en bytes
     * @param list<string> $avisos
     */
    public function agregar(Libro $libro, string $carpeta, bool $alDia, array $archivos, array $avisos): void
    {
        $this->libros[] = [
            'id' => $libro->id, 'titulo' => $libro->textos->titulo, 'autor' => $libro->textos->autor, 'carpeta' => $carpeta,
            'estado' => $alDia ? 'sin cambios' : 'escrito', 'archivos' => $archivos, 'avisos' => $avisos,
        ];
        $this->escritos += $alDia ? 0 : 1;
        $this->bytes += array_sum($archivos);
        $this->avisos += count($avisos);
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        $total = count($this->libros);

        return [
            'libros' => $this->libros, 'total' => $total, 'escritos' => $this->escritos, 'sin_cambios' => $total - $this->escritos,
            'avisos' => $this->avisos, 'filas_omitidas' => $this->filasOmitidas, 'bytes' => $this->bytes,
            'segundos' => round(microtime(true) - $this->inicio, 2),
        ];
    }

    public function json(): string
    {
        return json_encode($this->datos(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
    }

    /** Una línea: «N libros (X escritos, Y sin cambios), A avisos, Z MB, T s». */
    public function resumen(): string
    {
        $total = count($this->libros);
        $segundos = round(microtime(true) - $this->inicio, 2);

        return sprintf("%d libros (%d escritos, %d sin cambios), %d avisos, %s MB, %s s\n", $total, $this->escritos, $total - $this->escritos, $this->avisos, Numeros::coma($this->bytes / self::MEGABYTE), Numeros::coma($segundos));
    }

    public function cuantos(): int
    {
        return count($this->libros);
    }
}
