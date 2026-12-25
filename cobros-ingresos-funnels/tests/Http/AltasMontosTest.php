<?php

declare(strict_types=1);

namespace App\Tests\Http;

use App\Repositories\Boletas\BoletaRepository;

/**
 * Cómo se leen, se limitan y se rechazan los montos de pagos y boletas; ver AltasTestCase.
 */
final class AltasMontosTest extends AltasTestCase
{
    /**
     * Regresion: (float) "1.500,50" daba 1.5 y el monto pasaba por valido, asi que un script que mandara la
     * coma decimal creaba la boleta o el pago por una milesima parte, sin ningun aviso. Ahora el formulario
     * vuelve con su error y no se guarda nada.
     */
    public function testUnMontoConComaDecimalNoSeGuardaComoOtraCantidad(): void
    {
        $concepto = 'Boleta con coma ' . uniqid();
        $respuesta = $this->post('page=boleta-nueva', $this->altaDeBoleta(['concepto' => $concepto, 'monto' => '1.500,50']));

        $this->assertStatus(200, $respuesta);
        self::assertStringContainsString('Completá todos los campos con un monto válido.', $respuesta['cuerpo']);
        self::assertSame(0, self::contar('SELECT COUNT(*) FROM boletas WHERE concepto = :c', [':c' => $concepto]));

        $boletaId = $this->boletaDePrueba();
        $respuesta = $this->post('page=pago-nuevo&cliente_id=' . self::CLIENTE, $this->altaDePago(['boleta_id' => $boletaId, 'monto' => '1.500,50']));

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
        $this->borrarBoletasAlTerminar('concepto', $concepto);

        $csrfBoleta = self::campoOculto($this->get("page=boleta-editar&id={$boletaId}")['cuerpo'], 'csrf_token');
        $csrfPago = self::campoOculto($this->get("page=pago-editar&id={$pagoId}")['cuerpo'], 'csrf_token');

        foreach (['10.005', '1.500'] as $monto) {
            $altaDeBoleta = $this->post('page=boleta-nueva', $this->altaDeBoleta(['concepto' => $concepto, 'monto' => $monto]));
            $this->assertStatus(200, $altaDeBoleta, "alta de boleta con «{$monto}»");
            self::assertStringContainsString($mensaje, $altaDeBoleta['cuerpo'], "alta de boleta con «{$monto}»");

            $edicionDeBoleta = $this->post("page=boleta-editar&id={$boletaId}", [
                'csrf_token' => $csrfBoleta, 'concepto' => 'Boleta editada', 'monto' => $monto,
                'fecha_emision' => '2020-01-01', 'fecha_vencimiento' => '2020-02-01',
            ]);
            $this->assertStatus(200, $edicionDeBoleta, "edicion de boleta con «{$monto}»");
            self::assertStringContainsString($mensaje, $edicionDeBoleta['cuerpo'], "edicion de boleta con «{$monto}»");

            $altaDePago = $this->post('page=pago-nuevo&cliente_id=' . self::CLIENTE, $this->altaDePago(['boleta_id' => $boletaId, 'monto' => $monto]));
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
     * Los montos se comparan en centavos enteros, sin margen: pagar justo el
     * saldo pasa, y pasarse por un centavo se rechaza (antes se cobraba y la
     * boleta quedaba con saldo negativo).
     */
    public function testUnPagoSeAceptaPorElSaldoExactoYSeRechazaPorUnCentavoDeMas(): void
    {
        $boletaId = $this->boletaDePrueba(); // 1000.00
        // Un formulario por envio, cada uno con su token, como lo haria el navegador.
        $pagar = fn (string $monto): array => $this->post(
            'page=pago-nuevo&cliente_id=' . self::CLIENTE,
            $this->altaDePago(['boleta_id' => $boletaId, 'monto' => $monto])
        );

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

    /** El id de un cliente nuevo de ese pais, que al terminar se borra con sus boletas. */
    private function clienteDeOtroPais(string $ciudad, string $pais, string $idioma): int
    {
        $cliente = $this->post('page=cliente-nuevo', $this->altaDeCliente([
            'nombre' => "Cliente de {$ciudad}", 'email' => 'cliente-' . strtolower($ciudad) . '-' . uniqid() . '@example.com',
            'pais_codigo' => $pais, 'ciudad' => $ciudad, 'idioma' => $idioma,
        ]));
        $this->assertStatus(302, $cliente, "alta del cliente de {$ciudad}");
        $id = self::idDeLaRedireccion($cliente, 'id');
        $this->alTerminar(static fn () => self::borrarEntidad('clientes', 'cliente', $id));
        // Corre antes que la de arriba (en orden inverso): un cliente con boletas no se puede borrar.
        $this->borrarBoletasAlTerminar('cliente_id', $id);

        return $id;
    }

    /**
     * Yen: no existe «medio yen». El alta y la edicion de una boleta de un cliente de Japon rechazan
     * los centavos y aceptan los enteros; el mensaje dice la moneda.
     */
    public function testUnaBoletaEnYenesSoloAdmiteMontosEnteros(): void
    {
        $clienteId = $this->clienteDeOtroPais('Tokio', 'JP', 'Japones');
        $datosDeLaBoleta = fn (string $monto): array => $this->altaDeBoleta(['cliente_id' => $clienteId, 'concepto' => 'Cuota en yenes', 'monto' => $monto]);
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
        $clienteId = $this->clienteDeOtroPais('Kuwait', 'KW', 'Ingles');
        $datosDeLaBoleta = fn (string $monto): array => $this->altaDeBoleta(['cliente_id' => $clienteId, 'concepto' => 'Cuota en dinares', 'monto' => $monto]);

        // Lo que ve el navegador: el campo tiene que dejar escribir milesimas, en las dos altas (un paso de 0.01
        // rechaza 1.505 antes de enviar nada).
        // La boleta pide ademas mas de un centavo (min 0.011).
        foreach (['page=boleta-nueva' => '0.011', "page=pago-nuevo&cliente_id={$clienteId}" => '0.001'] as $pantalla => $min) {
            self::assertStringContainsString("min=\"{$min}\" max=\"999999999999.999\" step=\"0.001\"", $this->get($pantalla)['cuerpo'], $pantalla);
        }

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

    /**
     * El campo del monto lleva en el HTML los limites que aplica el servidor (de la unidad menor de la moneda, o mas de
     * un centavo en las boletas, a Validacion::MONTO_MAXIMO) en las cuatro pantallas que lo tienen; en el alta de una boleta la moneda aun no se
     * sabe y deja hasta milesimas, que el servidor revisa segun la del cliente. El navegador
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
            [$paso, $tope] = $nombre === 'alta de boleta' ? ['0\.001', '999999999999\.999'] : ['0\.01', '999999999999\.99'];
            $min = ['alta de boleta' => '0\.011', 'edicion de boleta' => '0\.02'][$nombre] ?? $paso;
            self::assertMatchesRegularExpression(
                "/<input type=\"number\" name=\"monto\" id=\"monto\" required min=\"{$min}\" max=\"{$tope}\" step=\"{$paso}\" value=\"[^\"]*\">/",
                $respuesta['cuerpo'],
                $nombre
            );
        }
    }
}
