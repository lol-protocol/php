<?php
declare(strict_types=1);

namespace ChatLibros\Web;

use ChatLibros\Chat\Conversador;
use ChatLibros\Ia\GeneradorClaude;
use ChatLibros\Libros\Biblioteca;
use ChatLibros\Texto\Idioma;

/** Lo que la página pide al arrancar: los libros que hay, los textos de la página en cada idioma y si el modo con IA sirve. */
final class ListaDeLibros
{
    /**
     * @param bool $hayGenerador si ya hay un generador (las pruebas pasan uno falso) y no hace falta mirar el SDK
     * @return array<string,mixed>
     */
    public static function armar(Biblioteca $biblioteca, bool $hayGenerador): array
    {
        $libros = [];
        foreach ($biblioteca->ids() as $id) {
            $saltados = [];
            try {
                $libro = $biblioteca->cargar($id, static function (string $motivo) use (&$saltados): void {
                    $saltados[] = $motivo;
                });
                $conEstilos = $biblioteca->modernizador($id) !== null && Conversador::admiteEstilos($libro);
            } catch (\RuntimeException $e) {
                // Un EPUB (o una tabla de modernización) que no se puede leer no tumba la lista: aparece con su motivo y no se puede elegir.
                $libros[] = ['id' => $id, 'titulo' => basename($id), 'autor' => '', 'idioma' => Idioma::PREDETERMINADO, 'estilos' => false, 'pasajes' => 0, 'libros' => 0, 'error' => $e->getMessage()];
                continue;
            }
            $libros[] = [
                'id' => $id, 'titulo' => $libro->titulo, 'autor' => $libro->autor,
                'idioma' => $libro->perfil()->codigo, 'estilos' => $conEstilos,
                'pasajes' => count($libro->pasajes), 'libros' => count($libro->obras),
            ] + ($saltados === [] ? [] : ['aviso' => implode(' ', $saltados)]);
        }
        $motivo = $hayGenerador ? null : GeneradorClaude::motivoNoDisponible();
        // Los textos de la página, en cada idioma que aparece (y en español, que es el de respaldo).
        $textos = [Idioma::PREDETERMINADO => Idioma::predeterminado()->textosWeb()];
        foreach ($libros as $entrada) {
            $textos[$entrada['idioma']] ??= Idioma::cargar($entrada['idioma'])->textosWeb();
        }
        return [
            'libros' => $libros,
            'textos' => $textos,
            'ia' => ['disponible' => $motivo === null, 'motivo' => $motivo],
        ];
    }
}
