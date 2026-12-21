<?php

declare(strict_types=1);

namespace App\Support\Operacion;

use App\Repositories\Genealogy\EntregaRepository;
use App\Repositories\Genealogy\RectificacionRepository;
use App\Repositories\Genealogy\RetiroRepository;
use App\Repositories\Genealogy\SupresionRepository;
use App\Support\Datos\Database;
use App\Support\Nucleo\Config;

/**
 * Los comandos de bin/persona.php (lo que el sitio guarda de una persona, y borrarlo): la sintaxis está en el
 * comentario de ese script. Escribe en la salida y en STDERR como él y devuelve el código de salida:
 * 0 hecho, 1 no existe la persona o el pedido, 2 error de uso o base no lista.
 *
 * @deprecated desde el 21 dic 2026: bin/persona.php ya no la usa. Sus órdenes pasaron a src/Cli/Persona/ (Argumentos,
 *             Consultar, Suprimir, Corregir y Entrega), un archivo por tema como PedidosRetiro, Respaldo y Solicitudes.
 *             Se conserva como referencia, como pide CLAUDE.md para el código sin uso.
 */
final class PersonaCli
{
    private const CON_ID = ['acceso', 'resumen', 'suprimir', 'rectificar', 'rectificacion', 'entrega'];

    private string $orden = '';
    private bool $confirmar = false;
    private ?int $pedido = null;
    private ?int $id = null;
    private ?string $que = null;
    private ?int $dias = null;
    private bool $revocar = false;
    private ?int $suceso = null;

    /** @param list<string> $argv el argv del script, con su nombre en [0] */
    public function ejecutar(array $argv): int
    {
        if (!$this->leer($argv)) {
            fwrite(STDERR, self::uso());

            return 2;
        }

        try {
            $db = Database::forSite('genealogy');
            $repo = new SupresionRepository($db);

            return match ($this->orden) {
                'reaplicar' => $this->reaplicar($repo),
                'rectificar' => $this->rectificar($db),
                'resumen' => $this->resumen($repo),
                'entrega' => $this->entrega($db),
                'rectificacion' => $this->rectificacion($repo),
                default => $this->accesoOSuprimir($db, $repo),
            };
        } catch (\DomainException $e) {
            fwrite(STDERR, $e->getMessage() . "\n");

            return 1;
        } catch (\PDOException) {
            fwrite(STDERR, "No se pudo leer la base (¿falta correr bin/migrate.php genealogy?).\n");

            return 2;
        }
    }

    private static function uso(): string
    {
        return "Uso: php bin/persona.php acceso <id>\n"
            . "     php bin/persona.php resumen <id>\n"
            . "     php bin/persona.php suprimir <id> [--pedido=N] [--confirmar]\n"
            . "     php bin/persona.php rectificar <id> <tabla.columna>=<valor> [--suceso=N] [--pedido=N] [--confirmar]\n"
            . "     php bin/persona.php rectificacion <id> <tabla.columna> [--pedido=N]\n"
            . "     php bin/persona.php entrega <id> [--dias=7] | entrega <id> --revocar\n"
            . "     php bin/persona.php reaplicar [--confirmar]\n";
    }

    /**
     * Lee la orden y sus opciones; false si el uso está mal.
     *
     * @param list<string> $argv
     */
    private function leer(array $argv): bool
    {
        $this->orden = $argv[1] ?? '';
        foreach (array_slice($argv, 2) as $argumento) {
            if ($argumento === '--confirmar') {
                $this->confirmar = true;
            } elseif (preg_match('/^--pedido=(\d+)$/', $argumento, $m) === 1 && in_array($this->orden, ['suprimir', 'rectificar', 'rectificacion'], true)) {
                $this->pedido = (int)$m[1];
            } elseif (preg_match('/^--dias=(\d+)$/', $argumento, $m) === 1 && $this->orden === 'entrega') {
                $this->dias = (int)$m[1];
            } elseif ($argumento === '--revocar' && $this->orden === 'entrega') {
                $this->revocar = true;
            } elseif (preg_match('/^--suceso=(\d+)$/', $argumento, $m) === 1 && $this->orden === 'rectificar') {
                $this->suceso = (int)$m[1];
            } elseif ($this->id === null && ctype_digit($argumento) && in_array($this->orden, self::CON_ID, true)) {
                $this->id = (int)$argumento;
            } elseif (in_array($this->orden, ['rectificar', 'rectificacion'], true) && $this->id !== null && $this->que === null) {
                $this->que = $argumento;
            } else {
                return false;
            }
        }
        $necesitaId = in_array($this->orden, self::CON_ID, true);

        return !(
            !in_array($this->orden, [...self::CON_ID, 'reaplicar'], true) || $necesitaId !== ($this->id !== null)
            || (in_array($this->orden, ['acceso', 'resumen', 'rectificacion', 'entrega'], true) && $this->confirmar)
            || in_array($this->orden, ['rectificar', 'rectificacion'], true) !== ($this->que !== null)
            || ($this->orden === 'rectificar' && !str_contains((string)$this->que, '='))
            || ($this->revocar && $this->dias !== null)
        );
    }

    private function reaplicar(SupresionRepository $repo): int
    {
        $volvieron = $repo->volvieron();
        if ($volvieron === []) {
            echo "Ninguna persona suprimida está en la base: no hay nada que volver a quitar.\n";

            return 0;
        }
        echo count($volvieron) . ' ' . (count($volvieron) === 1 ? 'persona suprimida volvió' : 'personas suprimidas volvieron')
            . ' con la copia de seguridad: ' . implode(', ', $volvieron) . ".\n";
        if (!$this->confirmar) {
            echo "Nada cambió. Para quitarlas otra vez, repetir con --confirmar.\n";

            return 0;
        }
        $repo->reaplicar();
        echo "Quitadas otra vez.\n";

        return 0;
    }

    private function rectificar(Database $db): int
    {
        $id = (int)$this->id;
        [$campo, $valor] = explode('=', (string)$this->que, 2);
        $r = (new RectificacionRepository($db))->rectificar($id, $campo, $valor, $this->suceso, $this->pedido, $this->confirmar);
        echo $this->confirmar
            ? "Corregido {$campo} de la persona {$id}. Anotada la corrección {$r['correccion']} (sin el valor).\n"
            : "Se corregiría {$campo} de la persona {$id}.\n";
        echo RectificacionRepository::loQueVeUnVisitante($r) . "\n";
        if ($r['aviso_grupo'] !== null) {
            echo $r['aviso_grupo'] . "\n";
        }
        echo $this->confirmar ? "Mira la página como visitante y como propietario.\n" : "Nada cambió. Para hacerlo, repetir con --confirmar.\n";

        return 0;
    }

    private function resumen(SupresionRepository $repo): int
    {
        $id = (int)$this->id;
        $texto = $repo->resumenLegible($id);
        if ($texto === null) {
            fwrite(STDERR, "No existe la persona {$id}.\n");

            return 1;
        }
        // The draft goes alone to stdout (to paste or pipe); what to do with it, to stderr.
        fwrite(STDERR, "Borrador para revisar antes de mandar: solo dice lo que un visitante ya ve y cuántas cosas hay, nunca fechas, lugares ni nombres de parientes.\n"
            . "Añade el saludo, y comprueba antes quién pide (docs/SOLICITUDES.md).\n\n");
        echo $texto;

        return 0;
    }

    private function entrega(Database $db): int
    {
        $id = (int)$this->id;
        $entregas = new EntregaRepository($db);
        if ($this->revocar) {
            $n = $entregas->revocar($id);
            echo $n === 0
                ? "La persona {$id} no tenía entregas vigentes.\n"
                : ($n === 1 ? 'Se terminó 1 entrega vigente' : "Se terminaron {$n} entregas vigentes") . " de la persona {$id}.\n";

            return 0;
        }
        $e = $entregas->crear($id, $this->dias ?? EntregaRepository::VIGENCIA_DIAS);
        $base = rtrim((string)Config::get('SITE_URL_GENEALOGY', ''), '/') ?: 'https://TU-DOMINIO';
        echo "Entrega {$e['id']} para la persona {$id}: vigente hasta el {$e['vence_en']}, se abre hasta " . EntregaRepository::MAX_VISTAS
            . ' veces y se bloquea con ' . EntregaRepository::MAX_INTENTOS . " claves malas.\n\n"
            . "Enlace (mándalo por un medio):\n  {$base}/e/{$e['token']}/\n\n"
            . "Clave (mándala por OTRO medio; no se vuelve a mostrar):\n  {$e['clave']}\n\n"
            . "La página muestra lo que el sitio oculta a un visitante. Mándalos solo después de comprobar quién pide (docs/SOLICITUDES.md).\n"
            . "Si se mandan al medio equivocado: php bin/persona.php entrega {$id} --revocar\n";

        return 0;
    }

    private function rectificacion(SupresionRepository $repo): int
    {
        $numero = $repo->rectificar((int)$this->id, (string)$this->que, $this->pedido);
        echo "Anotada la corrección {$numero}: {$this->que} de la persona {$this->id}. No se guardó ningún valor.\n";

        return 0;
    }

    private function accesoOSuprimir(Database $db, SupresionRepository $repo): int
    {
        $id = (int)$this->id;
        $acceso = $repo->acceso($id);
        if ($acceso === null) {
            fwrite(STDERR, "No existe la persona {$id}.\n");

            return 1;
        }

        if ($this->orden === 'acceso') {
            $acceso['generado_en'] = date('Y-m-d H:i:s');
            echo json_encode($acceso, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";

            return 0;
        }

        $nombres = (string)$acceso['persona']['nombres'];
        $apellidos = (string)$acceso['persona']['apellidos'];
        echo "Persona {$id}: {$nombres} {$apellidos}\n";
        if (!$this->confirmar) {
            echo "Se quitaría:\n";
            foreach ($repo->resumen($id) as $que => $cuantas) {
                echo "  {$que}: {$cuantas}\n";
            }
            self::imprimirMenciones($repo->menciones($nombres, $apellidos));
            echo "Nada cambió. Para suprimirla, repetir con --confirmar. Sin una copia de seguridad no se puede deshacer.\n";

            return 0;
        }

        $quitado = $repo->suprimir($id, $this->pedido);
        echo "Suprimida. Se quitó:\n";
        foreach ($quitado as $que => $cuantas) {
            echo "  {$que}: {$cuantas}\n";
        }
        if ($this->pedido !== null) {
            $nota = 'Datos de la persona suprimidos el ' . date('Y-m-d') . '.';
            echo (new RetiroRepository($db))->decidir($this->pedido, 'retirar', $nota)
                ? "El pedido {$this->pedido} quedó como «retirado» con esa nota.\n"
                : "No se pudo anotar el pedido {$this->pedido}: anótalo en /0/3/.\n";
        }
        self::imprimirMenciones($repo->menciones($nombres, $apellidos));
        echo "Si se restaura una copia de seguridad vieja, corre: php bin/persona.php reaplicar --confirmar\n";

        return 0;
    }

    /** @param array<string, array{total: int, ids: list<int>}> $menciones */
    private static function imprimirMenciones(array $menciones): void
    {
        if ($menciones === []) {
            echo "Ningún texto libre (descripciones, títulos, notas) nombra a esa persona.\n";

            return;
        }
        echo "Textos libres que nombran a esa persona: se leen y se corrigen a mano, esto no los toca.\n";
        foreach ($menciones as $donde => $hallazgo) {
            $mas = $hallazgo['total'] > count($hallazgo['ids']) ? ' …' : '';
            echo sprintf("  %s: %d (ids %s%s)\n", $donde, $hallazgo['total'], implode(', ', $hallazgo['ids']), $mas);
        }
    }
}
