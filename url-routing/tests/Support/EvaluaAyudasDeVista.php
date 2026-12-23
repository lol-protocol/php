<?php

declare(strict_types=1);

namespace Tests\Support;

/** Evalúa una expresión en un proceso aparte con las funciones de src/ayudas/ cargadas (en el de PHPUnit no deben existir). */
trait EvaluaAyudasDeVista
{
    /**
     * What $expresion (a PHP array of strings) is worth in a process that has loaded the helpers.
     *
     * @return list<string>
     */
    private function evaluar(string $expresion): array
    {
        $raiz = dirname(__DIR__, 2);

        return json_decode($this->correr("require '{$raiz}/vendor/autoload.php'; require '{$raiz}/src/ayudas-de-vista.php'; echo json_encode({$expresion});"), true);
    }

    private function correr(string $codigo): string
    {
        $proceso = proc_open([PHP_BINARY, '-r', $codigo], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, ['PATH' => (string)getenv('PATH')]);
        $this->assertIsResource($proceso);
        $salida = (string)stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $this->assertSame(0, proc_close($proceso));

        return $salida;
    }
}
