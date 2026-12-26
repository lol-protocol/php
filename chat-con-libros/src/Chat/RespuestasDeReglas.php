<?php
declare(strict_types=1);

namespace ChatLibros\Chat;

use ChatLibros\Libros\Libro;
use ChatLibros\Texto\Idioma;

/**
 * Las respuestas que no buscan en el texto del libro: saludo, ayuda, autor, título y resumen (con los temas
 * más repetidos). Aquí se decide si una pregunta es de esas y lo que se dice, en el idioma en que se entendió.
 */
final class RespuestasDeReglas
{
    /** @param list<string> $temas las palabras más repetidas del libro */
    public function __construct(private readonly Libro $libro, private readonly array $temas)
    {
    }

    /**
     * La respuesta si la pregunta es de las que se contestan con reglas; null si hay que buscar en el libro. Se entiende en el
     * idioma del libro; si no, en el suyo y, si no, en cualquiera de los que tienen perfil («hola» a un libro en inglés es
     * un saludo), y se responde en el idioma en que se entendió.
     */
    public function intencion(string $pregunta, Idioma $deLaPregunta): ?string
    {
        $nombres = implode(' ', $this->datosDelLibro());
        foreach ($this->idiomasParaEntender($deLaPregunta) as $idioma) {
            $clave = $idioma->intencion($pregunta, $nombres);
            if ($clave !== null) {
                return $this->responder($idioma, $clave);
            }
        }
        return null;
    }

    /**
     * El idioma del libro, el de la pregunta (si se reconoce y es otro) y los demás, en ese orden.
     *
     * @param Idioma $deLaPregunta el de la pregunta
     * @return list<Idioma>
     */
    private function idiomasParaEntender(Idioma $deLaPregunta): array
    {
        $suyo = $this->libro->perfil();
        $orden = [$suyo];
        if ($deLaPregunta->codigo !== $suyo->codigo) {
            $orden[] = $deLaPregunta;
        }
        foreach (Idioma::todos() as $idioma) {
            if (!in_array($idioma, $orden, true)) {
                $orden[] = $idioma;
            }
        }
        return $orden;
    }

    /** La respuesta de una pregunta de reglas («saludo», «autor»…), en el idioma dado. */
    public function responder(Idioma $idioma, string $clave): string
    {
        $datos = $this->datosDelLibro();
        return match ($clave) {
            'saludo' => $idioma->mensaje('saludo', $datos),
            'ayuda' => $idioma->mensaje('ayuda', $datos),
            'autor' => $idioma->mensaje('autor', $datos),
            'titulo' => $this->libro->obras === []
                ? $idioma->mensaje('titulo', $datos)
                : $idioma->mensaje('coleccion.titulo', ['titulo' => $datos['titulo'], 'obras' => $this->lista($this->libro->obras, $idioma)]),
            default => $this->resumen($idioma),
        };
    }

    private function resumen(Idioma $idioma): string
    {
        $temas = $this->temas === [] ? $idioma->mensaje('resumen.sin-temas') : implode($idioma->coma(), $this->temas);
        if ($this->libro->obras !== []) {
            return $idioma->mensaje('coleccion.resumen', $this->datosDelLibro() + [
                'n' => (string) count($this->libro->obras), 'obras' => $this->lista($this->libro->obras, $idioma), 'temas' => $temas,
            ]);
        }
        $primero = $this->libro->pasajes[0]['texto'] ?? '';
        $inicio = $primero === '' ? '' : $idioma->mensaje('resumen.inicio', ['texto' => Conversador::extracto($primero, 300)]);
        return $idioma->mensaje('resumen', $this->datosDelLibro() + ['temas' => $temas, 'inicio' => $inicio]);
    }

    /** @return array{titulo:string, autor:string} lo que los mensajes dicen del libro */
    private function datosDelLibro(): array
    {
        return ['titulo' => $this->libro->titulo, 'autor' => $this->libro->autor];
    }

    /**
     * «A», «A y B», «A, B y C» con cada título entre las comillas del idioma dado, y «y» en ese idioma.
     *
     * @param list<string> $titulos
     */
    private function lista(array $titulos, Idioma $idioma): string
    {
        return $idioma->enumerar(array_map($idioma->citar(...), $titulos));
    }
}
