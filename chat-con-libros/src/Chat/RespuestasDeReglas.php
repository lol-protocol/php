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
     * idioma del libro; si no, en el suyo ($de) y, si no, en cualquiera de los que tienen perfil («hola» a un libro en inglés es
     * un saludo), y se responde en el idioma en que se entendió.
     */
    public function intencion(string $pregunta, Idioma $de): ?string
    {
        $nombres = implode(' ', $this->datosDelLibro());
        foreach ($this->idiomasParaEntender($de) as $idioma) {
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
     * @param Idioma $de el de la pregunta
     * @return list<Idioma>
     */
    private function idiomasParaEntender(Idioma $de): array
    {
        $suyo = $this->libro->perfil();
        $orden = [$suyo];
        if ($de->codigo !== $suyo->codigo) {
            $orden[] = $de;
        }
        foreach (Idioma::todos() as $idioma) {
            if (!in_array($idioma, $orden, true)) {
                $orden[] = $idioma;
            }
        }
        return $orden;
    }

    /** La respuesta de una pregunta de reglas («saludo», «autor»…), en el idioma $i. */
    public function responder(Idioma $i, string $clave): string
    {
        $datos = $this->datosDelLibro();
        return match ($clave) {
            'saludo' => $i->mensaje('saludo', $datos),
            'ayuda' => $i->mensaje('ayuda', $datos),
            'autor' => $i->mensaje('autor', $datos),
            'titulo' => $this->libro->obras === []
                ? $i->mensaje('titulo', $datos)
                : $i->mensaje('coleccion.titulo', ['titulo' => $datos['titulo'], 'obras' => $this->lista($this->libro->obras, $i)]),
            default => $this->resumen($i),
        };
    }

    private function resumen(Idioma $i): string
    {
        $temas = $this->temas === [] ? $i->mensaje('resumen.sin-temas') : implode($i->coma(), $this->temas);
        if ($this->libro->obras !== []) {
            return $i->mensaje('coleccion.resumen', $this->datosDelLibro() + [
                'n' => (string) count($this->libro->obras), 'obras' => $this->lista($this->libro->obras, $i), 'temas' => $temas,
            ]);
        }
        $primero = $this->libro->pasajes[0]['texto'] ?? '';
        $inicio = $primero === '' ? '' : $i->mensaje('resumen.inicio', ['texto' => Conversador::extracto($primero, 300)]);
        return $i->mensaje('resumen', $this->datosDelLibro() + ['temas' => $temas, 'inicio' => $inicio]);
    }

    /** @return array{titulo:string, autor:string} lo que los mensajes dicen del libro */
    private function datosDelLibro(): array
    {
        return ['titulo' => $this->libro->titulo, 'autor' => $this->libro->autor];
    }

    /**
     * «A», «A y B», «A, B y C» con cada título entre las comillas del idioma $i, y «y» en ese idioma.
     *
     * @param list<string> $titulos
     */
    private function lista(array $titulos, Idioma $i): string
    {
        return $i->enumerar(array_map($i->citar(...), $titulos));
    }
}
