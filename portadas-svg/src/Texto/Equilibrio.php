<?php

declare(strict_types=1);

namespace PortadasSvg\Texto;

/** El reparto parejo de un texto en líneas: un título no acaba con una sola palabra suelta en la última. */
final class Equilibrio
{
    /**
     * Reparte el texto en las mismas líneas que da `envolver`, pero lo más parejas posible: busca el ancho
     * más estrecho con el que siguen saliendo ese número de líneas, sin partir ninguna palabra.
     *
     * @param list<string> $lineas lo que dio `envolver` con el ancho completo
     * @return list<string>
     */
    public static function de(string $texto, float $ancho, float $tamano, MedidorDeTexto $medida, array $lineas): array
    {
        $cuantas = count($lineas);
        if ($cuantas < 2 || in_array('', $lineas, true)) {
            return $lineas;
        }

        $palabraMasAncha = 0.0;
        foreach (preg_split('/' . PartidorDeLineas::ESPACIOS . '/u', trim($texto), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $palabra) {
            $palabraMasAncha = max($palabraMasAncha, $medida->em($palabra) * $tamano);
        }

        $mejor = $lineas;
        $desde = $palabraMasAncha;
        $hasta = $ancho;
        for ($vuelta = 0; $vuelta < 24 && $hasta - $desde > 1e-3; $vuelta++) {
            $medio = ($desde + $hasta) / 2;
            $candidatas = Texto::envolver($texto, $medio, $tamano, $medida, $cuantas);
            if (count($candidatas) <= $cuantas) {
                $mejor = $candidatas;
                $hasta = $medio;
            } else {
                $desde = $medio;
            }
        }

        return count($mejor) === $cuantas ? $mejor : $lineas;
    }
}
