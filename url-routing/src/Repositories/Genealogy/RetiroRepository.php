<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Repository;

/**
 * Pedidos de retiro (/r/{id}/) and what the owner decided about each one (/0/3/). A page with a
 * pedido 'oculto' or 'retirado' is withheld from visitors (Support/Dominio/Retiros.php) and left out of the
 * sitemap. Every change of state is appended to pedido_retiro_eventos, which is never updated: it is
 * the record to answer a complaint with.
 */
final class RetiroRepository extends Repository
{
    /** Each type that can be reported, and the table its id lives in. */
    public const TABLAS = [
        'persona' => 'personas',
        'suceso' => 'sucesos',
        'registro' => 'registros',
        'coleccion' => 'colecciones',
        'grupo' => 'grupos',
        'organizacion' => 'organizaciones',
    ];

    public const MOTIVOS = [
        'me_nombra' => 'Habla de mí',
        'familiar' => 'Habla de un familiar mío fallecido',
        'terminos' => 'Infringe los términos de uso',
        'otro' => 'Otro motivo',
    ];

    /** How long a pedido may wait for the owner before bin/pedidos-retiro.php calls it late (the example in PRIVACIDAD-Y-HONRA.md). */
    public const PLAZO_HORAS = 24;

    /** How many months a resolved pedido keeps the requester's email and text before bin/pedidos-retiro.php --depurar erases them. */
    public const CONSERVAR_MESES = 12;

    /** How many decided pedidos todos() lists (the pending ones are always all there). */
    public const RESUELTOS_VISIBLES = 100;

    /** How many times crear() asks for a number when someone else took the one it read. Each retry reads the new maximum, so one is enough in practice. */
    private const INTENTOS_DE_NUMERO = 5;

    /** What the owner may decide, and the state each decision leaves the pedido in. */
    public const DECISIONES = ['ocultar' => 'oculto', 'retirar' => 'retirado', 'rechazar' => 'rechazado'];

    /** The states that withhold the page from visitors. */
    private const QUE_OCULTAN = "('oculto', 'retirado')";

    /** SQL: true when the $tipo row whose id is $columna is withheld (for WHERE clauses; $tipo is a TABLAS key). */
    public static function sqlRetirado(string $tipo, string $columna): string
    {
        return "EXISTS (SELECT 1 FROM pedidos_retiro rr WHERE rr.tipo = '{$tipo}' AND rr.recurso_id = {$columna}"
            . ' AND rr.estado IN ' . self::QUE_OCULTAN . ')';
    }

    /**
     * Whether a visitor would reach the page if it had no pedido de retiro, as the rest of the site decides
     * it (Privacidad): an event or a record that would give a living person away and a private colección
     * are not there for a visitor, so they can't be reported, and a pedido on one doesn't turn its 404 into
     * a 410 that confirms it exists. A living persona's page is there (it shows only «Persona viva»).
     */
    public function existe(string $tipo, int $id): bool
    {
        $desde = match ($tipo) {
            'suceso' => 'sucesos x WHERE ' . $this->privacidad->sqlSucesoVisible('x'),
            'registro' => 'registros x WHERE ' . $this->privacidad->sqlRegistroVisible('x'),
            'coleccion' => 'colecciones x WHERE x.publica',
            default => isset(self::TABLAS[$tipo]) ? self::TABLAS[$tipo] . ' x WHERE TRUE' : null,
        };

        return $desde !== null && $this->db->fetchValue("SELECT 1 FROM {$desde} AND x.id = ?", [$id]) !== null;
    }

    public function retirado(string $tipo, int $id): bool
    {
        return $this->db->fetchValue(
            'SELECT 1 FROM pedidos_retiro WHERE tipo = ? AND recurso_id = ? AND estado IN ' . self::QUE_OCULTAN,
            [$tipo, $id]
        ) !== null;
    }

    /** How many pedidos on this page are waiting for a decision: a page with many is not asked about again (see RetiroController). */
    public function pendientesDe(string $tipo, int $id): int
    {
        return (int)$this->db->fetchValue(
            "SELECT COUNT(*) FROM pedidos_retiro WHERE tipo = ? AND recurso_id = ? AND estado = 'pendiente'",
            [$tipo, $id]
        );
    }

    /**
     * Stores a new pedido ('pendiente', with its 'recibido' event) and returns its number. $marcas is what the
     * filter found in $detalle (see Support/Dominio/FiltroPedidos.php), for whoever reviews it.
     *
     * The number is MAX(id) + 1, and two people asking at the same moment read the same maximum: the second
     * INSERT then breaks the primary key. That person must not get an error page, because the complaint would
     * be lost, so the whole transaction is tried again and reads the maximum the winner left. Only that error is
     * retried (a CHECK that refuses the data, or a database that is down, would fail the same way every time).
     */
    public function crear(string $tipo, int $id, string $motivo, string $detalle, string $contacto, ?string $marcas = null, ?int $ahora = null): int
    {
        $cuando = self::fecha($ahora);

        return $this->db->transaccionConReintento(function () use ($tipo, $id, $motivo, $detalle, $contacto, $marcas, $cuando): int {
            $numero = $this->db->siguienteNumero('pedidos_retiro', 'id');
            $this->db->execute(
                'INSERT INTO pedidos_retiro (id, tipo, recurso_id, motivo, detalle, contacto, creado_en, marcas) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$numero, $tipo, $id, $motivo, $detalle, $contacto, $cuando, $marcas]
            );
            $this->evento($numero, 'recibido', null, $cuando);

            return $numero;
        }, self::INTENTOS_DE_NUMERO);
    }

    /** The owner's decision ($decision a DECISIONES key) on pedido $numero; false when there is no such pedido. */
    public function decidir(int $numero, string $decision, ?string $nota): bool
    {
        return $this->cambiarEstado($numero, self::DECISIONES[$decision], $nota, time());
    }

    /**
     * Moves pedido $numero to $estado and appends the event, together: a state with no event would leave the record
     * without the line that explains it. With $solo the pedido must still be in that state (the cron's hiding must
     * not override what the owner decided meanwhile). False when no pedido changed.
     */
    private function cambiarEstado(int $numero, string $estado, ?string $nota, int $ahora, ?string $solo = null): bool
    {
        return $this->db->transaction(function () use ($numero, $estado, $nota, $ahora, $solo): bool {
            $cambiados = $solo === null
                ? $this->db->execute('UPDATE pedidos_retiro SET estado = ? WHERE id = ?', [$estado, $numero])
                : $this->db->execute('UPDATE pedidos_retiro SET estado = ? WHERE id = ? AND estado = ?', [$estado, $numero, $solo]);
            if ($cambiados !== 1) {
                return false;
            }
            $this->evento($numero, $estado, $nota, self::fecha($ahora));

            return true;
        });
    }

    /**
     * An e-mail as it is shown on screen: its first character and its domain («a***@example.com»), enough for the
     * owner to tell the pedidos apart without the whole address on view (a screenshot of the queue, someone looking
     * over the shoulder). The whole address is one click away in /0/3/ (a collapsed <details>).
     */
    public static function enmascarar(string $correo): string
    {
        $arroba = strrpos($correo, '@');
        if ($arroba === false || $arroba === 0) {
            return '***';
        }

        return mb_substr($correo, 0, 1) . '***' . substr($correo, $arroba);
    }

    /** A unix time ($ahora, else now) as the TIMESTAMP text every column of this repository holds. */
    private static function fecha(?int $ahora = null): string
    {
        return date('Y-m-d H:i:s', $ahora ?? time());
    }

    /**
     * The pedidos still waiting for the owner, oldest first, with the whole hours each has waited at $ahora (a
     * unix time, for tests). Nothing about who asked or what they wrote: this is what a cron job mails.
     *
     * @return list<array{id: int, tipo: string, recurso_id: int, motivo: string, creado_en: string, horas: int}>
     */
    public function pendientes(?int $ahora = null): array
    {
        $ahora ??= time();
        $filas = $this->db->fetchAll(
            "SELECT id, tipo, recurso_id, motivo, creado_en FROM pedidos_retiro WHERE estado = 'pendiente' ORDER BY creado_en, id"
        );

        return array_map(static fn(array $f): array => [
            'id' => (int)$f['id'],
            'tipo' => (string)$f['tipo'],
            'recurso_id' => (int)$f['recurso_id'],
            'motivo' => (string)$f['motivo'],
            'creado_en' => (string)$f['creado_en'],
            'horas' => max(0, intdiv($ahora - (int)strtotime((string)$f['creado_en']), 3600)),
        ], $filas);
    }

    /**
     * The pedidos that are hidden and still wait for the owner's decision, oldest first, with the whole days each has
     * been hidden (since its last 'oculto' event) at $ahora. A pedido stops being listed by pendientes() the moment it is hidden (by the owner or by
     * the cron job), and while nobody decides it the page stays gone and the sender's e-mail and text stay stored:
     * this is what keeps them from being forgotten. Nothing about who asked or what they wrote.
     *
     * @return list<array{id: int, tipo: string, recurso_id: int, motivo: string, desde: string, dias: int}>
     */
    public function ocultosSinDecidir(?int $ahora = null): array
    {
        $ahora ??= time();
        $filas = $this->db->fetchAll(
            "SELECT p.id, p.tipo, p.recurso_id, p.motivo,
                    (SELECT MAX(e.ocurrido_en) FROM pedido_retiro_eventos e WHERE e.pedido_id = p.id AND e.estado = 'oculto') AS desde
               FROM pedidos_retiro p WHERE p.estado = 'oculto' ORDER BY desde, p.id"
        );

        return array_map(static fn(array $f): array => [
            'id' => (int)$f['id'],
            'tipo' => (string)$f['tipo'],
            'recurso_id' => (int)$f['recurso_id'],
            'motivo' => (string)$f['motivo'],
            'desde' => (string)$f['desde'],
            'dias' => max(0, intdiv($ahora - (int)strtotime((string)$f['desde']), 86400)),
        ], $filas);
    }

    /**
     * Hides ('oculto') every pedido that has waited $horas or more without the owner deciding, and says why in
     * its record. It never overrides a decision: a pedido the owner decides meanwhile is left as they decided.
     *
     * @return list<int> the numbers it hid
     */
    public function ocultarVencidos(int $horas, ?int $ahora = null): array
    {
        $ahora ??= time();
        $ocultados = [];

        foreach ($this->pendientes($ahora) as $pedido) {
            if ($pedido['horas'] < $horas) {
                continue;
            }
            $nota = "Oculto automáticamente: pasaron {$pedido['horas']} horas sin respuesta (plazo de {$horas} h).";
            if ($this->cambiarEstado($pedido['id'], 'oculto', $nota, $ahora, 'pendiente')) {
                $ocultados[] = $pedido['id'];
            }
        }

        return $ocultados;
    }

    /**
     * Erases the personal data (contacto, detalle, marcas) of every pedido already resolved ('retirado' or
     * 'rechazado') whose last event is $meses months old or more, and stamps depurado_en. A pending or hidden
     * pedido is still under review and keeps everything. The number, page, reason, state and history stay.
     *
     * @return list<int> the numbers it purged
     */
    public function depurar(int $meses, ?int $ahora = null): array
    {
        $ahora ??= time();
        $corte = strtotime("-{$meses} months", $ahora);
        // Con un número de meses entero strtotime() no devuelve false; la comprobación es para que fecha() no reciba un false.
        if ($corte === false) {
            throw new \InvalidArgumentException("No se puede calcular el plazo de {$meses} meses.");
        }
        $limite = self::fecha($corte);

        return $this->db->transaction(function () use ($limite, $ahora): array {
            $ids = $this->db->fetchAll(
                "SELECT p.id FROM pedidos_retiro p
                  WHERE p.estado IN ('retirado', 'rechazado') AND p.depurado_en IS NULL
                    AND (SELECT MAX(e.ocurrido_en) FROM pedido_retiro_eventos e WHERE e.pedido_id = p.id) <= ?
                  ORDER BY p.id",
                [$limite]
            );
            $depurados = [];
            foreach (array_column($ids, 'id') as $id) {
                // The guard makes a run that overlaps another leave the rows to whoever got there first, and not count them.
                $filas = $this->db->execute(
                    "UPDATE pedidos_retiro SET detalle = '', contacto = '', marcas = NULL, depurado_en = ? WHERE id = ? AND depurado_en IS NULL",
                    [self::fecha($ahora), $id]
                );
                if ($filas === 1) {
                    $depurados[] = (int)$id;
                }
            }

            return $depurados;
        });
    }

    /**
     * Claims the pedidos nobody has been told about yet (still pending or hidden: one the owner already decided needs
     * no alert) and stamps each with avisado_en, oldest first. The claim is the stamp: the UPDATE only takes a row
     * whose avisado_en is still empty and the count of rows it changed decides, so two runs that overlap never
     * announce the same pedido twice. Nothing about who asked or what they wrote: this is what a cron job mails.
     *
     * @return list<array{id: int, tipo: string, recurso_id: int, motivo: string, estado: string, creado_en: string}>
     */
    public function avisarNuevos(?int $ahora = null): array
    {
        return $this->db->transaction(function () use ($ahora): array {
            $filas = $this->db->fetchAll(
                "SELECT id, tipo, recurso_id, motivo, estado, creado_en FROM pedidos_retiro
                  WHERE avisado_en IS NULL AND estado IN ('pendiente', 'oculto') ORDER BY creado_en, id"
            );
            $nuevos = [];
            foreach ($filas as $fila) {
                if ($this->db->execute('UPDATE pedidos_retiro SET avisado_en = ? WHERE id = ? AND avisado_en IS NULL', [self::fecha($ahora), $fila['id']]) === 1) {
                    $nuevos[] = [
                        'id' => (int)$fila['id'],
                        'tipo' => (string)$fila['tipo'],
                        'recurso_id' => (int)$fila['recurso_id'],
                        'motivo' => (string)$fila['motivo'],
                        'estado' => (string)$fila['estado'],
                        'creado_en' => (string)$fila['creado_en'],
                    ];
                }
            }

            return $nuevos;
        });
    }

    /**
     * Every pedido still pending, then the $resueltos most recent decided ones (the newest first), each with its
     * 'eventos'. The decided ones are capped because nothing ever removes them: the queue in /0/3/ would get slower
     * with every year. Three queries whatever the number of pedidos.
     *
     * @return list<array<string, mixed>>
     */
    public function todos(int $resueltos = self::RESUELTOS_VISIBLES): array
    {
        $columnas = 'id, tipo, recurso_id, motivo, detalle, contacto, estado, creado_en, marcas, depurado_en';
        $pedidos = [
            ...$this->db->fetchAll("SELECT {$columnas} FROM pedidos_retiro WHERE estado = 'pendiente' ORDER BY creado_en DESC, id DESC"),
            ...$this->db->fetchAll(
                "SELECT {$columnas} FROM pedidos_retiro WHERE estado <> 'pendiente' ORDER BY creado_en DESC, id DESC LIMIT " . max(0, $resueltos)
            ),
        ];

        $eventos = [];
        foreach (array_chunk(array_column($pedidos, 'id'), 500) as $ids) {
            $marcas = implode(', ', array_fill(0, count($ids), '?'));
            foreach ($this->db->fetchAll(
                "SELECT pedido_id, ocurrido_en, estado, nota FROM pedido_retiro_eventos WHERE pedido_id IN ({$marcas}) ORDER BY pedido_id, orden",
                $ids
            ) as $e) {
                $eventos[$e['pedido_id']][] = ['ocurrido_en' => $e['ocurrido_en'], 'estado' => $e['estado'], 'nota' => $e['nota']];
            }
        }
        foreach ($pedidos as &$pedido) {
            $pedido['eventos'] = $eventos[$pedido['id']] ?? [];
        }

        return $pedidos;
    }

    private function evento(int $numero, string $estado, ?string $nota, string $cuando): void
    {
        $orden = $this->db->siguienteNumero('pedido_retiro_eventos', 'orden', ['pedido_id' => $numero]);
        $this->db->execute(
            'INSERT INTO pedido_retiro_eventos (pedido_id, orden, ocurrido_en, estado, nota) VALUES (?, ?, ?, ?, ?)',
            [$numero, $orden, $cuando, $estado, $nota]
        );
    }
}
