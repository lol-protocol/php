<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Genealogy\Rectificacion\Cambios;
use App\Repositories\Genealogy\Rectificacion\Normalizacion;
use App\Repositories\Repository;
use App\Support\Privacidad;

/**
 * The owner's tool to correct a persona's ficha (bin/persona.php rectificar) instead of an UPDATE by hand. Only a
 * short list of fields can be corrected (CAMPOS), one at a time, and every change:
 *
 *  - happens in one transaction, touches exactly one row and stamps `actualizado_en` (migration 010: the content of
 *    the page changed);
 *  - is recorded in rectificaciones_persona (which field, when, the pedido: never the values), through
 *    SupresionRepository::rectificar();
 *  - tells whether the change hides the persona from a visitor or shows her (a birth or death date decides whether she
 *    may be alive, see Privacidad), because that is what an UPDATE by hand does not say.
 *
 * Without $aplicar it does all of that inside the transaction and rolls it back, so what it reports is what would
 * happen, and nothing is left behind.
 *
 * A date or a description belongs to an event (`sucesos`), which other people may be in. It is corrected only when the
 * persona is the one the event is about (ROL_PRINCIPAL) and the only one: a wedding, which has two, is corrected by
 * hand, looking at both.
 */
final class RectificacionRepository extends Repository
{
    use Cambios;
    use Normalizacion;

    /** The fields that can be corrected, and what table each is in. */
    public const CAMPOS = [
        'personas.nombres' => 'personas',
        'personas.apellidos' => 'personas',
        'personas.sexo' => 'personas',
        'sucesos.fecha' => 'sucesos',
        'sucesos.descripcion' => 'sucesos',
    ];

    /** The longest name, surname or description accepted. */
    private const MAX_NOMBRE = 200;
    private const MAX_DESCRIPCION = 2000;

    /**
     * @param string $campo one of CAMPOS
     * @param string $valor the new value, as typed
     * @param int|null $suceso the event, for the fields of `sucesos` (and only for them)
     * @param int|null $pedido the pedido de retiro that asked for it, for the record
     * @param bool $aplicar false: report what would happen and change nothing
     * @return array{campo: string, aplicada: bool, antes_oculta: bool, despues_oculta: bool, correccion: int|null, aviso_grupo: string|null}
     * @throws \DomainException when the persona, the pedido or the event are wrong, the field cannot be corrected, the
     *                          value is not valid or is the one the field already has
     */
    public function rectificar(int $id, string $campo, string $valor, ?int $suceso = null, ?int $pedido = null, bool $aplicar = false): array
    {
        if (!isset(self::CAMPOS[$campo])) {
            throw new \DomainException("«{$campo}» no se corrige con este comando. Los campos son: " . implode(', ', array_keys(self::CAMPOS)) . '; lo demás, a mano (docs/SOLICITUDES.md).');
        }
        $nuevo = self::normalizar($campo, $valor);
        $marca = new \RuntimeException('simulación');
        $resultado = null;

        try {
            $this->db->transaccionConReintento(function () use ($id, $campo, $nuevo, $suceso, $pedido, $aplicar, $marca, &$resultado): void {
                $resultado = $this->cambiar($id, $campo, $nuevo, $suceso, $pedido, $aplicar);
                if (!$aplicar) {
                    throw $marca;
                }
            });
        } catch (\RuntimeException $e) {
            if ($e !== $marca) {
                throw $e;
            }
        }
        assert($resultado !== null);

        return $resultado;
    }

    /**
     * What the change does to what a visitor sees, in a sentence, for the owner who reads the result of rectificar() (the
     * command and the panel say it the same way): the persona stays as she was, or goes from hidden to visible or the other
     * way. The tense follows $resultado['aplicada'].
     *
     * @param array{aplicada: bool, antes_oculta: bool, despues_oculta: bool} $resultado
     */
    public static function loQueVeUnVisitante(array $resultado): string
    {
        $ve = static fn(bool $oculta): string => $oculta ? 'oculta («Persona viva» o privada)' : 'visible';
        $hecho = $resultado['aplicada'];

        return $resultado['antes_oculta'] === $resultado['despues_oculta']
            ? 'No cambia lo que ve un visitante: ' . ($hecho ? 'sigue ' : 'seguiría ') . $ve($resultado['despues_oculta']) . '.'
            : 'CAMBIA lo que ve un visitante: la ve ' . $ve($resultado['antes_oculta']) . ' y ' . ($hecho ? 'ahora' : 'pasaría a verla') . ' ' . $ve($resultado['despues_oculta']) . '.';
    }
}
