<?php

declare(strict_types=1);

namespace App\Tests\Http;

use DateTimeImmutable;
use App\Consulta\RangosDeFechas;
use App\Nucleo\Database;
use App\Http\EnvioUnico;

/**
 * Migracion 021: la fecha de nacimiento que se escribe en el alta se usa para comprobar la mayoria de edad y se descarta; la ficha
 * muestra el rango de edad y la fecha no aparece en ningun lado. El alta es de verdad (queda commiteada): se borra al terminar.
 */
final class RangoDeEdadPantallaTest extends HttpTestCase
{
    public function testElAltaGuardaElRangoYLaFichaNoMuestraLaFecha(): void
    {
        $nacimiento = date('Y-m-d', strtotime('-30 years -40 days'));
        $formulario = $this->get('page=cliente-nuevo')['cuerpo'];
        self::assertStringContainsString('no se guarda</strong>', $formulario, 'el formulario avisa que la fecha no se guarda');

        $email = 'rango-' . uniqid() . '@example.com';
        $this->alTerminar(static function () use ($email): void {
            $db = Database::connection();
            $db->prepare("DELETE FROM auditoria WHERE entidad = 'cliente' AND entidad_id IN (SELECT id FROM clientes WHERE email = :e)")->execute([':e' => $email]);
            $db->prepare('DELETE FROM clientes WHERE email = :e')->execute([':e' => $email]);
        });
        $datos = [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            EnvioUnico::CAMPO => self::campoOculto($formulario, EnvioUnico::CAMPO),
            'nombre' => 'Cliente del rango', 'email' => $email, 'pais_codigo' => 'AR', 'ciudad' => 'Rosario', 'idioma' => 'Espanol',
            'genero' => 'No especifica', 'fecha_nacimiento' => $nacimiento, 'sin_restricciones' => '1', 'segmento' => 'general',
        ];
        $token = $datos[EnvioUnico::CAMPO];
        $this->alTerminar(static fn () => Database::connection()
            ->prepare('DELETE FROM envios_formulario WHERE token = :token')
            ->execute([':token' => $token]));

        $alta = $this->post('page=cliente-nuevo', $datos);
        $this->assertStatus(302, $alta);

        self::assertSame('25-34', Database::connection()->query("SELECT rango_de_edad FROM clientes WHERE email = '{$email}'")->fetchColumn());

        if (preg_match('/^Location: (\S+)/mi', $alta['cabeceras'], $m) !== 1) {
            self::fail('el alta tenia que redirigir a la ficha');
        }
        $ficha = $this->get(ltrim($m[1], '/?'))['cuerpo'];
        self::assertMatchesRegularExpression('~Rango de edad \(calculado el ' . date('Y-m-d') . '\)</span><span class="valor">25-34</span>~', $ficha);
        self::assertStringNotContainsString('puede haber cambiado', $ficha, 'es de hoy: no hay nada que advertir');
        self::assertStringNotContainsString($nacimiento, $ficha, 'la fecha no esta en la ficha');
        self::assertStringNotContainsString('años</span>', $ficha, 'ya no se muestra una edad exacta');

        $auditoria = Database::connection()->query("SELECT string_agg(detalle, ' ') FROM auditoria WHERE entidad = 'cliente' AND detalle LIKE '%{$email}%'")->fetchColumn();
        self::assertStringNotContainsString($nacimiento, (string) $auditoria, 'la fecha tampoco queda en la auditoria');
    }

    /** Un tramo de hace mas de un anio avisa que puede haber cambiado; uno reciente no. */
    public function testUnRangoViejoAvisaQuePuedeHaberCambiado(): void
    {
        $email = 'rango-viejo-' . uniqid() . '@example.com';
        $db = Database::connection();
        $db->prepare(
            "INSERT INTO clientes (nombre, email, fecha_alta, pais_codigo, ciudad, idioma, genero, rango_de_edad, rango_de_edad_al)
             VALUES ('Rango viejo', :e, CURRENT_DATE, 'AR', 'X', 'Espanol', 'No especifica', '18-24', CURRENT_DATE - interval '2 years')"
        )->execute([':e' => $email]);
        $id = (int) $db->lastInsertId('clientes_id_seq');
        $this->alTerminar(static function () use ($id): void {
            Database::connection()->exec("DELETE FROM clientes WHERE id = {$id}");
        });

        $viejo = $this->get("page=cliente&id={$id}")['cuerpo'];
        self::assertStringContainsString('puede haber cambiado', $viejo);
        self::assertStringContainsString('Rango de edad (calculado el ' . RangosDeFechas::restarMeses(new DateTimeImmutable('today'), 24)->format('Y-m-d') . ')', $viejo);

        $db->exec("UPDATE clientes SET rango_de_edad_al = CURRENT_DATE - interval '11 months' WHERE id = {$id}");
        self::assertStringNotContainsString('puede haber cambiado', $this->get("page=cliente&id={$id}")['cuerpo'], 'de hace menos de un anio');

        // Justo un anio no es "mas de un anio" (se comparaba contra la hora actual y avisaba en el aniversario); un dia mas, si.
        $db->exec("UPDATE clientes SET rango_de_edad_al = CURRENT_DATE - interval '1 year' WHERE id = {$id}");
        self::assertStringNotContainsString('puede haber cambiado', $this->get("page=cliente&id={$id}")['cuerpo'], 'justo un anio');
        $db->exec("UPDATE clientes SET rango_de_edad_al = CURRENT_DATE - interval '1 year' - interval '1 day' WHERE id = {$id}");
        self::assertStringContainsString('puede haber cambiado', $this->get("page=cliente&id={$id}")['cuerpo'], 'un anio y un dia');
    }
}
