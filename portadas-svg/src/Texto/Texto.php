<?php

declare(strict_types=1);

namespace PortadasSvg\Texto;

/**
 * Ajuste de texto a un área. El ancho de cada texto lo da una `MedidorDeTexto`: con la tabla de una fuente, el
 * ancho real; con un factor fijo, un número redondo para las pruebas.
 */
final class Texto
{
    /** Paso al bajar el tamaño de letra buscando el que cabe, en mm. */
    private const PASO = 0.2;

    /**
     * Parte el texto en líneas que caben en `ancho` mm a ese tamaño de letra. Los párrafos van separados
     * por una línea en blanco; un salto de línea suelto dentro de un párrafo no corta la línea.
     *
     * Con `$maximo`, deja de partir en cuanto pasa de esas líneas: quien busca un tamaño con el que quepan no necesita el resto.
     *
     * @return list<string>
     */
    public static function envolver(string $texto, float $ancho, float $tamano, MedidorDeTexto $medida, int $maximo = PHP_INT_MAX): array
    {
        $cabe = static fn (string $linea): bool => $medida->em($linea) * $tamano <= $ancho + 1e-9;
        $lineas = [];
        foreach (preg_split('/\n\s*\n/u', trim($texto)) ?: [] as $indice => $parrafo) {
            if ($indice > 0) {
                $lineas[] = '';
            }
            array_push($lineas, ...PartidorDeLineas::lineasDeParrafo($parrafo, $cabe, $maximo - count($lineas)));
            if (count($lineas) > $maximo) {
                break;
            }
        }

        return $lineas;
    }

    /**
     * Mayor tamaño de letra entre `tamanoMax` y `tamanoMin` con el que el texto cabe en `ancho` x `alto`
     * (cada línea ocupa `tamano * interlineado`). Si ni al mínimo cabe, lo recorta y pone «…».
     *
     * Con `$equilibrar`, las líneas salen lo más parejas posible en lugar de llenar cada una hasta el
     * borde: un título no acaba con una sola palabra suelta en la última línea.
     */
    public static function ajustar(string $texto, float $ancho, float $alto, TamanoDeLetra $letra, MedidorDeTexto $medida, float $interlineado, bool $equilibrar = false): AjusteDeParrafo
    {
        $tamanoMax = $letra->max;
        $tamanoMin = $letra->min;
        if (trim($texto) === '') {
            return new AjusteDeParrafo($tamanoMax, []);
        }

        for ($paso = 0; $tamanoMax - $paso * self::PASO >= $tamanoMin - 1e-9; $paso++) {
            $tamano = $tamanoMax - $paso * self::PASO;
            // Redondeado hacia arriba: si pasa de estas líneas, seguro que no cabe; si no, decide la cuenta exacta.
            $lineas = self::envolver($texto, $ancho, $tamano, $medida, (int) ceil($alto / ($tamano * $interlineado)));
            if (count($lineas) * $tamano * $interlineado <= $alto) {
                return new AjusteDeParrafo($tamano, $equilibrar ? Equilibrio::de($texto, $ancho, $tamano, $medida, $lineas) : $lineas);
            }
        }

        $lineas = self::envolver($texto, $ancho, $tamanoMin, $medida);
        $maximas = max(1, (int) floor($alto / ($tamanoMin * $interlineado)));
        if (count($lineas) > $maximas) {
            $lineas = array_slice($lineas, 0, $maximas);
            $ultima = (string) array_pop($lineas);
            $lineas[] = RecorteConPuntos::de($ultima, static fn (string $linea): bool => $medida->em($linea) * $tamanoMin <= $ancho + 1e-9);
        }

        return new AjusteDeParrafo($tamanoMin, $lineas);
    }

    /**
     * Tamaño para que una sola línea quepa en `ancho`. Cada letra ocupa su ancho según la `MedidorDeTexto` más el
     * `espaciado` entre letras. Si ni al mínimo cabe, la recorta con «…».
     */
    public static function unaLinea(string $texto, float $ancho, TamanoDeLetra $letra, MedidorDeTexto $medida, float $espaciado = 0.0): AjusteDeLinea
    {
        $tamanoMax = $letra->max;
        $tamanoMin = $letra->min;
        $letras = max(1, mb_strlen($texto));
        $em = $medida->em($texto);
        $tamano = $em > 0 ? min($tamanoMax, ($ancho - $espaciado * $letras) / $em) : $tamanoMax;
        if ($tamano >= $tamanoMin) {
            return new AjusteDeLinea($tamano, $texto);
        }

        $cabe = static fn (string $linea): bool => $medida->em($linea) * $tamanoMin + $espaciado * mb_strlen($linea) <= $ancho + 1e-9;

        return new AjusteDeLinea($tamanoMin, RecorteConPuntos::de($texto, $cabe));
    }
}
