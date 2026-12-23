<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

require_once __DIR__ . '/Archivos.php';
require_once __DIR__ . '/LectorJsonl.php';

/**
 * Registro de eventos en JSON Lines: una línea por evento, sólo se añade.
 *
 *  - anotar() bloquea el archivo, y si ya pasó el límite de tamaño lo aparta
 *    (p. ej. cambios-20261118T201500Z-1a2b.jsonl) y empieza uno nuevo.
 *  - ultimas() lee desde el final, así que el coste no depende del tamaño del archivo.
 *
 * Solo se ven los eventos del archivo actual; los apartados quedan en la misma carpeta.
 */
final class RegistroJsonl
{
    public const LIMITE_BYTES = 5_000_000;

    public function __construct(
        private readonly string $ruta,
        private readonly int $limiteBytes = self::LIMITE_BYTES,
    ) {
    }

    /** @param array<string, mixed> $evento */
    public function anotar(array $evento): void
    {
        $linea = json_encode($evento, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
        Archivos::conBloqueo($this->ruta, 'el registro', function () use ($linea): void {
            clearstatcache(true, $this->ruta);
            if (is_file($this->ruta) && filesize($this->ruta) >= $this->limiteBytes) {
                $apartado = $this->apartado();
                if (!rename($this->ruta, $apartado)) {
                    throw new \RuntimeException("No se pudo apartar el registro en {$apartado}");
                }
            }
            $nuevo = !is_file($this->ruta);
            if (file_put_contents($this->ruta, $linea, FILE_APPEND) === false) {
                throw new \RuntimeException('No se pudo anotar en el registro.');
            }
            if ($nuevo) {
                @chmod($this->ruta, Archivos::MODO_ARCHIVO);
            }
        });
    }

    /**
     * Los últimos $n eventos del archivo actual, el más nuevo primero.
     *
     * @return list<array<string, mixed>>
     */
    public function ultimas(int $n): array
    {
        return LectorJsonl::ultimas($this->ruta, $n);
    }

    private function apartado(): string
    {
        $base = pathinfo($this->ruta, PATHINFO_FILENAME);
        $ext = pathinfo($this->ruta, PATHINFO_EXTENSION);
        return dirname($this->ruta) . '/' . $base . '-' . gmdate('Ymd\THis\Z') . '-' . bin2hex(random_bytes(2))
            . ($ext !== '' ? '.' . $ext : '');
    }
}
