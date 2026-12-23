<?php
declare(strict_types=1);

namespace ChatLibros\Texto;

/** Qué se le está diciendo al libro, según las frases del perfil del idioma: un saludo, pedir ayuda, preguntar el autor… */
final class Intenciones
{
    /**
     * Qué se está preguntando, si es de las preguntas que se contestan con reglas: «saludo»,
     * «ayuda», «autor», «titulo» o «resumen»; null si hay que buscar en el libro.
     */
    public static function de(Idioma $idioma, string $pregunta): ?string
    {
        $texto = self::comparable($idioma, self::soloPalabras($idioma, $pregunta));
        $coincide = static fn (string $clave, bool $alInicio): bool => self::coincide($idioma, $clave, $texto, $alInicio);
        return match (true) {
            $coincide('intencion.saludo.inicio', true) => 'saludo',
            $coincide('intencion.ayuda.contiene', false) => 'ayuda',
            $coincide('intencion.autor.contiene', false) => 'autor',
            $coincide('intencion.titulo.contiene', false) => 'titulo',
            $coincide('intencion.resumen.inicio', true), $coincide('intencion.resumen.contiene', false) => 'resumen',
            default => null,
        };
    }

    /**
     * Qué se pregunta, para presentar la respuesta: «por-que», «quien», «donde» o «defecto» (otra cosa). Compara con las frases
     * de intencion.por-que.contiene, intencion.quien.contiene e intencion.donde.contiene del perfil.
     */
    public static function tipo(Idioma $idioma, string $pregunta): string
    {
        $texto = self::comparable($idioma, self::soloPalabras($idioma, $pregunta));
        foreach (['por-que', 'quien', 'donde'] as $tipo) {
            if (self::coincide($idioma, "intencion.$tipo.contiene", $texto, false)) {
                return $tipo;
            }
        }
        return 'defecto';
    }

    /** Si el texto (ver comparable) empieza por alguna de las frases de la clave, o la contiene. */
    private static function coincide(Idioma $idioma, string $clave, string $texto, bool $alInicio): bool
    {
        foreach ($idioma->frases($clave) as $frase) {
            $buscada = self::comparable($idioma, $frase);
            if ($alInicio ? str_starts_with($texto, $buscada) : str_contains($texto, $buscada)) {
                return true;
            }
        }
        return false;
    }

    /** La pregunta normalizada, sin signos y con un solo espacio entre palabras. */
    private static function soloPalabras(Idioma $idioma, string $pregunta): string
    {
        return trim((string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', ' ', $idioma->normalizar($pregunta)));
    }

    /** Con un espacio a cada lado, para no acertar a media palabra; en chino y japonés, sin espacios. */
    private static function comparable(Idioma $idioma, string $texto): string
    {
        return $idioma->escritura === 'cjk' ? str_replace(' ', '', $texto) : " $texto ";
    }
}
