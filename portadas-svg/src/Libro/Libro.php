<?php

declare(strict_types=1);

namespace PortadasSvg\Libro;

use PortadasSvg\Apoyo\Archivos;
use PortadasSvg\Apoyo\Nombres;
use PortadasSvg\Dibujo\Color;
use PortadasSvg\Dibujo\Degradado;
use PortadasSvg\Dibujo\Plantilla;

/**
 * Datos de un libro ya validados, leídos de un JSON (ver README.md). Lo que no se da toma un valor
 * por defecto razonable; lo que no tiene sentido (un color mal escrito, un lomo negativo) falla antes
 * de dibujar nada.
 */
final class Libro
{
    /**
     * Límites de las medidas, en mm. Pasarse de ahí casi seguro es un error de unidades (centímetros o
     * pulgadas en vez de milímetros), y es mejor avisar antes de dibujar un lomo de cinco metros.
     */
    private const LADO_MINIMO = 50.0;
    private const LADO_MAXIMO = 500.0;
    private const SANGRADO_MAXIMO = 10.0;
    private const SOLAPA_MINIMA = 40.0;
    private const LOMO_MAXIMO = 150.0;
    /** Grosor de una hoja de papel, en mm. */
    private const GROSOR_MINIMO = 0.02;
    private const GROSOR_MAXIMO = 0.5;

    /** Largo máximo de cada texto, en caracteres: pasarse casi seguro es un texto pegado en la celda equivocada. */
    private const MAXIMOS = [
        'titulo' => 300, 'subtitulo' => 300, 'autor' => 200, 'traductor' => 200, 'editorial' => 200, 'coleccion' => 200,
        'isbn' => 40, 'epoca' => 100, 'cita' => 1000, 'contratapa' => 5000, 'solapa_contratapa' => 3000, 'solapa_portada' => 3000,
    ];
    private const MAXIMO_POR_DEFECTO = 200;
    /** Los sentidos en que se puede girar el texto del lomo. */
    private const LOMO_DIRECCIONES = ['arriba-abajo', 'abajo-arriba'];
    /** Los temas de color que se pueden pedir (vacío es no pedir ninguno). */
    private const TEMAS = ['', 'claro', 'oscuro'];
    /** Tono (en grados) de la paleta de un tema pedido sin categoría: el crema de la plantilla clásica. */
    private const TONO_NEUTRO = 41.0;
    /** Formatos con nombre (ancho × alto de corte, en mm) para no escribir las medidas. */
    public const FORMATOS = ['novela' => [135.0, 210.0], 'bolsillo' => [110.0, 178.0], 'a5' => [148.0, 210.0], 'a6' => [105.0, 148.0], 'ebook' => [100.0, 160.0]];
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
        $c = new Campos($id, Campos::conClavesDeTexto($datos));
        $titulo = self::texto($c, 'titulo');
        $autor = self::texto($c, 'autor');
        if ($titulo === '' || $autor === '') {
            throw $c->error("'titulo' y 'autor' son obligatorios.");
        }

        $plantilla = self::texto($c, 'plantilla', 'clasica');
        $tradicion = self::clasificacion($c, 'tradicion', Catalogo::tradicion(...));
        $categoria = self::clasificacion($c, 'categoria', Catalogo::categoria(...));
        $colores = self::colores($c, $plantilla, $categoria);
        $idioma = self::texto($c, 'idioma', 'es');
        if (preg_match('/^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$/D', $idioma) !== 1) {
            throw $c->error("'idioma' debe ser un código como es, en o pt-BR.");
        }
        $direccion = self::texto($c, 'lomo_direccion', 'arriba-abajo');
        if (!in_array($direccion, self::LOMO_DIRECCIONES, true)) {
            throw $c->error("'lomo_direccion' debe ser " . implode(' o ', self::LOMO_DIRECCIONES) . '.');
        }

        return new self(
            id: $id,
            textos: self::textos($c, $titulo, $autor, $tradicion, $categoria, $idioma),
            formato: self::formato($c),
            plantilla: $plantilla,
            colores: $colores,
            degradado: $c->tiene('degradado') ? $c->conId(static fn (): Degradado => Degradado::desdeArray($c->objeto('degradado'), $colores['fondo'], $colores['texto'])) : null,
            lomoDireccion: $direccion,
            idioma: $idioma,
            tradicion: $tradicion['slug'] ?? null,
            categoria: $categoria['slug'] ?? null,
            imagen: RutaDeImagen::leer($c, 'imagen'),
            logo: RutaDeImagen::leer($c, 'logo'),
            imagenOpacidad: $c->numero('imagen_opacidad', self::IMAGEN_OPACIDAD, 0.0, 1.0),
        );
    }

    /**
     * Los colores del libro: sin colores propios, los de la categoría (con el tema pedido); sin categoría, los de la
     * plantilla, o los de un tono neutro si se pidió un tema. Lo que el libro da en `colores` manda sobre todo eso.
     *
     * @param array{slug: string, nombre: string, familia: string, tono: int}|null $categoria
     * @return array{fondo: string, texto: string, acento: string}
     */
    private static function colores(Campos $c, string $plantilla, ?array $categoria): array
    {
        $tema = self::texto($c, 'tema');
        if (!in_array($tema, self::TEMAS, true)) {
            throw $c->error("'tema' debe ser claro u oscuro, no «{$tema}».");
        }
        $objeto = $c->conId(static fn (): Plantilla => Plantilla::crear($plantilla));
        $colores = match (true) {
            $categoria !== null => $objeto->paletaConTema($categoria['tono'], $tema === '' ? null : $tema),
            $tema !== '' => $objeto->paletaConTema(self::TONO_NEUTRO, $tema),
            default => $objeto->coloresPorDefecto(),
        };
        foreach ($c->objeto('colores') as $rol => $color) {
            if (!array_key_exists($rol, $colores)) {
                throw $c->error("el color '$rol' no existe; usa fondo, texto o acento.");
            }
            if (!is_string($color) || !Color::valido($color)) {
                throw $c->error("el color '$rol' debe ser #rrggbb.");
            }
            $colores[$rol] = $color;
        }

        return $colores;
    }

    /** Las medidas de corte, el sangrado, las solapas y el lomo (de `lomo_mm` o de las páginas y el grosor de la hoja). */
    private static function formato(Campos $c): Formato
    {
        $corte = self::medidasDeCorte($c);
        $ancho = $corte->numero('ancho_mm', 135.0, self::LADO_MINIMO, self::LADO_MAXIMO);
        $alto = $corte->numero('alto_mm', 210.0, self::LADO_MINIMO, self::LADO_MAXIMO);
        $solapas = $c->numero('solapas_mm', 0.0, 0.0);
        if ($solapas > 0.0 && $solapas < self::SOLAPA_MINIMA) {
            throw $c->error("'solapas_mm' debe ser 0 (sin solapas) o " . self::SOLAPA_MINIMA . ' o más.');
        }
        if ($solapas > $ancho) {
            throw $c->error("'solapas_mm' ($solapas mm) no puede ser mayor que el ancho de la portada ($ancho mm).");
        }

        return new Formato(ancho: $ancho, alto: $alto, sangrado: $c->numero('sangrado_mm', 3.0, 0.0, self::SANGRADO_MAXIMO), solapas: $solapas, lomo: self::lomo($c));
    }

    /** `formato` es un nombre (`bolsillo`) o un objeto con `ancho_mm` y `alto_mm`; aquí siempre sale como objeto. */
    private static function medidasDeCorte(Campos $c): Campos
    {
        if (!is_string($c->crudo('formato'))) {
            return $c->dentroDe('formato');
        }
        $nombre = self::texto($c, 'formato');
        $medida = self::FORMATOS[Nombres::plegar($nombre)] ?? throw $c->error("el formato «{$nombre}» no existe; usa " . implode(', ', array_keys(self::FORMATOS)) . ' o ancho_mm y alto_mm.');

        return new Campos($c->id, ['ancho_mm' => $medida[0], 'alto_mm' => $medida[1]]);
    }

    private static function lomo(Campos $c): float
    {
        if ($c->tiene('lomo_mm')) {
            return $c->numero('lomo_mm', null, 0.0, self::LOMO_MAXIMO);
        }
        $grosor = $c->numero('grosor_hoja_mm', 0.1, self::GROSOR_MINIMO, self::GROSOR_MAXIMO);
        $lomo = ceil($c->numero('paginas', null, 2.0) / 2) * $grosor;
        if ($lomo > self::LOMO_MAXIMO) {
            throw $c->error("con esas 'paginas' y ese 'grosor_hoja_mm' el lomo sale de " . round($lomo, 1) . ' mm, y el máximo es ' . self::LOMO_MAXIMO . " mm. Revisa los dos campos o da 'lomo_mm'.");
        }

        return $lomo;
    }

    /**
     * Los textos del libro. Lo que se escribe a mano manda; la ficha rellena solo lo que quedó vacío, y solo si hay datos
     * con los que armarla.
     *
     * @param array{slug: string, nombre: string}|null $tradicion
     * @param array{slug: string, nombre: string, familia: string, tono: int}|null $categoria
     */
    private static function textos(Campos $c, string $titulo, string $autor, ?array $tradicion, ?array $categoria, string $idioma): Textos
    {
        $subtitulo = self::texto($c, 'subtitulo');
        $traductor = self::texto($c, 'traductor');
        $cita = self::texto($c, 'cita');
        $paginas = $c->tiene('paginas') && (is_int($c->crudo('paginas')) || is_float($c->crudo('paginas'))) ? (int) $c->crudo('paginas') : null;
        $ficha = new Ficha($titulo, $subtitulo, $autor, $traductor, self::texto($c, 'epoca'), $cita, $tradicion, $categoria, $paginas, $idioma);
        $hayFicha = $ficha->hayDatos();

        return new Textos(
            titulo: $titulo,
            subtitulo: $subtitulo,
            autor: $autor,
            traductor: $traductor,
            editorial: self::texto($c, 'editorial'),
            coleccion: self::texto($c, 'coleccion'),
            isbn: self::texto($c, 'isbn'),
            contratapa: self::texto($c, 'contratapa', $hayFicha ? $ficha->contratapa() : ''),
            solapaContratapa: self::texto($c, 'solapa_contratapa', $hayFicha ? $ficha->solapaContratapa() : ''),
            solapaPortada: self::texto($c, 'solapa_portada', $hayFicha ? $ficha->solapaPortada() : ''),
            cita: $cita,
            volumen: self::texto($c, 'volumen'),
        );
    }

    /** Un texto del libro, con el largo máximo que le toca (ver `MAXIMOS`). */
    private static function texto(Campos $c, string $campo, string $defecto = ''): string
    {
        return $c->cadena($campo, $defecto, self::MAXIMOS[$campo] ?? self::MAXIMO_POR_DEFECTO);
    }

    /**
     * Busca en un catálogo lo que el libro dice en `$campo`, o null si no dice nada.
     *
     * @template T of array{slug: string, nombre: string}
     * @param callable(string): T $buscar
     * @return T|null
     */
    private static function clasificacion(Campos $c, string $campo, callable $buscar): ?array
    {
        $clave = self::texto($c, $campo);
        if ($clave === '') {
            return null;
        }
        try {
            return $buscar($clave);
        } catch (\InvalidArgumentException $error) {
            throw $c->error("'$campo': " . $error->getMessage());
        }
    }
}
