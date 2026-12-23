<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Supresion;

/**
 * A draft of what to tell a persona who asks what the site holds about her, in the words of an e-mail: what a visitor
 * sees of her and HOW MANY of everything else. It is built so that it cannot give away what the site hides: only
 * counts, types and states, never a date, a place, a description, a title or a name (not even her relatives'). Whoever
 * answers reads it, adds the greeting and the rest, and decides whether she also needs a delivery with a key.
 * Part of SupresionRepository.
 */
final class ResumenLegible
{
    use Frases;

    public function __construct(private readonly AccesoPersona $acceso)
    {
    }

    /** @return string|null null when there is no such persona */
    public function de(int $id): ?string
    {
        $acceso = $this->acceso->de($id);
        if ($acceso === null) {
            return null;
        }

        $lineas = ['El sitio guarda una ficha tuya.', $this->lineaDeVisibilidad($id, $acceso['persona'])];
        $lineas[] = $this->lineaDeSucesos($acceso['sucesos']);
        $lineas[] = $acceso['registros'] === []
            ? 'Ningún registro (actas, documentos) los documenta.'
            : self::cantidad(count($acceso['registros']), 'registro (acta o documento) los documenta', 'registros (actas o documentos) los documentan') . '.';
        $lineas[] = $this->lineaDeFamiliares($acceso['familiares']);
        $lineas[] = $this->lineaDeColecciones($acceso['colecciones']);
        $lineas[] = $acceso['organizaciones'] === []
            ? 'No estás en ninguna organización.'
            : 'Estás en ' . self::cantidad(count($acceso['organizaciones']), 'organización', 'organizaciones') . '.';

        if ($acceso['pedidos_de_retiro'] !== []) {
            $lineas[] = 'Hay ' . self::cantidad(count($acceso['pedidos_de_retiro']), 'pedido de retiro', 'pedidos de retiro')
                . ' sobre tu página (' . self::contarPor($acceso['pedidos_de_retiro'], 'estado') . ').';
        }
        if ($acceso['correcciones'] !== []) {
            $lineas[] = 'Se corrigieron en tu ficha: ' . implode(', ', array_map(
                static fn(array $correccion): string => $correccion['que'] . ' (' . substr((string)$correccion['corregida_en'], 0, 10) . ')',
                $acceso['correcciones']
            )) . '.';
        }
        $lineas[] = 'Si algo no es correcto, o quieres que lo corrijamos o lo borremos, responde a este correo.';

        return implode("\n", $lineas) . "\n";
    }

    /** @param array<string, mixed> $persona */
    private function lineaDeVisibilidad(int $id, array $persona): string
    {
        return $this->acceso->oculta($id)
            ? 'Quien visita el sitio no ve tu ficha completa: no se muestran tu nombre, tu sexo ni los sucesos en que apareces.'
            : 'Quien visita el sitio la ve completa, con tu nombre y tus datos: ' . trim($persona['nombres'] . ' ' . $persona['apellidos']) . '.';
    }
}
