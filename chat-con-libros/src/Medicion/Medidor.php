<?php
declare(strict_types=1);

namespace ChatLibros\Medicion;

use ChatLibros\Chat\Conversador;

/** Hace las preguntas de prueba a un libro y cuenta los aciertos (qué cuenta como acierto, en Aciertos). Lo usa bin/medir.php. */
final class Medidor
{
    /**
     * @param list<string> $lineas «pregunta<TAB>clave|clave|…»; sin claves, una pregunta que el libro no responde
     * @param callable(string, int): mixed $alDescartar la pregunta y en cuántos capítulos está su clave (ninguno, o demasiados)
     * @param callable(string, ?string, list<string>): void $alFallar la pregunta, el capítulo que se citó y los correctos
     * @return array{validas:int, descartadas:int, cap1:int, cap3:int, clave:int, sinRespuesta:int, callan:int, msPregunta:float}
     */
    public static function medir(Conversador $conversador, array $lineas, callable $alDescartar, callable $alFallar): array
    {
        $libro = $conversador->libro();
        $idioma = $libro->perfil();
        $cuenta = ['validas' => 0, 'descartadas' => 0, 'cap1' => 0, 'cap3' => 0, 'clave' => 0, 'sinRespuesta' => 0, 'callan' => 0];
        $ms = 0.0;
        foreach ($lineas as $linea) {
            [$pregunta, $claves] = self::partir($linea);
            if ($claves === []) {
                $cuenta['sinRespuesta']++;
                $cuenta['callan'] += (int) ($conversador->pasajesPara($pregunta, 3) === []);
                continue;
            }
            $correctos = Aciertos::capitulosCorrectos($libro, $claves, $idioma);
            if ($correctos === [] || count($correctos) > Aciertos::MAX_CAPITULOS_CORRECTOS) {
                $cuenta['descartadas']++;
                $alDescartar($pregunta, count($correctos));
                continue;
            }
            $cuenta['validas']++;
            $t0 = hrtime(true);
            $resultados = $conversador->pasajesPara($pregunta, 3);
            $ms += (hrtime(true) - $t0) / 1e6;
            $primero = $resultados[0] ?? null;
            $acierta = $primero !== null && in_array($primero['capitulo'], $correctos, true);
            $cuenta['cap1'] += (int) $acierta;
            $cuenta['cap3'] += (int) (array_intersect(array_column($resultados, 'capitulo'), $correctos) !== []);
            $cuenta['clave'] += (int) ($primero !== null && Aciertos::contieneAlguna($primero['texto'], $claves, $idioma));
            if (!$acierta) {
                $alFallar($pregunta, $primero['capitulo'] ?? null, $correctos);
            }
        }
        return $cuenta + ['msPregunta' => $cuenta['validas'] > 0 ? $ms / $cuenta['validas'] : 0.0];
    }

    /** @return array{string, list<string>} la pregunta y sus claves */
    private static function partir(string $linea): array
    {
        [$pregunta, $claves] = array_pad(explode("\t", $linea, 2), 2, '');
        return [$pregunta, array_values(array_filter(array_map('trim', explode('|', $claves)), static fn (string $c): bool => $c !== ''))];
    }
}
