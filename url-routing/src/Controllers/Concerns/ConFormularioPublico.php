<?php

declare(strict_types=1);

namespace App\Controllers\Concerns;

use App\Support\Web\FormularioPublico;

/**
 * El recorrido de un formulario que cualquiera puede enviar (retiro, solicitud de datos, exclusión): mostrarlo, exigir la
 * ficha CSRF, descartar al robot que cae en el campo trampa, devolverlo con sus errores (422) o recibirlo.
 *
 * Es parte de un controlador que extiende App\Controllers\BaseController: usa sus métodos.
 */
trait ConFormularioPublico
{
    /**
     * El texto libre y el correo que se enviaron, sin espacios alrededor (ver FormularioPublico::errores()).
     *
     * @return array{detalle: string, contacto: string}
     */
    protected function detalleYContacto(): array
    {
        return ['detalle' => trim($this->postString('detalle')), 'contacto' => trim($this->postString('contacto'))];
    }

    /**
     * @template V of array<string, string>
     * @param array<string, mixed> $datos lo que la vista necesita además de `errores` y `valores`
     * @param V $valores campo => lo enviado (vacíos si aún no se envía)
     * @param callable(V): array<string, string> $errores los valores => campo => mensaje; [] si todo vale
     * @param callable(): string $descartar qué se contesta a un robot: lo mismo que a una persona, sin guardar nada
     * @param callable(): string $recibir guarda lo enviado, ya sin errores, y contesta
     */
    protected function responderFormulario(string $vista, array $datos, array $valores, callable $errores, callable $descartar, callable $recibir): string
    {
        $sinEnviar = $this->paginaSinEnviar(static fn(): string => view($vista, $datos + ['errores' => [], 'valores' => []]));
        if ($sinEnviar !== null) {
            return $sinEnviar;
        }
        if ($this->postString(FormularioPublico::CAMPO_TRAMPA) !== '') {
            return $descartar();
        }

        $mensajes = $errores($valores);
        if ($mensajes !== []) {
            http_response_code(422);

            return view($vista, $datos + ['errores' => $mensajes, 'valores' => $valores]);
        }

        return $recibir();
    }
}
