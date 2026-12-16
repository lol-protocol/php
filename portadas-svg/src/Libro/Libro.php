<?php

declare(strict_types=1);

namespace PortadasSvg\Libro;

use PortadasSvg\Apoyo\Archivos;
use PortadasSvg\Dibujo\Degradado;
use PortadasSvg\Libro\Lectura\LectorDeColores;
use PortadasSvg\Libro\Lectura\LectorDeFormato;
use PortadasSvg\Libro\Lectura\LectorDeTextos;

/**
 * Datos de un libro ya validados, leídos de un JSON (ver README.md). Lo que no se da toma un valor
 * por defecto razonable; lo que no tiene sentido (un color mal escrito, un lomo negativo) falla antes
 * de dibujar nada.
 */
final class Libro
{
    /** Los sentidos en que se puede girar el texto del lomo. */
    private const LOMO_DIRECCIONES = ['arriba-abajo', 'abajo-arriba'];
    /** Opacidad por defecto de la imagen cuando es marca de agua. */
    public const IMAGEN_OPACIDAD = 0.25;

    /** @param array{fondo: string, texto: string, acento: string} $colores */
    private function __construct(
        public readonly string $id,
        public readonly Textos $textos,
        public readonly Formato $formato,
        public readonly string $plantilla,
        public readonly array $colores,
        /** Degradado del fondo, o null si el fondo es un color sólido. */
        public readonly ?Degradado $degradado,
        public readonly string $lomoDireccion,
        /** Idioma del texto de la cubierta, como código BCP 47 (`es`, `pt-BR`): para los lectores de pantalla. */
        public readonly string $idioma,
        /** Tradición cultural (slug de datos/catalogos/tradiciones.json), o null si no se dio. */
        public readonly ?string $tradicion,
        /** Categoría de Marcalibros (slug de datos/catalogos/categorias.json), o null si no se dio. */
        public readonly ?string $categoria,
        /** Ilustración de la portada (ruta absoluta de un SVG, PNG, JPG, GIF o WebP), o null. */
        public readonly ?string $imagen = null,
        /** Logo de la editorial (ruta absoluta), o null. */
        public readonly ?string $logo = null,
        /** Opacidad de la imagen cuando es marca de agua (0 a 1). */
        public readonly float $imagenOpacidad = self::IMAGEN_OPACIDAD,
    ) {
    }

    /**
     * Los archivos de fuera que usa el libro (la ilustración y el logo): si cambian, el libro hay que volver a
     * escribirlo.
     *
     * @return list<string>
     */
    public function archivosExternos(): array
    {
        return array_values(array_filter([$this->imagen, $this->logo]));
    }

    public static function desdeArchivo(string $ruta): self
    {
        $contenido = Archivos::leerONulo($ruta) ?? throw new \InvalidArgumentException("$ruta: no existe o no se puede leer.");
        try {
            $datos = json_decode($contenido, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $error) {
            throw new \InvalidArgumentException("$ruta: el JSON no es válido (" . $error->getMessage() . '). Revisa comas, comillas y llaves.');
        }
        // Un objeto vacío ({}) también sale como [], así que solo se rechazan las listas con algo dentro.
        if (!is_array($datos) || ($datos !== [] && array_is_list($datos))) {
            throw new \InvalidArgumentException("$ruta: el JSON debe ser un objeto con los datos del libro, no una lista ni un valor suelto.");
        }

        return self::desdeArray(pathinfo($ruta, PATHINFO_FILENAME), self::rutasDesde(dirname($ruta), Campos::conClavesDeTexto($datos)));
    }

    /**
     * Las rutas de `imagen` y `logo` se escriben respecto a la carpeta del archivo del libro (o de la lista): aquí se
     * convierten en rutas que valen desde cualquier carpeta.
     *
     * @param array<string, mixed> $datos
     * @return array<string, mixed>
     */
    public static function rutasDesde(string $carpeta, array $datos): array
    {
        foreach (['imagen', 'logo'] as $campo) {
            if (isset($datos[$campo]) && is_string($datos[$campo]) && trim($datos[$campo]) !== '' && !str_starts_with(trim($datos[$campo]), '/')) {
                $datos[$campo] = $carpeta . '/' . trim($datos[$campo]);
            }
        }

        return $datos;
    }

    /** @param array<string, mixed> $datos */
    public static function desdeArray(string $id, array $datos): self
    {
        $campos = new Campos($id, Campos::conClavesDeTexto($datos));
        $titulo = LectorDeTextos::texto($campos, 'titulo');
        $autor = LectorDeTextos::texto($campos, 'autor');
        if ($titulo === '' || $autor === '') {
            throw $campos->error("'titulo' y 'autor' son obligatorios.");
        }

        $plantilla = LectorDeTextos::texto($campos, 'plantilla', 'clasica');
        $tradicion = LectorDeTextos::clasificacion($campos, 'tradicion', Catalogo::tradicion(...));
        $categoria = LectorDeTextos::clasificacion($campos, 'categoria', Catalogo::categoria(...));
        $colores = LectorDeColores::leer($campos, $plantilla, $categoria);
        $idioma = LectorDeTextos::texto($campos, 'idioma', 'es');
        if (preg_match('/^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$/D', $idioma) !== 1) {
            throw $campos->error("'idioma' debe ser un código como es, en o pt-BR.");
        }
        $direccion = LectorDeTextos::texto($campos, 'lomo_direccion', 'arriba-abajo');
        if (!in_array($direccion, self::LOMO_DIRECCIONES, true)) {
            throw $campos->error("'lomo_direccion' debe ser " . implode(' o ', self::LOMO_DIRECCIONES) . '.');
        }

        return new self(
            id: $id,
            textos: LectorDeTextos::leer($campos, $titulo, $autor, $tradicion, $categoria, $idioma),
            formato: LectorDeFormato::leer($campos),
            plantilla: $plantilla,
            colores: $colores,
            degradado: $campos->tiene('degradado') ? $campos->conId(static fn (): Degradado => Degradado::desdeArray($campos->objeto('degradado'), $colores['fondo'], $colores['texto'])) : null,
            lomoDireccion: $direccion,
            idioma: $idioma,
            tradicion: $tradicion['slug'] ?? null,
            categoria: $categoria['slug'] ?? null,
            imagen: RutaDeImagen::leer($campos, 'imagen'),
            logo: RutaDeImagen::leer($campos, 'logo'),
            imagenOpacidad: $campos->numero('imagen_opacidad', self::IMAGEN_OPACIDAD, 0.0, 1.0),
        );
    }







}
