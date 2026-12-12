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

    /** @param list<array<string, mixed>> $sucesos */
    private function lineaDeSucesos(array $sucesos): string
    {
        return $sucesos === []
            ? 'No apareces en ningún suceso (nacimientos, matrimonios, defunciones…).'
            : 'Apareces en ' . self::cantidad(count($sucesos), 'suceso', 'sucesos') . ' (' . self::contarPor($sucesos, 'tipo') . ').';
    }

    /** @param array{padre: bool, madre: bool, hijos: int, otros_vinculos: int} $familiares */
    private function lineaDeFamiliares(array $familiares): string
    {
        return 'Familiares registrados: padre ' . ($familiares['padre'] ? 'sí' : 'no') . ', madre ' . ($familiares['madre'] ? 'sí' : 'no')
            . ', ' . self::cantidad((int)$familiares['hijos'], 'hijo o hija', 'hijos o hijas')
            . ' y ' . self::cantidad((int)$familiares['otros_vinculos'], 'otro vínculo (cónyuge, padrino…)', 'otros vínculos (cónyuge, padrinos…)')
            . '. No damos sus nombres: son datos de ellos, no tuyos.';
    }

    /** @param list<array{id: int, nombre: mixed, publica: bool}> $colecciones */
    private function lineaDeColecciones(array $colecciones): string
    {
        if ($colecciones === []) {
            return 'No estás en ninguna colección.';
        }
        $publicas = count(array_filter($colecciones, static fn(array $coleccion): bool => $coleccion['publica']));

        return 'Estás en ' . self::cantidad(count($colecciones), 'colección', 'colecciones')
            . ' (' . self::cantidad($publicas, 'pública', 'públicas') . ' y ' . self::cantidad(count($colecciones) - $publicas, 'privada', 'privadas') . ').';
    }

    private static function cantidad(int $n, string $singular, string $plural): string
    {
        return $n . ' ' . ($n === 1 ? $singular : $plural);
    }

    /**
     * "clave1: 2, clave2: 1": how many rows have each value of $campo, in alphabetical order.
     *
     * @param list<array<string, mixed>> $filas
     */
    private static function contarPor(array $filas, string $campo): string
    {
        $conteo = array_count_values(array_map(static fn(array $fila): string => (string)$fila[$campo], $filas));
        ksort($conteo);

        return implode(', ', array_map(static fn(string $valor, int $n): string => "{$valor}: {$n}", array_keys($conteo), $conteo));
    }
}
