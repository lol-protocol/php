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
        $q = trim((string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', ' ', $idioma->normalizar($pregunta)));
        if ($q === '') {
            return null;
        }
        $cjk = $idioma->escritura === 'cjk';
        $texto = $cjk ? str_replace(' ', '', $q) : " $q ";
        $coincide = static function (string $clave, bool $alInicio) use ($texto, $cjk, $idioma): bool {
            foreach ($idioma->frases($clave) as $frase) {
                $f = $cjk ? str_replace(' ', '', $frase) : " $frase ";
                if ($alInicio ? str_starts_with($texto, $f) : str_contains($texto, $f)) {
                    return true;
                }
            }
            return false;
        };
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
        $q = trim((string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', ' ', $idioma->normalizar($pregunta)));
        $cjk = $idioma->escritura === 'cjk';
        $texto = $cjk ? str_replace(' ', '', $q) : " $q ";
        foreach (['por-que', 'quien', 'donde'] as $tipo) {
            foreach ($idioma->frases("intencion.$tipo.contiene") as $frase) {
                if (str_contains($texto, $cjk ? str_replace(' ', '', $frase) : " $frase ")) {
                    return $tipo;
                }
            }
        }
        return 'defecto';
    }
}
