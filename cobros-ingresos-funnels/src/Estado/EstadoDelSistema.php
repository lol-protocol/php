<?php

declare(strict_types=1);

namespace App\Estado;

use App\Nucleo\Database;
use App\Nucleo\Migrador;
use App\Repositories\Clientes\PurgaDeAnonimizados;
use App\Respaldo\RespaldoDeLaBase;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use Throwable;

/**
 * Lo que alguien que opera el panel quiere saber en una mirada, sin abrir cuatro comandos: si la base responde,
 * si las migraciones estan al dia, si las tasas de cambio son reales y recientes y si hay un respaldo reciente.
 * Es lo que muestra bin/estado.php, y como termina con 1 cuando algo pide atencion, sirve de cron o de
 * monitoreo. Solo lee: no migra, no actualiza tasas ni respalda.
 *
 * Cada comprobacion es una fila (tema, ok, detalle). Si la base no responde se devuelve solo esa fila: sin ella
 * no se puede mirar nada mas, y el resto de las filas sobre una base que no esta serian ruido.
 *
 * No comprueba que el servidor web proteja el panel (eso lo hace bin/comprobar_acceso.php, que necesita la
 * direccion publica y sale a la red), ni que el respaldo se pueda restaurar (lo comprueba respaldar.php al
 * hacerlo), ni copia en otra maquina.
 *
 * @phpstan-type Fila array{tema: string, ok: bool, detalle: string}
 */
final class EstadoDelSistema
{
    public function __construct(
        private readonly Migrador $migrador,
        private readonly RespaldoDeLaBase $respaldos,
    ) {
    }

    /** @return non-empty-list<Fila> siempre trae al menos la fila de la base */
    public function comprobar(?DateTimeImmutable $ahora = null): array
    {
        $ahora ??= new DateTimeImmutable('now', new DateTimeZone('UTC'));

        $base = $this->base();
        if (!$base['ok']) {
            return [$base];
        }

        return [$base, $this->migraciones(), ComprobacionDeTasas::fila($ahora), ComprobacionDeRespaldos::fila($this->respaldos, $ahora), $this->anonimizados()];
    }

    /** @param list<Fila> $filas */
    public static function todoEnOrden(array $filas): bool
    {
        foreach ($filas as $fila) {
            if (!$fila['ok']) {
                return false;
            }
        }

        return true;
    }

    /** @return Fila */
    private function base(): array
    {
        try {
            $version = Database::connection()->query('SHOW server_version')->fetchColumn();
        } catch (Throwable $e) {
            // El mensaje de PDO trae el servidor y el usuario, pero nunca la clave; en una sola linea, para la columna.
            return ['tema' => 'Base de datos', 'ok' => false, 'detalle' => 'no responde: ' . trim((string) preg_replace('/\s+/', ' ', $e->getMessage()))];
        }

        return ['tema' => 'Base de datos', 'ok' => true, 'detalle' => 'PostgreSQL ' . (string) $version . ', responde'];
    }

    /** @return Fila */
    private function migraciones(): array
    {
        $pendientes = $this->migrador->pendientes();
        if ($pendientes === []) {
            return ['tema' => 'Migraciones', 'ok' => true, 'detalle' => 'al día (' . count($this->migrador->aplicadas()) . ' aplicadas)'];
        }

        return [
            'tema' => 'Migraciones',
            'ok' => false,
            'detalle' => count($pendientes) . ' sin aplicar (' . implode(', ', $pendientes) . '): corra php bin/migrar.php',
        ];
    }

    /**
     * Los datos originales de un cliente anonimizado se guardan 7 dias (migracion 022) y despues los borra
     * bin/purgar_anonimizados.php (cron diario). Si hay vencidos todavia, el cron no esta corriendo y los datos
     * personales siguen guardados aunque la pantalla ya no ofrezca deshacer.
     *
     * @return Fila
     */
    private function anonimizados(): array
    {
        $vencidos = (new PurgaDeAnonimizados())->pendientesDePurga();
        if ($vencidos > 0) {
            return [
                'tema' => 'Anonimizados',
                'ok' => false,
                'detalle' => $vencidos . ' cliente' . ($vencidos === 1 ? '' : 's') . ' con el plazo para deshacer vencido y sus datos originales todavía guardados: el cron de php bin/purgar_anonimizados.php no está corriendo',
            ];
        }

        return ['tema' => 'Anonimizados', 'ok' => true, 'detalle' => 'sin datos originales vencidos por purgar'];
    }

    /** «hace 5 min», «hace 3 h» o «hace 4 días»: lo bastante para ver si algo esta viejo. Una fecha futura es «ahora». */
    public static function hace(DateTimeImmutable $momento, DateTimeImmutable $ahora): string
    {
        $segundos = max(0, $ahora->getTimestamp() - $momento->getTimestamp());

        return match (true) {
            $segundos < 3600 => 'hace ' . intdiv($segundos, 60) . ' min',
            $segundos < 172_800 => 'hace ' . intdiv($segundos, 3600) . ' h',
            default => 'hace ' . intdiv($segundos, 86_400) . ' días',
        };
    }
}
