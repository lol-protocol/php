<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

require_once __DIR__ . '/Archivos.php';
require_once __DIR__ . '/AccionProgramada.php';
require_once __DIR__ . '/ConReloj.php';
require_once __DIR__ . '/ProgramadosArchivo.php';
require_once __DIR__ . '/ProgramadosEjecucion.php';

/**
 * Cambios programados: encender o apagar una función, o aplicar una escena, a una hora dada (UTC).
 *
 * Nada se ejecuta solo: `php bin/programados.php ejecutar` aplica lo vencido y se pone en un cron (cada minuto).
 * Cada cambio programado queda `pendiente`, y pasa a `hecho`, `error` (con el motivo: por ejemplo, que ya no
 * se pueda aplicar sin romper una dependencia) o `cancelado`. Un error no se reintenta.
 *
 * Archivo: var/programados.json. Los terminados se conservan hasta MAX_TERMINADOS.
 */
final class Programados
{
    public const MAX_PENDIENTES = 200;
    public const MAX_TERMINADOS = 100;
    public const MAX_ADELANTO_SEGUNDOS = 366 * 86400;

    use ConReloj;
    use ProgramadosEjecucion;
    use ProgramadosArchivo;

    /** @param (\Closure(): int)|null $reloj solo para pruebas */
    public function __construct(private readonly string $ruta, ?\Closure $reloj = null)
    {
        $this->reloj = $reloj;
    }

    /**
     * Programa una escena (`['escena' => id]`) o un cambio (`['ref' => ref, 'valor' => bool]`).
     *
     * @param array<string, mixed> $accion
     * @param int $cuando marca de tiempo UTC
     * @return string el id del cambio programado
     */
    public function agendar(int $cuando, array $accion, string $quien): string
    {
        $accion = AccionProgramada::normalizar($accion);
        $ahora = $this->ahora();
        if ($cuando <= $ahora) {
            throw new \InvalidArgumentException('La hora tiene que ser futura (UTC).');
        }
        if ($cuando > $ahora + self::MAX_ADELANTO_SEGUNDOS) {
            throw new \InvalidArgumentException('No se programa con más de un año de adelanto.');
        }
        $id = bin2hex(random_bytes(4));
        $quien = Archivos::limpiarTexto($quien, Archivos::LARGO_QUIEN);
        $this->modificar(function (array $lista) use ($id, $cuando, $accion, $quien, $ahora): array {
            $pendientes = count(array_filter($lista, static fn (array $p): bool => $p['estado'] === 'pendiente'));
            if ($pendientes >= self::MAX_PENDIENTES) {
                throw new \RuntimeException('Hay demasiados cambios programados pendientes.');
            }
            $lista[] = ['id' => $id, 'cuando' => $cuando, 'accion' => $accion, 'creado_por' => $quien,
                'creado' => $ahora, 'estado' => 'pendiente', 'resultado' => ''];
            return $lista;
        });
        return $id;
    }

    /** @return list<array<string, mixed>> todos, por hora; los pendientes primero */
    public function listar(): array
    {
        $lista = $this->leer();
        usort($lista, static function (array $a, array $b): int {
            return [$a['estado'] === 'pendiente' ? 0 : 1, $a['cuando']] <=> [$b['estado'] === 'pendiente' ? 0 : 1, $b['cuando']];
        });
        return $lista;
    }

    /** @throws \RuntimeException si no existe o ya no está pendiente */
    public function cancelar(string $id): void
    {
        $this->modificar(function (array $lista) use ($id): array {
            foreach ($lista as &$p) {
                if ($p['id'] === $id) {
                    if ($p['estado'] !== 'pendiente') {
                        throw new \RuntimeException("El cambio «{$id}» ya no está pendiente ({$p['estado']}).");
                    }
                    $p['estado'] = 'cancelado';
                    return $lista;
                }
            }
            throw new \RuntimeException("No existe el cambio programado «{$id}».");
        });
    }

    // --- internas --------------------------------------------------------------
}
