<?php

declare(strict_types=1);

namespace ParsingFbInMas;

use RuntimeException;

/**
 * Quita de un archivo JSONL ya generado a las personas de una lista de exclusión (ver {@see Exclusiones}).
 * Trabaja línea por línea, sin cargar el archivo en memoria.
 *
 * Una línea que no se puede leer como JSON no se puede comparar con la lista: se conserva tal cual y se
 * cuenta como ilegible, para que quien corre la purga sepa que hay líneas que no pudo revisar.
 */
final class Purga
{
    /**
     * Purga un archivo abierto entero: lee `$origen` y escribe en `$destino` lo que queda, línea por línea.
     *
     * @param resource $origen
     * @param resource $destino
     * @return array{leidas: int, quitadas: int, parientes: int, ilegibles: int}
     * @throws RuntimeException si no se pudo escribir (disco lleno, tubería cerrada): quien reemplaza un archivo no debe
     *         hacerlo con una salida cortada
     */
    public static function flujo($origen, $destino, Exclusiones $excluidos): array
    {
        $cuenta = ['leidas' => 0, 'quitadas' => 0, 'parientes' => 0, 'ilegibles' => 0];
        foreach (Lote::lineas($origen) as $linea) {
            $cuenta['leidas']++;
            $r = self::linea($linea, $excluidos);
            $cuenta['ilegibles'] += $r['ilegible'] ? 1 : 0;
            $cuenta['parientes'] += $r['parientes'];
            if ($r['linea'] === null) {
                $cuenta['quitadas']++;
            } elseif (@fwrite($destino, $r['linea'] . "\n") === false) {
                throw new RuntimeException('No se pudo escribir la salida');
            }
        }
        if (!@fflush($destino)) {
            throw new RuntimeException('No se pudo escribir la salida');
        }
        return $cuenta;
    }

    /**
     * @return array{linea: ?string, parientes: int, ilegible: bool} `linea` es null si la persona se quita
     *         (si no, la línea original, o re-escrita si se le quitaron parientes); `parientes` cuenta los
     *         parientes excluidos que se sacaron de un perfil que se queda
     */
    public static function linea(string $linea, Exclusiones $excluidos): array
    {
        $perfil = Json::objeto($linea);
        if ($perfil === null) {
            return ['linea' => $linea, 'parientes' => 0, 'ilegible' => true];
        }
        if ($excluidos->contiene($perfil)) {
            return ['linea' => null, 'parientes' => 0, 'ilegible' => false];
        }

        $parientes = Json::en($perfil, 'parientes');
        $quitados = 0;
        if (is_array($parientes)) {
            $quedan = [];
            foreach ($parientes as $pariente) {
                $id = Json::texto($pariente, 'id');
                $excluido = $id !== null && Wikidata::esId($id)
                    && $excluidos->contiene(Wikidata::referencia($id));
                if ($excluido) {
                    $quitados++;
                } else {
                    $quedan[] = $pariente;
                }
            }
            if ($quitados > 0) {
                $perfil['parientes'] = $quedan;
                return ['linea' => (string) json_encode($perfil, Lote::JSON), 'parientes' => $quitados, 'ilegible' => false];
            }
        }
        return ['linea' => $linea, 'parientes' => 0, 'ilegible' => false];
    }
}
