<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Genealogy\Retiro\Avisos;
use App\Repositories\Genealogy\Retiro\Consultas;
use App\Repositories\Genealogy\Retiro\Decisiones;
use App\Repositories\Genealogy\Retiro\Listados;
use App\Repositories\Genealogy\Retiro\Mantenimiento;
use App\Repositories\Repository;
use App\Support\Datos\Identificador;

/**
 * Pedidos de retiro (/r/{id}/) and what the owner decided about each one (/0/3/). A page with a
 * pedido 'oculto' or 'retirado' is withheld from visitors (Support/Dominio/Retiros.php) and left out of the
 * sitemap. Every change of state is appended to pedido_retiro_eventos, which is never updated: it is
 * the record to answer a complaint with.
 */
final class RetiroRepository extends Repository
{
    use Consultas;
    use Decisiones;
    use Listados;
    use Mantenimiento;
    use Avisos;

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

    /** What the owner may decide, and the state each decision leaves the pedido in. */
    public const DECISIONES = ['ocultar' => 'oculto', 'retirar' => 'retirado', 'rechazar' => 'rechazado'];

    /** The states that withhold the page from visitors. */
    private const QUE_OCULTAN = "('oculto', 'retirado')";

    /**
     * SQL: the pedidos that stop two pages from being merged (see Fusion\Traspaso): one hiding either of them, or one still
     * waiting on the page that disappears. Its parameters: the duplicate, the one that stays, the duplicate.
     */
    public const FRENA_UNA_FUSION = '((recurso_id IN (?, ?) AND estado IN ' . self::QUE_OCULTAN . ") OR (recurso_id = ? AND estado = 'pendiente'))";

    /** SQL: true when the $tipo row whose id is $columna is withheld (for WHERE clauses; $tipo is a TABLAS key). */
    public static function sqlRetirado(string $tipo, string $columna): string
    {
        Identificador::palabra($tipo, 'tipo de recurso');
        Identificador::columna($columna);

        return "EXISTS (SELECT 1 FROM pedidos_retiro rr WHERE rr.tipo = '{$tipo}' AND rr.recurso_id = {$columna}"
            . ' AND rr.estado IN ' . self::QUE_OCULTAN . ')';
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
}
