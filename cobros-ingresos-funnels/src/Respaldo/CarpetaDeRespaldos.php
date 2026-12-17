<?php

declare(strict_types=1);

namespace App\Respaldo;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;

/**
 * La carpeta donde quedan los respaldos de una base: la prepara (0700), lista los que hay (del mas nuevo al mas
 * viejo, por la hora UTC del nombre) y borra los viejos. Solo toca archivos de esa misma base con el nombre
 * nombre-AAAAMMDD-HHMMSS.dump: nunca un enlace, nunca algo de otra base, nunca algo que no se llame asi.
 */
final class CarpetaDeRespaldos
{
    /** Un ".parcial" mas viejo que esto es de una corrida que murio: se borra. */
    private const SEGUNDOS_PARA_PARCIAL_ABANDONADO = 86_400;

    public function __construct(
        private readonly string $ruta,
        private readonly string $nombreDeLaBase,
        private readonly int $diasAConservar,
    ) {
    }

    public function ruta(): string
    {
        return $this->ruta;
    }

    /** @throws RespaldoFallido */
    public function preparar(): void
    {
        if (is_link($this->ruta) || (file_exists($this->ruta) && !is_dir($this->ruta))) {
            throw new RespaldoFallido("{$this->ruta} existe y no es una carpeta (o es un enlace): elegí otra con --carpeta.");
        }
        if (!is_dir($this->ruta) && !@mkdir($this->ruta, 0700, true) && !is_dir($this->ruta)) {
            throw new RespaldoFallido("No se pudo crear la carpeta {$this->ruta}.");
        }
        if (!is_writable($this->ruta)) {
            throw new RespaldoFallido("No se puede escribir en la carpeta {$this->ruta}.");
        }
    }

    /** @return list<array{nombre: string, momento: DateTimeImmutable, bytes: int}> los respaldos de esta base, del mas nuevo al mas viejo */
    public function existentes(): array
    {
        $patron = '/^' . preg_quote($this->nombreDeLaBase, '/') . '-(\d{8}-\d{6})\.dump$/';
        $encontrados = [];
        foreach (scandir($this->ruta) ?: [] as $nombre) {
            $ruta = $this->ruta . '/' . $nombre;
            if (preg_match($patron, $nombre, $m) !== 1 || is_link($ruta) || !is_file($ruta)) {
                continue;
            }
            $momento = DateTimeImmutable::createFromFormat('!Ymd-His', $m[1], new DateTimeZone('UTC'));
            if ($momento === false) {
                continue;
            }
            $encontrados[] = ['nombre' => $nombre, 'momento' => $momento, 'bytes' => (int) filesize($ruta)];
        }
        usort($encontrados, static fn (array $a, array $b): int => $b['momento'] <=> $a['momento']);

        return $encontrados;
    }

    /** @return array{nombre: string, bytes: int}|null */
    public function ultimo(): ?array
    {
        $primero = $this->existentes()[0] ?? null;

        return $primero === null ? null : ['nombre' => $primero['nombre'], 'bytes' => $primero['bytes']];
    }

    /**
     * Borra los respaldos de esta base de mas de $diasAConservar dias (menos $conservar, el que
     * acaba de salir) y los ".parcial" abandonados. Solo se llama despues de un respaldo bueno.
     *
     * @return list<string> los nombres borrados
     */
    public function borrarLosViejos(DateTimeImmutable $ahora, string $conservar): array
    {
        $limite = $ahora->sub(new DateInterval('P' . $this->diasAConservar . 'D'));
        $borrados = [];

        foreach ($this->existentes() as $respaldo) {
            if ($respaldo['nombre'] !== $conservar && $respaldo['momento'] < $limite && @unlink($this->ruta . '/' . $respaldo['nombre'])) {
                $borrados[] = $respaldo['nombre'];
            }
        }

        $parciales = '/^' . preg_quote($this->nombreDeLaBase, '/') . '-\d{8}-\d{6}\.dump\.parcial$/';
        foreach (scandir($this->ruta) ?: [] as $nombre) {
            $ruta = $this->ruta . '/' . $nombre;
            if (preg_match($parciales, $nombre) === 1 && is_file($ruta) && !is_link($ruta) && time() - (int) filemtime($ruta) > self::SEGUNDOS_PARA_PARCIAL_ABANDONADO && @unlink($ruta)) {
                $borrados[] = $nombre;
            }
        }

        return $borrados;
    }
}
