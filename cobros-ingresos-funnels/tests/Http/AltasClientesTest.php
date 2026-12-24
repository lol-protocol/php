<?php

declare(strict_types=1);

namespace App\Tests\Http;

use App\Http\EnvioUnico;
use App\Nucleo\Database;
use App\Repositories\Clientes\ClienteRepository;

/**
 * El alta de clientes: género, edad, confirmaciones, país, correo e idioma; ver AltasTestCase.
 */
final class AltasClientesTest extends AltasTestCase
{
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
}
