<?php

declare(strict_types=1);

namespace App\Tasas;

use App\Nucleo\Database;
use App\Repositories\AuditoriaRepository;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

/**
 * Pasa las tasas de una fuente (RespuestaDeTasas) a monedas.tasa_a_usd, que es
 * lo que usan todos los totales en USD. La fuente da cuantas unidades de cada
 * moneda valen 1 USD; la base guarda cuanto vale 1 unidad en USD: es la inversa.
 *
 * Los totales de todas las pantallas dependen de estas tasas, asi que se
 * escribe solo lo que se puede creer, y todo o nada:
 *
 * - La fuente tiene que traer al menos la mitad de las monedas del catalogo, y
 *   datos de menos de una semana. Una respuesta vacia o vieja no pisa nada.
 * - Una tasa con un valor imposible (cero, o tan chica o tan grande que no entra
 *   en la columna) se deja afuera y se informa.
 * - Una tasa que ya era real y salta mas del 50% de una corrida a otra se deja
 *   como estaba y se informa (puede ser una devaluacion de verdad, o un error de
 *   la fuente): --forzar la acepta. Una tasa de ejemplo, que nadie actualizo,
 *   puede cambiar lo que sea: es la primera carga.
 * - Una moneda que la fuente no trae queda como estaba, con la fecha que tenia.
 * - Una moneda que otra reemplazo (monedas.reemplazada_por, migracion 016: el ZWL por el
 *   ZWG, el BGN por el euro) no se toma de la fuente: vale su equivalencia fija con
 *   el reemplazo, que si trae la fuente. Asi no queda sin dato ni vieja para siempre, y
 *   pasa por las mismas reglas que las demas.
 * - Todo va en una transaccion, con una entrada en la auditoria.
 * - $simular hace las mismas cuentas y dice que haria, sin escribir nada.
 *
 * Las boletas, los pagos y las notas de credito guardan la tasa de su dia
 * (migracion 011), y una actualizacion no los toca: un mes cerrado no se mueve. La
 * unica vez que si: la primera carga real de una moneda. Las filas que tenia hasta
 * entonces se grabaron con la tasa de ejemplo, que nunca fue una cotizacion de nadie,
 * y quedarian asi para siempre; se las vuelve a expresar con la primera tasa real
 * (las que tienen exactamente la tasa de ejemplo: una grabada a mano con otra, se
 * respeta). Desde ahi ya no se mueven. Es lo mejor que se puede hacer sin un
 * historial de cotizaciones.
 */
final class ActualizadorDeTasas
{
    /** Que parte de las monedas del catalogo (sin USD) tiene que traer la fuente para fiarse de ella. */
    public const COBERTURA_MINIMA = 0.5;

    /** Cuanto puede cambiar una tasa ya real entre dos corridas (0.5 = 50%) sin pedir --forzar. */
    public const CAMBIO_MAXIMO = 0.5;

    /** Cuantos dias de viejos pueden ser los datos de la fuente. */
    public const DIAS_MAXIMOS_DE_LA_FUENTE = 7;

    /** Lo que entra en monedas.tasa_a_usd, NUMERIC(18, 8): de un cienmillonesimo a mil millones, sin llegar. */
    private const TASA_MINIMA = 1e-8;
    private const TASA_MAXIMA = 1e9;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * @return array{
     *     actualizadas: array<string, array{anterior: string, nueva: string}>,
     *     sinDato: list<string>,
     *     rechazadas: array<string, string>,
     *     sospechosas: array<string, array{anterior: string, propuesta: string}>,
     *     reexpresadas: array<string, array{boletas: int, pagos: int, notas_credito: int}>,
     *     cuando: DateTimeImmutable,
     *     simulacion: bool
     * }
     * @throws TasasInvalidas si la fuente no alcanza para actualizar nada (no se escribio nada)
     */
    public function aplicar(
        RespuestaDeTasas $respuesta,
        string $fuente,
        bool $simular = false,
        bool $forzar = false,
        ?DateTimeImmutable $ahora = null,
    ): array {
        $ahora ??= new DateTimeImmutable('now', new DateTimeZone('UTC'));

        /** @var list<string> $catalogo */
        $catalogo = $this->db->query("SELECT codigo FROM monedas WHERE codigo <> 'USD' ORDER BY codigo")->fetchAll(PDO::FETCH_COLUMN);
        ['unidades' => $unidadesPorUsd, 'rechazadas' => $rechazadas] = (new MonedasReemplazadas())->derivar($respuesta);
        $cuando = $this->comprobarLaFuente($respuesta, $unidadesPorUsd, $catalogo, $ahora);

        $informe = ['actualizadas' => [], 'sinDato' => [], 'rechazadas' => [], 'sospechosas' => [], 'reexpresadas' => [], 'cuando' => $cuando, 'simulacion' => $simular];

        $decidir = $this->db->prepare(
            "SELECT tasa_a_usd AS anterior,
                    tasa_actualizada_en IS NULL AS era_de_ejemplo,
                    round(1::numeric / :unidades::numeric, 8) AS propuesta,
                    CASE WHEN tasa_actualizada_en IS NULL OR tasa_a_usd = 0 THEN true
                         ELSE abs(round(1::numeric / :unidades_2::numeric, 8) / tasa_a_usd - 1) <= :maximo::numeric
                    END AS acepta
             FROM monedas
             WHERE codigo = :codigo"
        );
        $guardar = $this->db->prepare(
            'UPDATE monedas SET tasa_a_usd = :tasa, tasa_actualizada_en = :cuando, tasa_fuente = :fuente WHERE codigo = :codigo'
        );

        $trabajo = function () use ($catalogo, $unidadesPorUsd, $rechazadas, $fuente, $simular, $forzar, $cuando, $decidir, $guardar, &$informe): void {
            /** @var array<string, array{anterior: string, nueva: string}> $primeras las monedas que pasan de la tasa de ejemplo a una real */
            $primeras = [];
            foreach ($catalogo as $codigo) {
                if (isset($rechazadas[$codigo])) {
                    $informe['rechazadas'][$codigo] = $rechazadas[$codigo];
                    continue;
                }
                if (!isset($unidadesPorUsd[$codigo])) {
                    $informe['sinDato'][] = $codigo;
                    continue;
                }
                $unidades = $unidadesPorUsd[$codigo];
                $enUsd = 1.0 / (float) $unidades;
                if ($enUsd < self::TASA_MINIMA || $enUsd >= self::TASA_MAXIMA) {
                    $informe['rechazadas'][$codigo] = 'queda fuera de lo que entra en la base';
                    continue;
                }

                $decidir->execute([':unidades' => $unidades, ':unidades_2' => $unidades, ':maximo' => (string) self::CAMBIO_MAXIMO, ':codigo' => $codigo]);
                /** @var array{anterior: string, era_de_ejemplo: bool, propuesta: string, acepta: bool} $fila */
                $fila = $decidir->fetch();
                if (!$fila['acepta'] && !$forzar) {
                    $informe['sospechosas'][$codigo] = ['anterior' => $fila['anterior'], 'propuesta' => $fila['propuesta']];
                    continue;
                }
                if ($fila['era_de_ejemplo'] && $fila['anterior'] !== $fila['propuesta']) {
                    $primeras[$codigo] = ['anterior' => $fila['anterior'], 'nueva' => $fila['propuesta']];
                }

                if (!$simular) {
                    $guardar->execute([
                        ':tasa' => $fila['propuesta'],
                        ':cuando' => $cuando->format('Y-m-d H:i:sP'),
                        ':fuente' => $fuente,
                        ':codigo' => $codigo,
                    ]);
                }
                $informe['actualizadas'][$codigo] = ['anterior' => $fila['anterior'], 'nueva' => $fila['propuesta']];
            }

            $informe['reexpresadas'] = (new ReexpresionDeTasas())->ejecutar($primeras, $simular);

            if (!$simular) {
                AuditoriaRepository::auditar('editar', 'monedas', 0, self::textoDeAuditoria($fuente, $cuando, $informe));
            }
        };

        // Simular no escribe nada, asi que no necesita transaccion; actualizar si: o quedan todas o ninguna.
        if ($simular) {
            $trabajo();
        } else {
            Database::transaccion($trabajo);
        }

        return $informe;
    }

    /**
     * Que la fuente alcance para fiarse de ella: cobertura del catalogo y datos de menos de una semana.
     *
     * @param array<string, string> $unidadesPorUsd
     * @param list<string> $catalogo las monedas del catalogo, sin USD
     * @return DateTimeImmutable la cotizacion de la fuente (nunca en el futuro)
     * @throws TasasInvalidas
     */
    private function comprobarLaFuente(RespuestaDeTasas $respuesta, array $unidadesPorUsd, array $catalogo, DateTimeImmutable $ahora): DateTimeImmutable
    {
        $presentes = count(array_filter($catalogo, static fn (string $codigo): bool => isset($unidadesPorUsd[$codigo])));
        if ($presentes < self::COBERTURA_MINIMA * count($catalogo)) {
            throw new TasasInvalidas(sprintf(
                'La fuente solo trae %d de las %d monedas del catálogo: no alcanza para fiarse de ella. No se actualizó nada.',
                $presentes,
                count($catalogo)
            ));
        }

        $cuando = $respuesta->fecha ?? $ahora;
        if ($cuando < $ahora->modify('-' . self::DIAS_MAXIMOS_DE_LA_FUENTE . ' days')) {
            throw new TasasInvalidas(sprintf(
                'Los datos de la fuente son del %s: hace más de %d días que no se actualizan. No se actualizó nada.',
                $cuando->format('Y-m-d'),
                self::DIAS_MAXIMOS_DE_LA_FUENTE
            ));
        }
        return min($cuando, $ahora);
    }

    /**
     * @param array{actualizadas: array<string, mixed>, sinDato: list<string>, rechazadas: array<string, string>, sospechosas: array<string, mixed>, reexpresadas: array<string, array{boletas: int, pagos: int, notas_credito: int}>} $informe
     */
    private static function textoDeAuditoria(string $fuente, DateTimeImmutable $cuando, array $informe): string
    {
        $filas = ['boletas' => 0, 'pagos' => 0, 'notas_credito' => 0];
        foreach ($informe['reexpresadas'] as $cuenta) {
            foreach ($cuenta as $tabla => $cantidad) {
                $filas[$tabla] += $cantidad;
            }
        }

        return sprintf(
            'Tasas de cambio actualizadas desde %s (cotización del %s UTC): %d monedas%s%s',
            $fuente,
            $cuando->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i'),
            count($informe['actualizadas']),
            $informe['sinDato'] === [] && $informe['rechazadas'] === [] && $informe['sospechosas'] === []
                ? ''
                : sprintf(
                    '; sin dato: %d, rechazadas: %d, con un salto sospechoso: %d',
                    count($informe['sinDato']),
                    count($informe['rechazadas']),
                    count($informe['sospechosas'])
                ),
            $informe['reexpresadas'] === []
                ? ''
                : sprintf(
                    '; filas que pasan de la tasa de ejemplo a la real: %d boletas, %d pagos, %d notas de crédito',
                    $filas['boletas'],
                    $filas['pagos'],
                    $filas['notas_credito']
                )
        );
    }
}
