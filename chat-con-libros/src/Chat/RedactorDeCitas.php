<?php
declare(strict_types=1);

namespace ChatLibros\Chat;

use ChatLibros\Estilo\Parafraseador;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Lineas;

/**
 * De los pasajes encontrados al texto de la respuesta: en un libro corto, los cita con su capítulo; en uno largo, presenta la
 * oración que responde (Parafraseador) y cita el segundo pasaje. No busca nada: de eso se encarga Conversador.
 *
 * @phpstan-import-type Cita from \ChatLibros\Busqueda\BuscadorDePasajes
 */
final class RedactorDeCitas
{
    /** @param Idioma $idioma el del libro (sus comillas) */
    public function __construct(private readonly Idioma $idioma, private readonly ?Parafraseador $parafrasea = null)
    {
    }

    /**
     * @param non-empty-list<Cita> $pasajes del mejor al peor
     * @param list<string> $terminos con los que se elige la oración, en un libro largo
     * @param Idioma $deLaPregunta el de las frases que presentan las citas
     */
    public function redactar(array $pasajes, array $terminos, string $pregunta, Idioma $deLaPregunta, string $estilo): string
    {
        if ($this->parafrasea === null) {
            $citas = array_map(fn (array $pasaje): string => '— ' . $this->cita($pasaje), $pasajes);
            return implode("\n\n", [$deLaPregunta->mensaje('cita.cabecera'), ...$citas]);
        }
        $texto = $this->parafrasea->responder($terminos, $pregunta, $pasajes[0]['capitulo'], $pasajes[0]['texto'], $estilo, $deLaPregunta)['texto'];
        return isset($pasajes[1]) ? "$texto\n\n" . $deLaPregunta->mensaje('tambien') . ' ' . $this->cita($pasajes[1]) : $texto;
    }

    /**
     * Un pasaje como se cita: el capítulo entre corchetes y su extracto entre comillas.
     *
     * @param Cita $pasaje
     */
    private function cita(array $pasaje): string
    {
        return '[' . $pasaje['capitulo'] . '] ' . $this->idioma->citarPasaje(self::extracto($pasaje['texto']));
    }

    /** Corta un texto en el último espacio antes de $max caracteres y agrega «…». */
    public static function extracto(string $texto, int $max = 350): string
    {
        if (mb_strlen($texto) <= $max) {
            return $texto;
        }
        $corte = mb_substr($texto, 0, $max);
        $espacio = mb_strrpos($corte, ' ');
        if ($espacio !== false && $espacio > $max * 0.6) {
            $corte = mb_substr($corte, 0, $espacio);
        }
        return Lineas::sinPausaFinal($corte) . '…';
    }
}
