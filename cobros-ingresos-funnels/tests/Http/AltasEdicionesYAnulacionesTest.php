<?php

declare(strict_types=1);

namespace App\Tests\Http;

use App\Nucleo\Database;
use App\Http\EnvioUnico;
use App\Repositories\BoletaRepository;
use App\Repositories\ClienteRepository;
use App\Repositories\PagoRepository;

/**
 * Los flujos que escriben, contra la app levantada. Todo lo que crean -en la
 * base de verdad, porque el servidor commitea- se borra al terminar.
 */
final class AltasEdicionesYAnulacionesTest extends HttpTestCase
{
    private const CLIENTE = 1;

    /** Una boleta de prueba del cliente 1, commiteada, que se borra (con todo lo que se le cuelgue) al final. */
    private function boletaDePrueba(): int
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

    private function pagoDePrueba(int $boletaId): int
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

    private static function montoDelPago(int $id): float
    {
        $pago = (new PagoRepository())->porId($id);
        self::assertNotNull($pago);

        return (float) $pago['monto'];
    }

    private static function montoDeLaBoleta(int $id): float
    {
        $boleta = (new BoletaRepository())->porId($id);
        self::assertNotNull($boleta);

        return (float) $boleta['monto'];
    }

    private static function borrarBoletaConTodo(int $id): void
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

    private static function borrarEntidad(string $tabla, string $entidad, int $id): void
    {
        $db = Database::connection();
        $db->prepare('DELETE FROM auditoria WHERE entidad = :entidad AND entidad_id = :id')->execute([':entidad' => $entidad, ':id' => $id]);
        $db->prepare("DELETE FROM {$tabla} WHERE id = :id")->execute([':id' => $id]);
    }

    private function olvidarToken(string $token): void
    {
        $this->alTerminar(static fn () => Database::connection()
            ->prepare('DELETE FROM envios_formulario WHERE token = :token')
            ->execute([':token' => $token]));
    }

    private static function contar(string $sql, array $parametros): int
    {
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($parametros);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Reproduce el caso real: el mismo formulario de "Nuevo pago" enviado dos
     * veces (el doble clic llega antes de la redireccion) registraba dos
     * pagos iguales. Ahora el segundo envio recibe la misma redireccion.
     */
    public function testUnDobleEnvioDeNuevoPagoRegistraUnSoloPago(): void
    {
        $boletaId = $this->boletaDePrueba();
        $formulario = $this->get('page=pago-nuevo&cliente_id=' . self::CLIENTE)['cuerpo'];
        $datos = [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            EnvioUnico::CAMPO => self::campoOculto($formulario, EnvioUnico::CAMPO),
            'cliente_id' => self::CLIENTE,
            'boleta_id' => $boletaId,
            'monto' => '10.00',
            'fecha_pago' => '2020-01-20',
            'metodo' => 'tarjeta',
        ];
        $this->olvidarToken($datos[EnvioUnico::CAMPO]);

        $primero = $this->post('page=pago-nuevo&cliente_id=' . self::CLIENTE, $datos);
        $segundo = $this->post('page=pago-nuevo&cliente_id=' . self::CLIENTE, $datos);

        $this->assertStatus(302, $primero);
        $this->assertStatus(302, $segundo);
        self::assertSame($primero['location'], $segundo['location'], 'el reenvio va a donde fue el primero');
        self::assertSame(1, self::contar('SELECT COUNT(*) FROM pagos WHERE boleta_id = :id', [':id' => $boletaId]));
    }

    /**
     * El reenvio se reconoce ANTES de validar el saldo: si el pago salda la boleta, validarlo otra vez diria que
     * el monto pasa del saldo (que ya es cero) y mostraria un error aunque el pago se hizo bien. Lo cubren dos
     * comprobaciones en capas (EnvioUnico::redirigirSiYaSeUso y la que se repite bajo el candado de la boleta);
     * esta prueba falla si se quitan las dos.
     */
    public function testElReenvioDeUnPagoQueSaldaLaBoletaNoMuestraErrorDeSaldo(): void
    {
        $boletaId = $this->boletaDePrueba();
        $formulario = $this->get('page=pago-nuevo&cliente_id=' . self::CLIENTE)['cuerpo'];
        $datos = [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            EnvioUnico::CAMPO => self::campoOculto($formulario, EnvioUnico::CAMPO),
            'cliente_id' => self::CLIENTE,
            'boleta_id' => $boletaId,
            'monto' => '1000.00',
            'fecha_pago' => '2020-01-20',
            'metodo' => 'tarjeta',
        ];
        $this->olvidarToken($datos[EnvioUnico::CAMPO]);

        $primero = $this->post('page=pago-nuevo&cliente_id=' . self::CLIENTE, $datos);
        $segundo = $this->post('page=pago-nuevo&cliente_id=' . self::CLIENTE, $datos);

        $this->assertStatus(302, $primero);
        $this->assertStatus(302, $segundo, 'el reenvio redirige; no vuelve a validar contra un saldo que ya es cero');
        self::assertSame($primero['location'], $segundo['location']);
        self::assertSame(1, self::contar('SELECT COUNT(*) FROM pagos WHERE boleta_id = :id', [':id' => $boletaId]));
    }

    public function testUnDobleEnvioDeNuevaBoletaCreaUnaSola(): void
    {
        $formulario = $this->get('page=boleta-nueva')['cuerpo'];
        $concepto = 'Boleta doble envio ' . uniqid();
        $datos = [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            EnvioUnico::CAMPO => self::campoOculto($formulario, EnvioUnico::CAMPO),
            'cliente_id' => self::CLIENTE,
            'concepto' => $concepto,
            'monto' => '500.00',
            'fecha_emision' => '2020-03-01',
            'fecha_vencimiento' => '2020-04-01',
        ];
        $this->olvidarToken($datos[EnvioUnico::CAMPO]);

        $primero = $this->post('page=boleta-nueva', $datos);
        $this->assertStatus(302, $primero);
        $id = self::idDeLaRedireccion($primero, 'creada');
        $this->alTerminar(static fn () => self::borrarBoletaConTodo($id));

        $segundo = $this->post('page=boleta-nueva', $datos);

        $this->assertStatus(302, $segundo);
        self::assertSame($primero['location'], $segundo['location']);
        self::assertSame(1, self::contar('SELECT COUNT(*) FROM boletas WHERE concepto = :c', [':c' => $concepto]));
    }

    /**
     * Regresion: cliente-nuevo era el unico alta sin EnvioUnico. El doble
     * envio no duplicaba el cliente (el email es UNIQUE) pero el reenvio
     * chocaba contra esa constraint y mostraba "ya existe" en vez de
     * redirigir como boleta-nueva y pago-nuevo.
     */
    public function testUnDobleEnvioDeNuevoClienteCreaUnoSolo(): void
    {
        $formulario = $this->get('page=cliente-nuevo')['cuerpo'];
        $email = 'cliente-doble-' . uniqid() . '@example.com';
        $datos = [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            EnvioUnico::CAMPO => self::campoOculto($formulario, EnvioUnico::CAMPO),
            'nombre' => 'Cliente doble envio',
            'email' => $email,
            'pais_codigo' => 'AR',
            'ciudad' => 'Rosario',
            'idioma' => 'Espanol',
            'genero' => 'No especifica',
            'fecha_nacimiento' => '1990-05-05',
            'sin_restricciones' => '1',
            'segmento' => 'general',
        ];
        $this->olvidarToken($datos[EnvioUnico::CAMPO]);

        $primero = $this->post('page=cliente-nuevo', $datos);
        $this->assertStatus(302, $primero);
        $id = self::idDeLaRedireccion($primero, 'id');
        $this->alTerminar(static fn () => self::borrarEntidad('clientes', 'cliente', $id));

        $segundo = $this->post('page=cliente-nuevo', $datos);

        $this->assertStatus(302, $segundo);
        self::assertSame($primero['location'], $segundo['location'], 'el reenvio va a donde fue el primero, no a un error de email duplicado');
        self::assertSame(1, self::contar('SELECT COUNT(*) FROM clientes WHERE email = :e', [':e' => $email]));
    }

    public function testUnAltaSinTokenDeEnvioNoCreaNadaYPideRecargar(): void
    {
        $boletaId = $this->boletaDePrueba();
        $formulario = $this->get('page=pago-nuevo&cliente_id=' . self::CLIENTE)['cuerpo'];

        $respuesta = $this->post('page=pago-nuevo&cliente_id=' . self::CLIENTE, [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            'cliente_id' => self::CLIENTE,
            'boleta_id' => $boletaId,
            'monto' => '10.00',
            'fecha_pago' => '2020-01-20',
            'metodo' => 'tarjeta',
        ]);

        $this->assertStatus(200, $respuesta);
        self::assertStringContainsString(htmlspecialchars(EnvioUnico::MENSAJE_SIN_TOKEN), $respuesta['cuerpo']);
        self::assertSame(0, self::contar('SELECT COUNT(*) FROM pagos WHERE boleta_id = :id', [':id' => $boletaId]));
    }

    /**
     * Regresion: (float) "1.500,50" daba 1.5 y el monto pasaba por valido, asi que un script que mandara la
     * coma decimal creaba la boleta o el pago por una milesima parte, sin ningun aviso. Ahora el formulario
     * vuelve con su error y no se guarda nada.
     */
    public function testUnMontoConComaDecimalNoSeGuardaComoOtraCantidad(): void
    {
        $formulario = $this->get('page=boleta-nueva')['cuerpo'];
        $concepto = 'Boleta con coma ' . uniqid();
        $respuesta = $this->post('page=boleta-nueva', [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            EnvioUnico::CAMPO => self::campoOculto($formulario, EnvioUnico::CAMPO),
            'cliente_id' => self::CLIENTE,
            'concepto' => $concepto,
            'monto' => '1.500,50',
            'fecha_emision' => '2020-03-01',
            'fecha_vencimiento' => '2020-04-01',
        ]);

        $this->assertStatus(200, $respuesta);
        self::assertStringContainsString('Completá todos los campos con un monto válido.', $respuesta['cuerpo']);
        self::assertSame(0, self::contar('SELECT COUNT(*) FROM boletas WHERE concepto = :c', [':c' => $concepto]));

        $boletaId = $this->boletaDePrueba();
        $formulario = $this->get('page=pago-nuevo&cliente_id=' . self::CLIENTE)['cuerpo'];
        $respuesta = $this->post('page=pago-nuevo&cliente_id=' . self::CLIENTE, [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            EnvioUnico::CAMPO => self::campoOculto($formulario, EnvioUnico::CAMPO),
            'cliente_id' => self::CLIENTE,
            'boleta_id' => $boletaId,
            'monto' => '1.500,50',
            'fecha_pago' => '2020-03-05',
            'metodo' => 'tarjeta',
        ]);

        $this->assertStatus(200, $respuesta);
        self::assertStringContainsString('monto válido', $respuesta['cuerpo']);
        self::assertSame(0, self::contar('SELECT COUNT(*) FROM pagos WHERE boleta_id = :id', [':id' => $boletaId]));
    }

    /**
     * Un monto con tres decimales justos se rechaza en las cuatro pantallas que lo piden, en vez de
     * redondearse ("10.005" daba 10.01) o leerse como otra cosa ("1.500", el mil quinientos de quien usa el
     * punto de miles, daba 1.5: una boleta o un pago mil veces menor). No se guarda nada y lo que ya habia
     * queda como estaba. Con cuatro decimales o mas no hay ambiguedad y se redondea (PeticionTest).
     */
    public function testUnMontoConTresDecimalesSeRechazaEnLasCuatroPantallasSinGuardarNada(): void
    {
        $mensaje = 'Completá todos los campos con un monto válido.';
        $boletaId = $this->boletaDePrueba(); // 1000.00
        $pagoId = $this->pagoDePrueba($boletaId); // 100.00
        $concepto = 'Boleta con tres decimales justos ' . uniqid();
        $this->alTerminar(static function () use ($concepto): void {
            $boletas = Database::connection()->prepare('SELECT id FROM boletas WHERE concepto = :concepto');
            $boletas->execute([':concepto' => $concepto]);
            foreach ($boletas->fetchAll(\PDO::FETCH_COLUMN) as $id) {
                self::borrarBoletaConTodo((int) $id);
            }
        });

        // Un formulario por envio, cada uno con su token, como lo haria el navegador.
        $nuevoToken = function (string $query): array {
            $formulario = $this->get($query)['cuerpo'];
            $envio = self::campoOculto($formulario, EnvioUnico::CAMPO);
            $this->olvidarToken($envio);

            return [self::campoOculto($formulario, 'csrf_token'), $envio];
        };
        $csrfBoleta = self::campoOculto($this->get("page=boleta-editar&id={$boletaId}")['cuerpo'], 'csrf_token');
        $csrfPago = self::campoOculto($this->get("page=pago-editar&id={$pagoId}")['cuerpo'], 'csrf_token');

        foreach (['10.005', '1.500'] as $monto) {
            [$csrf, $envio] = $nuevoToken('page=boleta-nueva');
            $altaDeBoleta = $this->post('page=boleta-nueva', [
                'csrf_token' => $csrf, EnvioUnico::CAMPO => $envio, 'cliente_id' => self::CLIENTE,
                'concepto' => $concepto, 'monto' => $monto, 'fecha_emision' => '2020-03-01', 'fecha_vencimiento' => '2020-04-01',
            ]);
            $this->assertStatus(200, $altaDeBoleta, "alta de boleta con «{$monto}»");
            self::assertStringContainsString($mensaje, $altaDeBoleta['cuerpo'], "alta de boleta con «{$monto}»");

            $edicionDeBoleta = $this->post("page=boleta-editar&id={$boletaId}", [
                'csrf_token' => $csrfBoleta, 'concepto' => 'Boleta editada', 'monto' => $monto,
                'fecha_emision' => '2020-01-01', 'fecha_vencimiento' => '2020-02-01',
            ]);
            $this->assertStatus(200, $edicionDeBoleta, "edicion de boleta con «{$monto}»");
            self::assertStringContainsString($mensaje, $edicionDeBoleta['cuerpo'], "edicion de boleta con «{$monto}»");

            [$csrf, $envio] = $nuevoToken('page=pago-nuevo&cliente_id=' . self::CLIENTE);
            $altaDePago = $this->post('page=pago-nuevo&cliente_id=' . self::CLIENTE, [
                'csrf_token' => $csrf, EnvioUnico::CAMPO => $envio, 'cliente_id' => self::CLIENTE,
                'boleta_id' => $boletaId, 'monto' => $monto, 'fecha_pago' => '2020-01-20', 'metodo' => 'tarjeta',
            ]);
            $this->assertStatus(200, $altaDePago, "alta de pago con «{$monto}»");
            self::assertStringContainsString($mensaje, $altaDePago['cuerpo'], "alta de pago con «{$monto}»");

            $edicionDePago = $this->post("page=pago-editar&id={$pagoId}", [
                'csrf_token' => $csrfPago, 'monto' => $monto, 'fecha_pago' => '2020-01-15', 'metodo' => 'tarjeta',
            ]);
            $this->assertStatus(200, $edicionDePago, "edicion de pago con «{$monto}»");
            self::assertStringContainsString($mensaje, $edicionDePago['cuerpo'], "edicion de pago con «{$monto}»");
        }

        self::assertSame(0, self::contar('SELECT COUNT(*) FROM boletas WHERE concepto = :c', [':c' => $concepto]), 'no se creo ninguna boleta');
        self::assertSame(1, self::contar('SELECT COUNT(*) FROM pagos WHERE boleta_id = :id', [':id' => $boletaId]), 'no se creo ningun pago');
        self::assertSame(1000.0, self::montoDeLaBoleta($boletaId), 'la boleta quedo como estaba');
        self::assertSame(100.0, self::montoDelPago($pagoId), 'el pago quedo como estaba');
    }

    /**
     * Regresion: tras un error de validacion, "Nuevo pago" devolvia el formulario
     * vacio y la boleta elegida volvia a "Anticipo": quien corregia solo el
     * monto y reenviaba registraba el pago sin boleta, sin ningun aviso.
     */
    public function testUnErrorEnNuevoPagoConservaLoQueElUsuarioElegio(): void
    {
        $boletaId = $this->boletaDePrueba();
        $formulario = $this->get('page=pago-nuevo&cliente_id=' . self::CLIENTE)['cuerpo'];

        $respuesta = $this->post('page=pago-nuevo&cliente_id=' . self::CLIENTE, [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            EnvioUnico::CAMPO => self::campoOculto($formulario, EnvioUnico::CAMPO),
            'cliente_id' => self::CLIENTE,
            'boleta_id' => $boletaId,
            'monto' => '999999.00',
            'fecha_pago' => '2020-03-05',
            'metodo' => 'tarjeta',
        ]);

        $this->assertStatus(200, $respuesta);
        $cuerpo = $respuesta['cuerpo'];
        self::assertStringContainsString('El monto supera el saldo pendiente de la boleta.', $cuerpo);
        self::assertMatchesRegularExpression('/<option value="' . $boletaId . '"\s+selected/', $cuerpo, 'la boleta elegida sigue elegida');
        self::assertMatchesRegularExpression('/name="monto"[^>]*value="999999.00"/', $cuerpo);
        self::assertMatchesRegularExpression('/name="fecha_pago"[^>]*value="2020-03-05"/', $cuerpo);
        self::assertMatchesRegularExpression('/<option value="tarjeta"\s+selected/', $cuerpo);
        self::assertSame(0, self::contar('SELECT COUNT(*) FROM pagos WHERE boleta_id = :id', [':id' => $boletaId]));
    }

    /**
     * Los montos se comparan en centavos enteros, sin margen: pagar justo el
     * saldo pasa, y pasarse por un centavo se rechaza (antes se cobraba y la
     * boleta quedaba con saldo negativo).
     */
    public function testUnPagoSeAceptaPorElSaldoExactoYSeRechazaPorUnCentavoDeMas(): void
    {
        $boletaId = $this->boletaDePrueba(); // 1000.00
        $csrf = self::campoOculto($this->get('page=pago-nuevo&cliente_id=' . self::CLIENTE)['cuerpo'], 'csrf_token');
        $pagar = function (string $monto) use ($boletaId, $csrf): array {
            // Un formulario por envio, cada uno con su token, como lo haria el navegador.
            $token = self::campoOculto($this->get('page=pago-nuevo&cliente_id=' . self::CLIENTE)['cuerpo'], EnvioUnico::CAMPO);
            $this->olvidarToken($token);

            return $this->post('page=pago-nuevo&cliente_id=' . self::CLIENTE, [
                'csrf_token' => $csrf, EnvioUnico::CAMPO => $token, 'cliente_id' => self::CLIENTE,
                'boleta_id' => $boletaId, 'monto' => $monto, 'fecha_pago' => '2020-01-20', 'metodo' => 'tarjeta',
            ]);
        };

        $deMas = $pagar('1000.01');
        $this->assertStatus(200, $deMas);
        self::assertStringContainsString('El monto supera el saldo pendiente de la boleta.', $deMas['cuerpo']);
        self::assertSame(0, self::contar('SELECT COUNT(*) FROM pagos WHERE boleta_id = :id', [':id' => $boletaId]));

        $this->assertStatus(302, $pagar('1000.00'));
        self::assertSame(1, self::contar('SELECT COUNT(*) FROM pagos WHERE boleta_id = :id', [':id' => $boletaId]));
        $boleta = (new BoletaRepository())->porId($boletaId);
        self::assertNotNull($boleta);
        self::assertSame(0.0, $boleta['saldo'], 'la boleta quedo saldada, sin un centavo de sobra ni de menos');
    }

    public function testEditarUnPagoSeAceptaPorElTotalDisponibleYSeRechazaPorUnCentavoDeMas(): void
    {
        $boletaId = $this->boletaDePrueba(); // 1000.00
        $pagoId = $this->pagoDePrueba($boletaId); // 100.00: la boleta queda con 900.00 de saldo, o sea 1000.00 disponibles para este pago
        $csrf = self::campoOculto($this->get("page=pago-editar&id={$pagoId}")['cuerpo'], 'csrf_token');
        $editar = fn (string $monto): array => $this->post("page=pago-editar&id={$pagoId}", [
            'csrf_token' => $csrf, 'monto' => $monto, 'fecha_pago' => '2020-01-15', 'metodo' => 'tarjeta',
        ]);

        $deMas = $editar('1000.01');
        $this->assertStatus(200, $deMas);
        self::assertStringContainsString('El monto supera el saldo pendiente de la boleta.', $deMas['cuerpo']);
        self::assertSame(100.0, self::montoDelPago($pagoId), 'el pago quedo como estaba');

        $this->assertStatus(302, $editar('1000.00'));
        self::assertSame(1000.0, self::montoDelPago($pagoId));
    }

    /** Editar el monto de una boleta tampoco puede dejarlo ni un centavo por debajo de lo ya cobrado. */
    public function testEditarElMontoDeUnaBoletaNoPuedeBajarDeLoCobradoNiPorUnCentavo(): void
    {
        $boletaId = $this->boletaDePrueba(); // 1000.00
        $this->pagoDePrueba($boletaId); // 100.00 cobrados
        $csrf = self::campoOculto($this->get("page=boleta-editar&id={$boletaId}")['cuerpo'], 'csrf_token');
        $editar = fn (string $monto): array => $this->post("page=boleta-editar&id={$boletaId}", [
            'csrf_token' => $csrf, 'concepto' => 'Boleta editada', 'monto' => $monto,
            'fecha_emision' => '2020-01-01', 'fecha_vencimiento' => '2020-02-01',
        ]);

        $deMenos = $editar('99.99');
        $this->assertStatus(200, $deMenos);
        self::assertStringContainsString('El monto no puede ser menor a lo ya cobrado', $deMenos['cuerpo']);
        self::assertSame(1000.0, self::montoDeLaBoleta($boletaId), 'la boleta quedo como estaba');

        $this->assertStatus(302, $editar('100.00'));
        self::assertSame(100.0, self::montoDeLaBoleta($boletaId));
        $boleta = (new BoletaRepository())->porId($boletaId);
        self::assertNotNull($boleta);
        self::assertSame(0.0, $boleta['saldo']);
    }

    /**
     * Regresion: "Nuevo cliente" repoblaba los campos de texto y el pais, pero
     * genero y segmento volvian a la primera opcion: corregir solo la ciudad y
     * reenviar guardaba al cliente con un genero y un segmento que no eligio.
     */
    public function testUnErrorEnNuevoClienteConservaGeneroYSegmento(): void
    {
        $formulario = $this->get('page=cliente-nuevo')['cuerpo'];

        $respuesta = $this->post('page=cliente-nuevo', [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            EnvioUnico::CAMPO => self::campoOculto($formulario, EnvioUnico::CAMPO),
            'nombre' => 'Cliente con error',
            'email' => 'cliente-error-' . uniqid() . '@example.com',
            'pais_codigo' => 'AR',
            'ciudad' => '',
            'idioma' => 'Espanol',
            'genero' => 'Masculino',
            'fecha_nacimiento' => '1990-05-05',
            'sin_restricciones' => '1',
            'segmento' => 'enterprise',
        ]);

        $this->assertStatus(200, $respuesta);
        self::assertStringContainsString('Completá todos los campos obligatorios.', $respuesta['cuerpo']);
        self::assertMatchesRegularExpression('/<option value="Masculino"\s+selected/', $respuesta['cuerpo']);
        self::assertMatchesRegularExpression('/<option value="enterprise"\s+selected/', $respuesta['cuerpo']);
    }

    /**
     * Regresion: el metodo de pago solo lo restringia el <select> del navegador.
     * Un POST con "bitcoin" se guardaba y aparecia como una barra mas en Pagos.
     */
    public function testNuevoPagoRechazaUnMetodoFueraDeLaLista(): void
    {
        $formulario = $this->get('page=pago-nuevo&cliente_id=' . self::CLIENTE)['cuerpo'];
        $token = self::campoOculto($formulario, EnvioUnico::CAMPO);
        $this->olvidarToken($token);
        // Si la validacion faltara, el pago queda commiteado: se borra igual.
        $this->alTerminar(static function (): void {
            $db = Database::connection();
            $db->exec("DELETE FROM auditoria WHERE entidad = 'pago' AND entidad_id IN (SELECT id FROM pagos WHERE metodo = 'bitcoin')");
            $db->exec("DELETE FROM pagos WHERE metodo = 'bitcoin'");
        });

        $respuesta = $this->post('page=pago-nuevo&cliente_id=' . self::CLIENTE, [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            EnvioUnico::CAMPO => $token,
            'cliente_id' => self::CLIENTE,
            'boleta_id' => '',
            'monto' => '12.34',
            'fecha_pago' => '2020-04-01',
            'metodo' => 'bitcoin',
        ]);

        $this->assertStatus(200, $respuesta);
        self::assertStringContainsString('Elegí un método de pago válido.', $respuesta['cuerpo']);
        self::assertSame(0, self::contar("SELECT COUNT(*) FROM pagos WHERE metodo = 'bitcoin'", []));
    }

    public function testEditarPagoRechazaUnMetodoFueraDeLaLista(): void
    {
        $pagoId = $this->pagoDePrueba($this->boletaDePrueba());
        $formulario = $this->get("page=pago-editar&id={$pagoId}")['cuerpo'];

        $respuesta = $this->post("page=pago-editar&id={$pagoId}", [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            'monto' => '100.00',
            'fecha_pago' => '2020-01-15',
            'metodo' => 'bitcoin',
        ]);

        $this->assertStatus(200, $respuesta);
        self::assertStringContainsString('Elegí un método de pago válido.', $respuesta['cuerpo']);
        $pago = (new PagoRepository())->porId($pagoId);
        self::assertNotNull($pago);
        self::assertSame('tarjeta', $pago['metodo'], 'el pago quedo como estaba');
    }

    /** Regresion: genero y segmento solo los restringia el <select>; un POST con "Alienigena" o "vip" se guardaba. */
    public function testNuevoClienteRechazaGeneroYSegmentoFueraDeLaLista(): void
    {
        $formulario = $this->get('page=cliente-nuevo')['cuerpo'];
        $email = 'cliente-lista-' . uniqid() . '@example.com';
        $this->alTerminar(static function () use ($email): void {
            $db = Database::connection();
            $db->prepare("DELETE FROM auditoria WHERE entidad = 'cliente' AND entidad_id IN (SELECT id FROM clientes WHERE email = :e)")->execute([':e' => $email]);
            $db->prepare('DELETE FROM clientes WHERE email = :e')->execute([':e' => $email]);
        });
        $datos = [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            EnvioUnico::CAMPO => self::campoOculto($formulario, EnvioUnico::CAMPO),
            'nombre' => 'Cliente fuera de lista',
            'email' => $email,
            'pais_codigo' => 'AR',
            'ciudad' => 'Rosario',
            'idioma' => 'Espanol',
            'genero' => 'Alienigena',
            'fecha_nacimiento' => '1990-05-05',
            'sin_restricciones' => '1',
            'segmento' => 'general',
        ];
        $this->olvidarToken($datos[EnvioUnico::CAMPO]);

        $generoMalo = $this->post('page=cliente-nuevo', $datos);
        $this->assertStatus(200, $generoMalo);
        self::assertStringContainsString('Elegí un género válido.', $generoMalo['cuerpo']);

        // "0" es falso en PHP: tampoco puede colarse como "no eligio" y quedar con el valor por defecto.
        $generoCero = $this->post('page=cliente-nuevo', ['genero' => '0'] + $datos);
        $this->assertStatus(200, $generoCero);
        self::assertStringContainsString('Elegí un género válido.', $generoCero['cuerpo']);

        $segmentoMalo = $this->post('page=cliente-nuevo', ['genero' => 'Masculino', 'segmento' => 'vip'] + $datos);
        $this->assertStatus(200, $segmentoMalo);
        self::assertStringContainsString('Elegí un segmento válido.', $segmentoMalo['cuerpo']);

        self::assertSame(0, self::contar('SELECT COUNT(*) FROM clientes WHERE email = :e', [':e' => $email]));
    }

    /**
     * Regresion: el alta aceptaba cualquier fecha de nacimiento real, futura
     * incluida, y la segmentacion por edad la contaba como "18-24". Tampoco se
     * admiten menores de edad (MayoriaDeEdad). Futuro es "+2 dias" y menor es
     * "17 anios", no "manana" ni "18 anios menos un dia", para no depender de la
     * zona horaria de quien corre el test frente a la de la app: el borde exacto
     * lo prueban MayoriaDeEdadTest y ClientesMayoresDeEdadTest.
     */
    public function testNuevoClienteRechazaUnNacimientoFuturoYAUnMenorDeEdad(): void
    {
        $formulario = $this->get('page=cliente-nuevo')['cuerpo'];
        $email = 'cliente-nacimiento-' . uniqid() . '@example.com';
        $this->alTerminar(static function () use ($email): void {
            $db = Database::connection();
            $db->prepare("DELETE FROM auditoria WHERE entidad = 'cliente' AND entidad_id IN (SELECT id FROM clientes WHERE email = :e)")->execute([':e' => $email]);
            $db->prepare('DELETE FROM clientes WHERE email = :e')->execute([':e' => $email]);
        });
        $datos = [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            EnvioUnico::CAMPO => self::campoOculto($formulario, EnvioUnico::CAMPO),
            'nombre' => 'Cliente con nacimiento raro',
            'email' => $email,
            'pais_codigo' => 'AR',
            'ciudad' => 'Rosario',
            'idioma' => 'Espanol',
            'genero' => 'No especifica',
            'fecha_nacimiento' => date('Y-m-d', strtotime('+2 days')),
            'sin_restricciones' => '1',
            'segmento' => 'general',
        ];
        $this->olvidarToken($datos[EnvioUnico::CAMPO]);

        $futuro = $this->post('page=cliente-nuevo', $datos);
        $this->assertStatus(200, $futuro);
        self::assertStringContainsString('La fecha de nacimiento no puede ser posterior a hoy.', $futuro['cuerpo']);
        self::assertSame(0, self::contar('SELECT COUNT(*) FROM clientes WHERE email = :e', [':e' => $email]));

        $menor = $this->post('page=cliente-nuevo', ['fecha_nacimiento' => date('Y-m-d', strtotime('-17 years'))] + $datos);
        $this->assertStatus(200, $menor);
        self::assertStringContainsString('Solo se admiten clientes mayores de edad (18 años cumplidos).', $menor['cuerpo']);
        self::assertSame(0, self::contar('SELECT COUNT(*) FROM clientes WHERE email = :e', [':e' => $email]));

        $mayor = $this->post('page=cliente-nuevo', ['fecha_nacimiento' => date('Y-m-d', strtotime('-19 years'))] + $datos);
        $this->assertStatus(302, $mayor);
        self::assertSame(1, self::contar('SELECT COUNT(*) FROM clientes WHERE email = :e', [':e' => $email]));
    }

    /**
     * La edad de mayoria es la del pais del cliente (migracion 010): la misma fecha
     * de nacimiento entra en Argentina (18) y no en Tailandia (20), y el rechazo
     * dice cual es la edad y de que pais. Con un pais que no existe, el error es
     * el del pais aunque la fecha sea de un menor. 19 y 21 anios, no "justo la edad", para no
     * depender de la zona horaria (el borde exacto: ClientesMayoresDeEdadTest).
     */
    public function testNuevoClienteExigeLaEdadDelPaisElegido(): void
    {
        $formulario = $this->get('page=cliente-nuevo')['cuerpo'];
        $email = 'cliente-por-pais-' . uniqid() . '@example.com';
        $this->alTerminar(static function () use ($email): void {
            $db = Database::connection();
            $db->prepare("DELETE FROM auditoria WHERE entidad = 'cliente' AND entidad_id IN (SELECT id FROM clientes WHERE email = :e)")->execute([':e' => $email]);
            $db->prepare('DELETE FROM clientes WHERE email = :e')->execute([':e' => $email]);
        });
        $datos = [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            EnvioUnico::CAMPO => self::campoOculto($formulario, EnvioUnico::CAMPO),
            'nombre' => 'Cliente de otro pais',
            'email' => $email,
            'pais_codigo' => 'TH',
            'ciudad' => 'Bangkok',
            'idioma' => 'Ingles',
            'genero' => 'No especifica',
            'fecha_nacimiento' => date('Y-m-d', strtotime('-19 years')),
            'sin_restricciones' => '1',
            'segmento' => 'general',
        ];
        $this->olvidarToken($datos[EnvioUnico::CAMPO]);

        $tailandia = $this->post('page=cliente-nuevo', $datos);
        $this->assertStatus(200, $tailandia);
        self::assertStringContainsString('Solo se admiten clientes mayores de edad (en Tailandia, 20 años cumplidos).', $tailandia['cuerpo']);
        self::assertSame(0, self::contar('SELECT COUNT(*) FROM clientes WHERE email = :e', [':e' => $email]));

        $sinPais = $this->post('page=cliente-nuevo', ['pais_codigo' => 'ZZ', 'fecha_nacimiento' => date('Y-m-d', strtotime('-10 years'))] + $datos);
        $this->assertStatus(200, $sinPais);
        self::assertStringContainsString('Elegí un país válido.', $sinPais['cuerpo']);

        $argentina = $this->post('page=cliente-nuevo', ['pais_codigo' => 'AR', 'ciudad' => 'Rosario'] + $datos);
        $this->assertStatus(302, $argentina);
        self::assertSame(1, self::contar('SELECT COUNT(*) FROM clientes WHERE email = :e', [':e' => $email]));
    }

    /**
     * La empresa no atiende a personas privadas de libertad ni interdictas, y la app no
     * tiene ese dato: lo que hace es exigir que quien da el alta lo confirme (sin la casilla
     * no hay cliente) y dejarlo escrito en la auditoria.
     */
    public function testNuevoClienteExigeConfirmarQueNoEstaPrivadoDeLibertadNiInterdicto(): void
    {
        $formulario = $this->get('page=cliente-nuevo')['cuerpo'];
        self::assertMatchesRegularExpression('/<input type="checkbox" name="sin_restricciones"[^>]*\srequired/', $formulario, 'el navegador tambien la exige');
        self::assertStringContainsString('no está privada de libertad ni declarada interdicta', $formulario);

        $email = 'cliente-sin-restricciones-' . uniqid() . '@example.com';
        $this->alTerminar(static function () use ($email): void {
            $db = Database::connection();
            $db->prepare("DELETE FROM auditoria WHERE entidad = 'cliente' AND entidad_id IN (SELECT id FROM clientes WHERE email = :e)")->execute([':e' => $email]);
            $db->prepare('DELETE FROM clientes WHERE email = :e')->execute([':e' => $email]);
        });
        $datos = [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            EnvioUnico::CAMPO => self::campoOculto($formulario, EnvioUnico::CAMPO),
            'nombre' => 'Cliente con declaracion',
            'email' => $email,
            'pais_codigo' => 'AR',
            'ciudad' => 'Rosario',
            'idioma' => 'Espanol',
            'genero' => 'No especifica',
            'fecha_nacimiento' => '1990-05-05',
            'segmento' => 'general',
        ];
        $this->olvidarToken($datos[EnvioUnico::CAMPO]);

        $sin = $this->post('page=cliente-nuevo', $datos);
        $this->assertStatus(200, $sin);
        self::assertStringContainsString('Confirmá que la persona no está privada de libertad ni interdicta.', $sin['cuerpo']);
        self::assertSame(0, self::contar('SELECT COUNT(*) FROM clientes WHERE email = :e', [':e' => $email]));

        // Cualquier otro valor tampoco cuenta como confirmar.
        foreach (['', '0', 'on', 'si'] as $valor) {
            $otro = $this->post('page=cliente-nuevo', ['sin_restricciones' => $valor] + $datos);
            $this->assertStatus(200, $otro);
            self::assertStringContainsString('Confirmá que la persona', $otro['cuerpo'], "valor '{$valor}'");
        }
        self::assertSame(0, self::contar('SELECT COUNT(*) FROM clientes WHERE email = :e', [':e' => $email]));

        // Con un error de otro campo, la casilla marcada se conserva.
        $otroError = $this->post('page=cliente-nuevo', ['sin_restricciones' => '1', 'email' => 'no-es-un-email'] + $datos);
        $this->assertStatus(200, $otroError);
        self::assertMatchesRegularExpression('/name="sin_restricciones"[^>]*\schecked/', $otroError['cuerpo']);

        $con = $this->post('page=cliente-nuevo', ['sin_restricciones' => '1'] + $datos);
        $this->assertStatus(302, $con);
        self::assertSame(1, self::contar('SELECT COUNT(*) FROM clientes WHERE email = :e', [':e' => $email]));
        $detalle = Database::connection()->prepare(
            "SELECT a.detalle FROM auditoria a JOIN clientes c ON c.id = a.entidad_id
             WHERE a.entidad = 'cliente' AND a.accion = 'crear' AND c.email = :e"
        );
        $detalle->execute([':e' => $email]);
        self::assertStringContainsString('Se confirmó que la persona no está privada de libertad ni interdicta.', (string) $detalle->fetchColumn(), 'la auditoria deja constancia');
    }

    public function testElFormularioDeAltaAvisaLasEdadesQueNoSonLaGeneral(): void
    {
        $formulario = $this->get('page=cliente-nuevo')['cuerpo'];
        $texto = (string) preg_replace('/\s+/', ' ', strip_tags($formulario));

        self::assertStringContainsString('Según el país:', $texto);
        self::assertStringContainsString('20 años en Tailandia;', $texto);
        self::assertStringContainsString('19 años en Argelia, Canada, Corea del Sur;', $texto);
        self::assertStringContainsString('el resto, 18.', $texto);
    }

    /**
     * El selector de fecha del navegador ya no deja elegir a un menor: el tope es
     * la fecha mas reciente de un mayor de edad, no hoy. Se comprueba con un
     * margen de un anio a cada lado por la zona horaria, igual que arriba.
     */
    public function testElFormularioDeAltaTopaLaFechaDeNacimientoEnLosDieciochoAnios(): void
    {
        $formulario = $this->get('page=cliente-nuevo')['cuerpo'];

        if (preg_match('/name="fecha_nacimiento"[^>]*\smax="(\d{4}-\d{2}-\d{2})"/', $formulario, $m) !== 1) {
            self::fail('el campo de nacimiento tiene que tener un max');
        }
        self::assertLessThanOrEqual(date('Y-m-d', strtotime('-17 years')), $m[1]);
        self::assertGreaterThanOrEqual(date('Y-m-d', strtotime('-19 years')), $m[1]);
        self::assertStringContainsString('Solo se admiten clientes mayores de edad (18 años cumplidos).', $formulario, 'el formulario avisa la regla antes de enviar');
    }

    /**
     * Regresion de la ronda anterior: con la boleta anulada (y su nota de
     * credito emitida), tocar el pago descontaba la plata dos veces.
     */
    public function testElPagoDeUnaBoletaAnuladaNoSePuedeAnularNiEditar(): void
    {
        $boletaId = $this->boletaDePrueba();
        $pagoId = $this->pagoDePrueba($boletaId);
        $csrf = self::campoOculto($this->get("page=boleta-anular&id={$boletaId}")['cuerpo'], 'csrf_token');

        $this->assertStatus(302, $this->post("page=boleta-anular&id={$boletaId}", ['csrf_token' => $csrf]));
        self::assertSame(1, self::contar('SELECT COUNT(*) FROM notas_credito WHERE boleta_id = :id', [':id' => $boletaId]));

        $this->assertStatus(409, $this->get("page=pago-anular&id={$pagoId}"));
        $this->assertStatus(409, $this->post("page=pago-anular&id={$pagoId}", ['csrf_token' => $csrf]));
        $this->assertStatus(409, $this->post("page=pago-editar&id={$pagoId}", [
            'csrf_token' => $csrf, 'monto' => '50.00', 'fecha_pago' => '2020-01-15', 'metodo' => 'tarjeta',
        ]));
        $pago = (new PagoRepository())->porId($pagoId);
        self::assertNotNull($pago);
        self::assertFalse($pago['anulada'], 'el pago quedo como estaba');
    }

    /**
     * Regresion: boleta/pago/cliente tenian traduccion en la columna Acción
     * de Auditoria, pero nota_credito (agregada en una ronda posterior) se
     * quedo afuera del mapa y aparecia como el nombre crudo de la columna.
     */
    public function testLaAuditoriaTraduceNotaDeCredito(): void
    {
        $boletaId = $this->boletaDePrueba();
        $this->pagoDePrueba($boletaId);
        $csrf = self::campoOculto($this->get("page=boleta-anular&id={$boletaId}")['cuerpo'], 'csrf_token');

        $this->assertStatus(302, $this->post("page=boleta-anular&id={$boletaId}", ['csrf_token' => $csrf]));

        self::assertStringContainsString('Nota de crédito', $this->get('page=auditoria')['cuerpo']);
    }

    /**
     * Cada flujo que escribe tiene que auditar dentro de una transaccion:
     * AuditoriaRepository lo exige y, si no, el flujo daria un 500. Esto
     * recorre los que no cubren los tests de arriba y verifica que cada uno
     * deje exactamente una entrada de auditoria.
     */
    public function testCadaFlujoDeEscrituraAuditaUnaVez(): void
    {
        $boletaId = $this->boletaDePrueba();
        $pagoId = $this->pagoDePrueba($boletaId);
        $formularioCliente = $this->get('page=cliente-nuevo')['cuerpo'];
        $csrf = self::campoOculto($formularioCliente, 'csrf_token');
        $envioCliente = self::campoOculto($formularioCliente, EnvioUnico::CAMPO);
        $this->olvidarToken($envioCliente);
        $auditorias = static fn (string $entidad, int $id): int => self::contar(
            'SELECT COUNT(*) FROM auditoria WHERE entidad = :entidad AND entidad_id = :id',
            [':entidad' => $entidad, ':id' => $id]
        );

        $this->assertStatus(302, $this->post("page=boleta-editar&id={$boletaId}", [
            'csrf_token' => $csrf, 'concepto' => 'Boleta editada por HTTP', 'monto' => '900.00',
            'fecha_emision' => '2020-01-01', 'fecha_vencimiento' => '2020-02-15',
        ]), 'editar boleta');
        self::assertSame(1, $auditorias('boleta', $boletaId));

        $this->assertStatus(302, $this->post("page=pago-editar&id={$pagoId}", [
            'csrf_token' => $csrf, 'monto' => '150.00', 'fecha_pago' => '2020-01-16', 'metodo' => 'efectivo',
        ]), 'editar pago');
        self::assertSame(1, $auditorias('pago', $pagoId));

        $cliente = $this->post('page=cliente-nuevo', [
            'csrf_token' => $csrf, EnvioUnico::CAMPO => $envioCliente,
            'nombre' => 'Cliente HTTP', 'email' => 'cliente-http-' . uniqid() . '@example.com',
            'pais_codigo' => 'AR', 'ciudad' => 'Rosario', 'idioma' => 'Espanol', 'genero' => 'No especifica',
            'fecha_nacimiento' => '1990-05-05', 'segmento' => 'general',
            'sin_restricciones' => '1',
        ]);
        $this->assertStatus(302, $cliente, 'alta de cliente');
        $clienteId = self::idDeLaRedireccion($cliente, 'id');
        $this->alTerminar(static fn () => self::borrarEntidad('clientes', 'cliente', $clienteId));
        self::assertSame(1, $auditorias('cliente', $clienteId));
    }

    /**
     * Regresion: las redirecciones de las altas, ediciones y anulaciones
     * llevaban el id (?creada=ID, ?creado=ID...) pero ninguna pantalla lo
     * leia, asi que nada confirmaba que se habia hecho. Recorre cada flujo y
     * sigue la redireccion como lo haria el navegador.
     */
    public function testCadaAltaEdicionYAnulacionSeConfirmaEnLaPantallaDeDestino(): void
    {
        $seguir = fn (array $respuesta): string => $this->get(substr((string) $respuesta['location'], 1))['cuerpo'];
        $formulario = $this->get('page=boleta-nueva')['cuerpo'];
        $csrf = self::campoOculto($formulario, 'csrf_token');
        $envioBoleta = self::campoOculto($formulario, EnvioUnico::CAMPO);
        $this->olvidarToken($envioBoleta);

        // Boleta: alta, edicion y anulacion.
        $alta = $this->post('page=boleta-nueva', [
            'csrf_token' => $csrf, EnvioUnico::CAMPO => $envioBoleta, 'cliente_id' => self::CLIENTE,
            'concepto' => 'Boleta de confirmaciones ' . uniqid(), 'monto' => '500.00',
            'fecha_emision' => '2020-03-01', 'fecha_vencimiento' => '2020-04-01',
        ]);
        $this->assertStatus(302, $alta);
        $boletaId = self::idDeLaRedireccion($alta, 'creada');
        $this->alTerminar(static fn () => self::borrarBoletaConTodo($boletaId));
        self::assertStringContainsString("Boleta #{$boletaId} creada.", $seguir($alta));

        $edicion = $this->post("page=boleta-editar&id={$boletaId}", [
            'csrf_token' => $csrf, 'concepto' => 'Boleta editada', 'monto' => '450.00',
            'fecha_emision' => '2020-03-01', 'fecha_vencimiento' => '2020-04-01',
        ]);
        $this->assertStatus(302, $edicion);
        self::assertStringContainsString("Boleta #{$boletaId} actualizada.", $seguir($edicion));

        // Pago: edicion y anulacion (el alta pasa por el formulario con su token de envio, mas abajo).
        $pagoId = $this->pagoDePrueba($boletaId);
        $edicionPago = $this->post("page=pago-editar&id={$pagoId}", [
            'csrf_token' => $csrf, 'monto' => '120.00', 'fecha_pago' => '2020-03-05', 'metodo' => 'efectivo',
        ]);
        $this->assertStatus(302, $edicionPago);
        self::assertStringContainsString("Pago #{$pagoId} actualizado.", $seguir($edicionPago));

        $anulacionPago = $this->post("page=pago-anular&id={$pagoId}", ['csrf_token' => $csrf]);
        $this->assertStatus(302, $anulacionPago);
        self::assertStringContainsString("Pago #{$pagoId} anulado.", $seguir($anulacionPago));

        $anulacion = $this->post("page=boleta-anular&id={$boletaId}", ['csrf_token' => $csrf]);
        $this->assertStatus(302, $anulacion);
        self::assertStringContainsString("Boleta #{$boletaId} anulada.", $seguir($anulacion));
    }

    public function testElAltaDeUnPagoYDeUnClienteSeConfirmanEnSuPantalla(): void
    {
        $seguir = fn (array $respuesta): string => $this->get(substr((string) $respuesta['location'], 1))['cuerpo'];
        $boletaId = $this->boletaDePrueba();

        $formularioPago = $this->get('page=pago-nuevo&cliente_id=' . self::CLIENTE)['cuerpo'];
        $envioPago = self::campoOculto($formularioPago, EnvioUnico::CAMPO);
        $this->olvidarToken($envioPago);
        $pago = $this->post('page=pago-nuevo&cliente_id=' . self::CLIENTE, [
            'csrf_token' => self::campoOculto($formularioPago, 'csrf_token'), EnvioUnico::CAMPO => $envioPago,
            'cliente_id' => self::CLIENTE, 'boleta_id' => $boletaId, 'monto' => '100.00',
            'fecha_pago' => '2020-01-20', 'metodo' => 'tarjeta',
        ]);
        $this->assertStatus(302, $pago);
        $pagoId = self::idDeLaRedireccion($pago, 'creado');
        self::assertStringContainsString("Pago #{$pagoId} registrado.", $seguir($pago));

        $formularioCliente = $this->get('page=cliente-nuevo')['cuerpo'];
        $envioCliente = self::campoOculto($formularioCliente, EnvioUnico::CAMPO);
        $this->olvidarToken($envioCliente);
        $cliente = $this->post('page=cliente-nuevo', [
            'csrf_token' => self::campoOculto($formularioCliente, 'csrf_token'), EnvioUnico::CAMPO => $envioCliente,
            'nombre' => 'Cliente confirmado', 'email' => 'cliente-confirmado-' . uniqid() . '@example.com',
            'pais_codigo' => 'AR', 'ciudad' => 'Rosario', 'idioma' => 'Espanol', 'genero' => 'No especifica',
            'fecha_nacimiento' => '1990-05-05', 'segmento' => 'general',
            'sin_restricciones' => '1',
        ]);
        $this->assertStatus(302, $cliente);
        $clienteId = self::idDeLaRedireccion($cliente, 'id');
        $this->alTerminar(static fn () => self::borrarEntidad('clientes', 'cliente', $clienteId));
        self::assertStringContainsString('Cliente creado.', $seguir($cliente));
    }

    /**
     * Yen: no existe «medio yen». El alta y la edicion de una boleta de un cliente de Japon rechazan
     * los centavos y aceptan los enteros; el mensaje dice la moneda.
     */
    public function testUnaBoletaEnYenesSoloAdmiteMontosEnteros(): void
    {
        $formularioCliente = $this->get('page=cliente-nuevo')['cuerpo'];
        $envioCliente = self::campoOculto($formularioCliente, EnvioUnico::CAMPO);
        $this->olvidarToken($envioCliente);
        $cliente = $this->post('page=cliente-nuevo', [
            'csrf_token' => self::campoOculto($formularioCliente, 'csrf_token'), EnvioUnico::CAMPO => $envioCliente,
            'nombre' => 'Cliente de Tokio', 'email' => 'cliente-tokio-' . uniqid() . '@example.com',
            'pais_codigo' => 'JP', 'ciudad' => 'Tokio', 'idioma' => 'Japones', 'genero' => 'No especifica',
            'fecha_nacimiento' => '1990-05-05', 'segmento' => 'general',
            'sin_restricciones' => '1',
        ]);
        $this->assertStatus(302, $cliente, 'alta del cliente de Japon');
        $clienteId = self::idDeLaRedireccion($cliente, 'id');
        $this->alTerminar(static fn () => self::borrarEntidad('clientes', 'cliente', $clienteId));
        // Corre antes que la de arriba (en orden inverso) y borra lo que el test haya dejado, aunque falle a mitad: un cliente con boletas no se puede borrar.
        $this->alTerminar(static function () use ($clienteId): void {
            $boletas = Database::connection()->prepare('SELECT id FROM boletas WHERE cliente_id = :id');
            $boletas->execute([':id' => $clienteId]);
            foreach ($boletas->fetchAll(\PDO::FETCH_COLUMN) as $id) {
                self::borrarBoletaConTodo((int) $id);
            }
        });
        $datosDeLaBoleta = function (string $monto) use ($clienteId): array {
            $formulario = $this->get('page=boleta-nueva')['cuerpo'];
            $envio = self::campoOculto($formulario, EnvioUnico::CAMPO);
            $this->olvidarToken($envio);

            return [
                'csrf_token' => self::campoOculto($formulario, 'csrf_token'), EnvioUnico::CAMPO => $envio, 'cliente_id' => $clienteId,
                'concepto' => 'Cuota en yenes', 'monto' => $monto, 'fecha_emision' => '2020-03-01', 'fecha_vencimiento' => '2020-04-01',
            ];
        };
        $mensaje = 'En JPY los montos van sin decimales.';

        $conCentavos = $this->post('page=boleta-nueva', $datosDeLaBoleta('1500.50'));
        $this->assertStatus(200, $conCentavos, 'una boleta en yenes con centavos');
        self::assertStringContainsString($mensaje, $conCentavos['cuerpo']);
        self::assertSame(0, self::contar('SELECT COUNT(*) FROM boletas WHERE cliente_id = :id', [':id' => $clienteId]));

        $entera = $this->post('page=boleta-nueva', $datosDeLaBoleta('1500'));
        $this->assertStatus(302, $entera, 'una boleta en yenes entera');
        $boletaId = self::idDeLaRedireccion($entera, 'creada');
        self::assertSame(1500.0, self::montoDeLaBoleta($boletaId));

        $edicion = static fn (string $monto): array => [
            'csrf_token' => '', 'concepto' => 'Cuota en yenes', 'monto' => $monto, 'fecha_emision' => '2020-03-01', 'fecha_vencimiento' => '2020-04-01',
        ];
        $csrf = self::campoOculto($this->get("page=boleta-editar&id={$boletaId}")['cuerpo'], 'csrf_token');
        $editadaConCentavos = $this->post("page=boleta-editar&id={$boletaId}", ['csrf_token' => $csrf] + $edicion('1600.25'));
        $this->assertStatus(200, $editadaConCentavos, 'editar una boleta en yenes con centavos');
        self::assertStringContainsString($mensaje, $editadaConCentavos['cuerpo']);
        self::assertSame(1500.0, self::montoDeLaBoleta($boletaId));

        $this->assertStatus(302, $this->post("page=boleta-editar&id={$boletaId}", ['csrf_token' => $csrf] + $edicion('1600')), 'editar una boleta en yenes con un entero');
        self::assertSame(1600.0, self::montoDeLaBoleta($boletaId));
    }

    /**
     * Dinar kuwaiti: tres decimales (el fils). El alta y la edicion de una boleta de un cliente de Kuwait aceptan
     * milesimas, y una cifra con cuatro decimales se redondea a la milesima.
     */
    public function testUnaBoletaEnDinaresKuwaitiesAceptaMilesimas(): void
    {
        $formularioCliente = $this->get('page=cliente-nuevo')['cuerpo'];
        $envioCliente = self::campoOculto($formularioCliente, EnvioUnico::CAMPO);
        $this->olvidarToken($envioCliente);
        $cliente = $this->post('page=cliente-nuevo', [
            'csrf_token' => self::campoOculto($formularioCliente, 'csrf_token'), EnvioUnico::CAMPO => $envioCliente,
            'nombre' => 'Cliente de Kuwait', 'email' => 'cliente-kuwait-' . uniqid() . '@example.com',
            'pais_codigo' => 'KW', 'ciudad' => 'Kuwait', 'idioma' => 'Ingles', 'genero' => 'No especifica',
            'fecha_nacimiento' => '1985-05-05', 'segmento' => 'general',
            'sin_restricciones' => '1',
        ]);
        $this->assertStatus(302, $cliente, 'alta del cliente de Kuwait');
        $clienteId = self::idDeLaRedireccion($cliente, 'id');
        $this->alTerminar(static fn () => self::borrarEntidad('clientes', 'cliente', $clienteId));
        $this->alTerminar(static function () use ($clienteId): void {
            $boletas = Database::connection()->prepare('SELECT id FROM boletas WHERE cliente_id = :id');
            $boletas->execute([':id' => $clienteId]);
            foreach ($boletas->fetchAll(\PDO::FETCH_COLUMN) as $id) {
                self::borrarBoletaConTodo((int) $id);
            }
        });
        $datosDeLaBoleta = function (string $monto) use ($clienteId): array {
            $formulario = $this->get('page=boleta-nueva')['cuerpo'];
            $envio = self::campoOculto($formulario, EnvioUnico::CAMPO);
            $this->olvidarToken($envio);

            return [
                'csrf_token' => self::campoOculto($formulario, 'csrf_token'), EnvioUnico::CAMPO => $envio, 'cliente_id' => $clienteId,
                'concepto' => 'Cuota en dinares', 'monto' => $monto, 'fecha_emision' => '2020-03-01', 'fecha_vencimiento' => '2020-04-01',
            ];
        };

        $alta = $this->post('page=boleta-nueva', $datosDeLaBoleta('1.505'));
        $this->assertStatus(302, $alta, 'una boleta en dinares con milesimas');
        $boletaId = self::idDeLaRedireccion($alta, 'creada');
        self::assertSame(1.505, self::montoDeLaBoleta($boletaId));

        $conCuatro = $this->post('page=boleta-nueva', $datosDeLaBoleta('2.0004'));
        $this->assertStatus(302, $conCuatro, 'cuatro decimales se redondean a la milesima');
        self::assertSame(2.0, self::montoDeLaBoleta(self::idDeLaRedireccion($conCuatro, 'creada')));

        $csrf = self::campoOculto($this->get("page=boleta-editar&id={$boletaId}")['cuerpo'], 'csrf_token');
        $editada = $this->post("page=boleta-editar&id={$boletaId}", [
            'csrf_token' => $csrf, 'concepto' => 'Cuota en dinares', 'monto' => '1.250', 'fecha_emision' => '2020-03-01', 'fecha_vencimiento' => '2020-04-01',
        ]);
        $this->assertStatus(302, $editada, 'editar una boleta en dinares');
        self::assertSame(1.25, self::montoDeLaBoleta($boletaId));
    }

    public function testUnaPantallaSinRedireccionNoMuestraConfirmaciones(): void
    {
        foreach (['page=cobros', 'page=pagos', 'page=cliente&id=' . self::CLIENTE] as $query) {
            self::assertStringNotContainsString('class="aviso', $this->get($query)['cuerpo'], $query);
        }
    }

    /**
     * Regresion: con mas clientes que el limite del desplegable, "Nueva boleta"
     * y "Nuevo pago" mostraban solo los primeros sin decirlo. Ahora lo avisan,
     * y el cliente de ?cliente_id= aparece elegido aunque quede fuera.
     */
    public function testElSelectorDeClientesAvisaCuandoNoMuestraATodos(): void
    {
        $db = Database::connection();
        $this->alTerminar(static fn () => $db->exec("DELETE FROM clientes WHERE email LIKE 'zzzz-selector-http-%@example.com'"));
        $db->prepare(
            "INSERT INTO clientes (nombre, email, segmento, fecha_alta, pais_codigo, ciudad, idioma, genero, rango_de_edad)
             SELECT 'ZZZZ Selector ' || lpad(g::text, 4, '0'), 'zzzz-selector-http-' || g || '@example.com', 'general',
                    CURRENT_DATE, 'AR', 'Rosario', 'Espanol', 'No especifica', '35-44'
             FROM generate_series(1, :cuantos) g"
        )->execute([':cuantos' => ClienteRepository::LIMITE_SELECTOR + 1]);
        $ultimo = self::contar("SELECT id FROM clientes WHERE nombre = 'ZZZZ Selector 0501'", []);

        $aviso = 'Se muestran los primeros ' . ClienteRepository::LIMITE_SELECTOR . ' clientes por nombre.';
        self::assertStringContainsString($aviso, $this->get('page=boleta-nueva')['cuerpo']);
        self::assertStringContainsString($aviso, $this->get('page=pago-nuevo')['cuerpo']);

        $conElegido = $this->get("page=boleta-nueva&cliente_id={$ultimo}")['cuerpo'];
        self::assertMatchesRegularExpression('/<option value="' . $ultimo . '"\s+selected/', $conElegido, 'el elegido se ve aunque el limite lo deje afuera');
        self::assertDoesNotMatchRegularExpression('/<option value="' . $ultimo . '"[\s>]/', $this->get('page=boleta-nueva')['cuerpo'], 'sin elegirlo, queda afuera');
    }

    /** Un cliente de prueba valido para el formulario, con su token de envio ya olvidado al terminar. */
    private function datosDeClienteNuevo(string $email): array
    {
        $formulario = $this->get('page=cliente-nuevo')['cuerpo'];
        $this->olvidarToken(self::campoOculto($formulario, EnvioUnico::CAMPO));
        $this->alTerminar(static function () use ($email): void {
            $db = Database::connection();
            $db->prepare("DELETE FROM auditoria WHERE entidad = 'cliente' AND entidad_id IN (SELECT id FROM clientes WHERE email = :e)")->execute([':e' => $email]);
            $db->prepare('DELETE FROM clientes WHERE email = :e')->execute([':e' => $email]);
        });

        return [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            EnvioUnico::CAMPO => self::campoOculto($formulario, EnvioUnico::CAMPO),
            'nombre' => 'Cliente con validaciones',
            'email' => $email,
            'pais_codigo' => 'AR',
            'ciudad' => 'Rosario',
            'idioma' => 'Espanol',
            'genero' => 'No especifica',
            'fecha_nacimiento' => '1990-05-05',
            'sin_restricciones' => '1',
            'segmento' => 'general',
        ];
    }

    /**
     * Regresion: un pais que no existe llegaba hasta la base y volvia como "No
     * se pudo crear el cliente."; el email solo lo revisaba el navegador; y un
     * nombre o una ciudad de 100.000 caracteres se guardaban sin queja.
     */
    public function testNuevoClienteValidaPaisEmailYLargosDeLosTextos(): void
    {
        $email = 'cliente-validaciones-' . uniqid() . '@example.com';
        $datos = $this->datosDeClienteNuevo($email);
        // Si una validacion se rompiera, el caso del email sin formato guardaria un cliente con ese email: que no quede.
        $this->alTerminar(static fn () => Database::connection()->exec("DELETE FROM clientes WHERE email = 'no-es-un-email'"));

        $casos = [
            'pais que no existe' => [['pais_codigo' => 'ZZ'], 'Elegí un país válido.'],
            'pais demasiado largo' => [['pais_codigo' => 'ZZZZ'], 'Elegí un país válido.'],
            'email sin formato' => [['email' => 'no-es-un-email'], 'El email no es válido.'],
            'nombre larguisimo' => [['nombre' => str_repeat('N', 121)], 'El nombre no puede superar los 120 caracteres.'],
            'ciudad larguisima' => [['ciudad' => str_repeat('C', 101)], 'La ciudad no puede superar los 100 caracteres.'],
            'idioma larguisimo' => [['idioma' => str_repeat('I', 41)], 'El idioma no puede superar los 40 caracteres.'],
        ];
        foreach ($casos as $nombre => [$cambio, $mensaje]) {
            $respuesta = $this->post('page=cliente-nuevo', $cambio + $datos);

            $this->assertStatus(200, $respuesta, $nombre);
            self::assertStringContainsString($mensaje, $respuesta['cuerpo'], $nombre);
        }
        self::assertSame(0, self::contar('SELECT COUNT(*) FROM clientes WHERE email IN (:a, :b)', [':a' => $email, ':b' => 'no-es-un-email']));
    }

    /** "ingles", "INGLES" y " Ingles " eran tres filas distintas en la segmentacion por idioma. */
    public function testElIdiomaDeUnClienteNuevoSeGuardaNormalizado(): void
    {
        foreach (['  INGLES  ' => 'Ingles', '' => 'Espanol'] as $tipeado => $guardado) {
            $email = 'cliente-idioma-' . uniqid() . '@example.com';
            $datos = $this->datosDeClienteNuevo($email);

            $respuesta = $this->post('page=cliente-nuevo', ['idioma' => $tipeado] + $datos);

            $this->assertStatus(302, $respuesta, "idioma '{$tipeado}'");
            $stmt = Database::connection()->prepare('SELECT idioma FROM clientes WHERE email = :e');
            $stmt->execute([':e' => $email]);
            self::assertSame($guardado, $stmt->fetchColumn(), "idioma tipeado '{$tipeado}'");
        }
    }

    public function testElConceptoDeUnaBoletaTieneUnLargoMaximoEnElAltaYEnLaEdicion(): void
    {
        $formulario = $this->get('page=boleta-nueva')['cuerpo'];
        $csrf = self::campoOculto($formulario, 'csrf_token');
        $envio = self::campoOculto($formulario, EnvioUnico::CAMPO);
        $this->olvidarToken($envio);
        $demasiado = str_repeat('x', 201);
        $mensaje = 'El concepto no puede superar los 200 caracteres.';
        // Si la validacion se rompiera, el alta guardaria esta boleta: que no quede para envenenar la proxima corrida.
        $this->alTerminar(static function () use ($demasiado): void {
            $db = Database::connection();
            $db->prepare("DELETE FROM auditoria WHERE entidad = 'boleta' AND entidad_id IN (SELECT id FROM boletas WHERE concepto = :c)")->execute([':c' => $demasiado]);
            $db->prepare('DELETE FROM boletas WHERE concepto = :c')->execute([':c' => $demasiado]);
        });

        $alta = $this->post('page=boleta-nueva', [
            'csrf_token' => $csrf, EnvioUnico::CAMPO => $envio, 'cliente_id' => self::CLIENTE,
            'concepto' => $demasiado, 'monto' => '500.00', 'fecha_emision' => '2020-03-01', 'fecha_vencimiento' => '2020-04-01',
        ]);
        $this->assertStatus(200, $alta);
        self::assertStringContainsString($mensaje, $alta['cuerpo']);
        self::assertSame(0, self::contar('SELECT COUNT(*) FROM boletas WHERE concepto = :c', [':c' => $demasiado]));

        $boletaId = $this->boletaDePrueba();
        $edicion = $this->post("page=boleta-editar&id={$boletaId}", [
            'csrf_token' => $csrf, 'concepto' => $demasiado, 'monto' => '900.00',
            'fecha_emision' => '2020-01-01', 'fecha_vencimiento' => '2020-02-01',
        ]);
        $this->assertStatus(200, $edicion);
        self::assertStringContainsString($mensaje, $edicion['cuerpo']);
        self::assertSame(0, self::contar('SELECT COUNT(*) FROM boletas WHERE id = :id AND concepto = :c', [':id' => $boletaId, ':c' => $demasiado]));
    }

    /**
     * El campo del monto lleva en el HTML los mismos limites que aplica el servidor (de un centavo a
     * Validacion::MONTO_MAXIMO, de a centavos) en las cuatro pantallas que lo tienen: el navegador
     * rechaza un monto fuera de rango antes de enviarlo, como ya hace maxlength con los textos. Sin
     * max, un 1e20 solo se rechazaba despues del envio.
     */
    public function testElCampoDelMontoLlevaLosLimitesDelServidorEnLasCuatroPantallas(): void
    {
        $boletaId = $this->boletaDePrueba();
        $pagoId = $this->pagoDePrueba($boletaId);

        $pantallas = [
            'alta de boleta' => 'page=boleta-nueva',
            'edicion de boleta' => "page=boleta-editar&id={$boletaId}",
            'alta de pago' => 'page=pago-nuevo&cliente_id=' . self::CLIENTE, // el monto aparece al elegir el cliente
            'edicion de pago' => "page=pago-editar&id={$pagoId}",
        ];
        foreach ($pantallas as $nombre => $query) {
            $respuesta = $this->get($query);

            $this->assertStatus(200, $respuesta, $nombre);
            self::assertMatchesRegularExpression(
                '/<input type="number" name="monto" id="monto" required min="0\.01" max="999999999999\.99" step="0\.01" value="[^"]*">/',
                $respuesta['cuerpo'],
                $nombre
            );
        }
    }
}
