<?php

declare(strict_types=1);

namespace PortadasSvg\Libro;

/**
 * Los campos de un libro leídos de un arreglo (el JSON o una fila de la lista), con el id del libro en cada error: así
 * un mensaje siempre dice de qué libro habla. Todo lo que no vale lanza `InvalidArgumentException`; nada llega al
 * dibujo con un tipo que no es.
 */
final class Campos
{
    /** @param array<string, mixed> $datos */
    public function __construct(public readonly string $id, private readonly array $datos)
    {
    }

    /**
     * Un arreglo con claves que pueden ser números (un objeto JSON con claves «1», «2»…), con todas pasadas a texto.
     *
     * @param array<mixed> $datos
     * @return array<string, mixed>
     */
    public static function conClavesDeTexto(array $datos): array
    {
        $resultado = [];
        foreach ($datos as $clave => $valor) {
            $resultado[(string) $clave] = $valor;
        }

        return $resultado;
    }

    /** Si el libro trae el campo (uno en `null` cuenta como no traerlo). */
    public function tiene(string $campo): bool
    {
        return isset($this->datos[$campo]);
    }

    /** El valor del campo tal como vino (sin comprobar su tipo), o null si no está. */
    public function crudo(string $campo): mixed
    {
        return $this->datos[$campo] ?? null;
    }

    /** Un error de datos de este libro: «id: mensaje». */
    public function error(string $mensaje): \InvalidArgumentException
    {
        return new \InvalidArgumentException("{$this->id}: $mensaje");
    }

    /**
     * Ejecuta algo que puede lanzar un `InvalidArgumentException` sin id (una plantilla desconocida, un degradado mal
     * escrito) y, si lanza, le pone el id de este libro delante.
     *
     * @template T
     * @param callable(): T $leer
     * @return T
     */
    public function conId(callable $leer): mixed
    {
        try {
            return $leer();
        } catch (\InvalidArgumentException $error) {
            $mensaje = $error->getMessage();
            throw str_starts_with($mensaje, "{$this->id}: ") ? $error : $this->error($mensaje);
        }
    }

    /** Texto recortado de espacios, de a lo sumo `$maximo` caracteres. */
    public function cadena(string $campo, string $defecto = '', int $maximo = 200): string
    {
        $valor = $this->datos[$campo] ?? $defecto;
        if (!is_string($valor)) {
            throw $this->error("'$campo' debe ser texto.");
        }
        $valor = trim($valor);
        if (mb_strlen($valor) > $maximo) {
            throw $this->error("'$campo' tiene " . mb_strlen($valor) . " caracteres y el máximo es $maximo: casi seguro se pegó otro texto en esa celda.");
        }

        return $valor;
    }

    /**
     * Número entre `$minimo` y `$maximo` (sin tope si es null). Con `$defecto` null, el campo es obligatorio.
     */
    public function numero(string $campo, ?float $defecto, float $minimo, ?float $maximo = null): float
    {
        $valor = $this->datos[$campo] ?? $defecto;
        if ((!is_int($valor) && !is_float($valor)) || $valor < $minimo || ($maximo !== null && $valor > $maximo)) {
            throw $this->error($maximo === null
                ? "'$campo' debe ser un número mayor o igual que $minimo."
                : "'$campo' debe ser un número entre $minimo y $maximo.");
        }

        return (float) $valor;
    }

    /**
     * Un campo que es un objeto JSON (con claves), no una lista ni un valor suelto. Sin el campo, un objeto vacío.
     *
     * @return array<string, mixed>
     */
    public function objeto(string $campo): array
    {
        $valor = $this->datos[$campo] ?? [];
        // Un objeto vacío ({}) también sale como [], así que solo se rechazan las listas con algo dentro.
        if (!is_array($valor) || ($valor !== [] && array_is_list($valor))) {
            throw $this->error("'$campo' debe ser un objeto JSON.");
        }

        return self::conClavesDeTexto($valor);
    }

    /** Los campos de un objeto de este libro (por ejemplo, `formato`), con el mismo id en sus errores. */
    public function dentroDe(string $campo): self
    {
        return new self($this->id, $this->objeto($campo));
    }
}
