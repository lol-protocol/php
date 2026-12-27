<?php
declare(strict_types=1);

namespace ChatLibros\Web;

use ChatLibros\Chat\Dialogo;
use ChatLibros\Estilo\Parafraseador;
use ChatLibros\Texto\DetectorDeIdioma;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Lineas;

/**
 * Una pregunta que manda la página, ya revisada: el cuerpo del POST es una entrada de otra persona, y aquí se miran su forma, su
 * tamaño y que el libro sea uno de la lista.
 *
 * @phpstan-import-type Turno from Dialogo
 */
final class PedidoDePregunta
{
    /** @param list<Turno> $historial */
    private function __construct(
        public readonly string $libro,
        public readonly string $pregunta,
        public readonly bool $conIa,
        public readonly string $estilo,
        public readonly array $historial,
    ) {
    }

    /**
     * @param array<string,string> $cabeceras con los nombres en minúsculas
     * @param list<string> $libros los que se pueden elegir
     * @throws PedidoRechazado
     */
    public static function leer(array $cabeceras, string $cuerpo, array $libros): self
    {
        $datos = self::json($cabeceras, $cuerpo);
        $libro = $datos['libro'] ?? null;
        if (!is_string($libro) || !in_array($libro, $libros, true)) {
            throw new PedidoRechazado(404, self::idiomaDe($datos['pregunta'] ?? null)->mensaje('error.libro'));
        }
        $pregunta = self::pregunta($datos['pregunta'] ?? null);
        $modo = $datos['modo'] ?? 'sin-ia';
        if ($modo !== 'sin-ia' && $modo !== 'ia') {
            throw new PedidoRechazado(400, 'El modo debe ser «sin-ia» o «ia».');
        }
        $estilo = $datos['estilo'] ?? Parafraseador::MODERNO;
        if (!is_string($estilo) || !Parafraseador::esEstilo($estilo)) {
            throw new PedidoRechazado(400, 'El estilo debe ser «moderno» o «original».');
        }
        $historial = HistorialDelCliente::validar($datos['historial'] ?? []);
        if ($historial === null) {
            throw new PedidoRechazado(400, 'El historial no tiene el formato esperado.');
        }
        return new self($libro, $pregunta, $modo === 'ia', $estilo, $historial);
    }

    /** Un rechazo con un mensaje del perfil de idioma, en el de la pregunta (con $delLibro, el del libro si no se distingue). */
    public function rechazo(int $codigo, string $clave, string $motivo = '', ?Idioma $delLibro = null): PedidoRechazado
    {
        return new PedidoRechazado($codigo, self::idiomaDe($this->pregunta, $delLibro)->mensaje($clave, ['motivo' => $motivo]));
    }

    /**
     * @param array<string,string> $cabeceras
     * @return array<mixed>
     */
    private static function json(array $cabeceras, string $cuerpo): array
    {
        if (!str_starts_with(strtolower($cabeceras['content-type'] ?? ''), 'application/json')) {
            throw new PedidoRechazado(415, 'El cuerpo debe ser application/json.');
        }
        if (strlen($cuerpo) > Api::MAX_CUERPO) {
            throw new PedidoRechazado(413, 'El pedido es demasiado grande.');
        }
        $datos = json_decode($cuerpo, true);
        return is_array($datos) ? $datos : throw new PedidoRechazado(400, 'El cuerpo no es un JSON válido.');
    }

    private static function pregunta(mixed $cruda): string
    {
        $pregunta = is_string($cruda) ? Lineas::recortar($cruda) : '';
        if ($pregunta === '') {
            throw new PedidoRechazado(400, Idioma::predeterminado()->mensaje('vacia'));
        }
        if (mb_strlen($pregunta) > Api::MAX_PREGUNTA) {
            throw new PedidoRechazado(400, self::idiomaDe($pregunta)->mensaje('error.larga', ['max' => (string) Api::MAX_PREGUNTA]));
        }
        return $pregunta;
    }

    /** El idioma de los errores: el de la pregunta si se distingue (con $preferido, el del libro, en los empates); si no se distingue, $preferido o español. */
    private static function idiomaDe(mixed $pregunta, ?Idioma $preferido = null): Idioma
    {
        return DetectorDeIdioma::deLaPregunta(is_string($pregunta) ? $pregunta : '', $preferido ?? Idioma::predeterminado());
    }
}
