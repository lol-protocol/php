<?php

declare(strict_types=1);

namespace App\Tests\Http;

use App\Http\EnvioUnico;
use App\Nucleo\Database;
use App\Repositories\Boletas\BoletaRepository;
use App\Repositories\Clientes\ClienteRepository;
use App\Repositories\Pagos\PagoRepository;

/**
 * Lo que comparten las pruebas de escritura por HTTP: el cliente 1 del seed y las boletas y pagos de prueba, que se borran al terminar.
 */
abstract class AltasTestCase extends HttpTestCase
{
    protected const CLIENTE = 1;

    /** Una boleta de prueba del cliente 1, commiteada, que se borra (con todo lo que se le cuelgue) al final. */
    protected function boletaDePrueba(): int
    {
        $cliente = (new ClienteRepository())->porId(self::CLIENTE);
        self::assertNotNull($cliente, 'estos tests asumen que el cliente #1 existe (lo trae el seed)');

        $id = (new BoletaRepository())->crear([
            'cliente_id' => self::CLIENTE,
            'concepto' => 'Boleta de prueba HTTP ' . uniqid(),
            'monto' => 1000,
            'moneda_codigo' => $cliente['moneda_codigo'],
            'fecha_emision' => '2020-01-01',
            'fecha_vencimiento' => '2020-02-01',
        ]);
        $this->alTerminar(static fn () => self::borrarBoletaConTodo($id));

        return $id;
    }

    protected function pagoDePrueba(int $boletaId): int
    {
        $boleta = (new BoletaRepository())->porId($boletaId);
        self::assertNotNull($boleta);

        return (new PagoRepository())->crear([
            'boleta_id' => $boletaId,
            'cliente_id' => self::CLIENTE,
            'monto' => 100,
            'moneda_codigo' => $boleta['moneda_codigo'],
            'fecha_pago' => '2020-01-15',
            'metodo' => 'tarjeta',
        ]);
    }

    protected static function montoDelPago(int $id): float
    {
        $pago = (new PagoRepository())->porId($id);
        self::assertNotNull($pago);

        return (float) $pago['monto'];
    }

    protected static function montoDeLaBoleta(int $id): float
    {
        $boleta = (new BoletaRepository())->porId($id);
        self::assertNotNull($boleta);

        return (float) $boleta['monto'];
    }

    protected static function borrarBoletaConTodo(int $id): void
    {
        $db = Database::connection();
        foreach ([
            "DELETE FROM auditoria WHERE entidad = 'pago' AND entidad_id IN (SELECT id FROM pagos WHERE boleta_id = :id)",
            "DELETE FROM auditoria WHERE entidad = 'nota_credito' AND entidad_id IN (SELECT id FROM notas_credito WHERE boleta_id = :id)",
            "DELETE FROM auditoria WHERE entidad = 'boleta' AND entidad_id = :id",
            'DELETE FROM notas_credito WHERE boleta_id = :id',
            'DELETE FROM pagos WHERE boleta_id = :id',
            'DELETE FROM boletas WHERE id = :id',
        ] as $sql) {
            $db->prepare($sql)->execute([':id' => $id]);
        }
    }

    protected static function borrarEntidad(string $tabla, string $entidad, int $id): void
    {
        $db = Database::connection();
        $db->prepare('DELETE FROM auditoria WHERE entidad = :entidad AND entidad_id = :id')->execute([':entidad' => $entidad, ':id' => $id]);
        $db->prepare("DELETE FROM {$tabla} WHERE id = :id")->execute([':id' => $id]);
    }

    /** Lo que se envia desde un formulario de alta recien pedido: sus dos campos ocultos (el token se olvida al terminar) y $campos. */
    protected function formularioDeAlta(string $query, array $campos): array
    {
        $formulario = $this->get($query)['cuerpo'];
        $token = self::campoOculto($formulario, EnvioUnico::CAMPO);
        $this->olvidarToken($token);

        return ['csrf_token' => self::campoOculto($formulario, 'csrf_token'), EnvioUnico::CAMPO => $token] + $campos;
    }

    /** El envio de «Nuevo cliente» con datos validos, salvo lo que cambie $campos (que trae el nombre y el email). */
    protected function altaDeCliente(array $campos): array
    {
        return $this->formularioDeAlta('page=cliente-nuevo', $campos + [
            'pais_codigo' => 'AR', 'ciudad' => 'Rosario', 'idioma' => 'Espanol', 'genero' => 'No especifica',
            'fecha_nacimiento' => '1990-05-05', 'sin_restricciones' => '1', 'segmento' => 'general',
        ]);
    }

    /** El envio de «Nueva boleta» del cliente 1; $campos trae el concepto y el monto. */
    protected function altaDeBoleta(array $campos): array
    {
        return $this->formularioDeAlta('page=boleta-nueva', $campos + [
            'cliente_id' => self::CLIENTE, 'fecha_emision' => '2020-03-01', 'fecha_vencimiento' => '2020-04-01',
        ]);
    }

    /** El envio de «Nuevo pago» del cliente 1; $campos trae la boleta y el monto. */
    protected function altaDePago(array $campos): array
    {
        return $this->formularioDeAlta('page=pago-nuevo&cliente_id=' . self::CLIENTE, $campos + [
            'cliente_id' => self::CLIENTE, 'fecha_pago' => '2020-01-20', 'metodo' => 'tarjeta',
        ]);
    }

    protected function borrarClienteAlTerminar(string $email): void
    {
        $this->alTerminar(static function () use ($email): void {
            $db = Database::connection();
            $db->prepare("DELETE FROM auditoria WHERE entidad = 'cliente' AND entidad_id IN (SELECT id FROM clientes WHERE email = :e)")->execute([':e' => $email]);
            $db->prepare('DELETE FROM clientes WHERE email = :e')->execute([':e' => $email]);
        });
    }

    /** Borra al terminar las boletas que el test haya dejado, aunque falle a mitad; $columna es cliente_id o concepto. */
    protected function borrarBoletasAlTerminar(string $columna, int|string $valor): void
    {
        $this->alTerminar(static function () use ($columna, $valor): void {
            $boletas = Database::connection()->prepare("SELECT id FROM boletas WHERE {$columna} = :valor");
            $boletas->execute([':valor' => $valor]);
            foreach ($boletas->fetchAll(\PDO::FETCH_COLUMN) as $id) {
                self::borrarBoletaConTodo((int) $id);
            }
        });
    }

    protected function olvidarToken(string $token): void
    {
        $this->alTerminar(static fn () => Database::connection()
            ->prepare('DELETE FROM envios_formulario WHERE token = :token')
            ->execute([':token' => $token]));
    }

    protected static function contar(string $sql, array $parametros): int
    {
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($parametros);

        return (int) $stmt->fetchColumn();
    }
}
