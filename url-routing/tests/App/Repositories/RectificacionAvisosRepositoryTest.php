<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\RectificacionRepository;
use PHPUnit\Framework\Attributes\DataProvider;

/** Rectificaciones: se puede corregir el sexo y la descripción de su propio evento, y lo que no se puede corregir se rechaza sin cambiar nada. */
final class RectificacionAvisosRepositoryTest extends PruebaDeRectificacionRepository
{

    #[DataProvider('drivers')]
    public function testTheSexAndTheDescriptionOfHerOwnEventCanBeCorrected(string $driver): void
    {
        $db = $this->mundo($driver);
        $repo = new RectificacionRepository($db);

        $repo->rectificar(self::ELLA, 'personas.sexo', 'X', aplicar: true);
        $repo->rectificar(self::ELLA, 'sucesos.descripcion', 'Nació en la casa de su abuela', suceso: self::NACIMIENTO, aplicar: true);
        $repo->rectificar(self::ELLA, 'personas.nombres', '  Rosa Elena María  ', aplicar: true);

        $this->assertSame('X', trim((string)self::valor($db, 'SELECT sexo FROM personas WHERE id = ?', [self::ELLA])));
        $this->assertSame('Nació en la casa de su abuela', self::valor($db, 'SELECT descripcion FROM sucesos WHERE id = ?', [self::NACIMIENTO]));
        $this->assertSame('Rosa Elena María', self::valor($db, 'SELECT nombres FROM personas WHERE id = ?', [self::ELLA]), 'trimmed');
        $this->assertSame(3, (int)self::valor($db, 'SELECT COUNT(*) FROM rectificaciones_persona'));
    }

    /** @return array<string, array{string, string, array<string, mixed>, string}> */
    public static function rechazos(): array
    {
        return [
            'un campo que no está en la lista' => [self::ELLA, 'personas.padre_id', ['valor' => '1'], 'no se corrige con este comando'],
            'ni una tabla con SQL' => [self::ELLA, 'personas.nombres; DROP TABLE personas', ['valor' => 'x'], 'no se corrige con este comando'],
            'una persona que no existe' => [6128479777, 'personas.nombres', ['valor' => 'X'], 'No existe la persona'],
            'un nombre vacío' => [self::ELLA, 'personas.nombres', ['valor' => '   '], 'lleva de 1 a 200'],
            'un nombre larguísimo' => [self::ELLA, 'personas.apellidos', ['valor' => str_repeat('a', 201)], 'lleva de 1 a 200'],
            'un carácter de control' => [self::ELLA, 'personas.nombres', ['valor' => "Rosa\x00"], 'caracteres de control'],
            'un salto de línea' => [self::ELLA, 'personas.nombres', ['valor' => "Rosa\nElena"], 'caracteres de control'],
            'un sexo que no es' => [self::ELLA, 'personas.sexo', ['valor' => 'Z'], 'es F, M o X'],
            'una fecha que no existe' => [self::ELLA, 'sucesos.fecha', ['valor' => '1850-02-30', 'suceso' => self::NACIMIENTO], 'AAAA-MM-DD'],
            'una fecha con otra forma' => [self::ELLA, 'sucesos.fecha', ['valor' => '4/3/1850', 'suceso' => self::NACIMIENTO], 'AAAA-MM-DD'],
            'una fecha en el futuro' => [self::ELLA, 'sucesos.fecha', ['valor' => '2999-01-01', 'suceso' => self::NACIMIENTO], 'AAAA-MM-DD'],
            'un año imposible' => [self::ELLA, 'sucesos.fecha', ['valor' => '0999-01-01', 'suceso' => self::NACIMIENTO], 'AAAA-MM-DD'],
            'el mismo valor' => [self::ELLA, 'personas.apellidos', ['valor' => 'García Soto'], 'ya tiene ese valor'],
            'un campo de suceso sin suceso' => [self::ELLA, 'sucesos.descripcion', ['valor' => 'x'], 'falta --suceso'],
            'un suceso con un campo de persona' => [self::ELLA, 'personas.nombres', ['valor' => 'X', 'suceso' => self::NACIMIENTO], '--suceso solo va con'],
            'un suceso que no existe' => [self::ELLA, 'sucesos.descripcion', ['valor' => 'x', 'suceso' => 999999999], 'No existe el suceso'],
            'un suceso de otra persona' => [self::OTRA, 'sucesos.descripcion', ['valor' => 'x', 'suceso' => self::NACIMIENTO], 'no es el sujeto'],
            'un suceso compartido' => [self::ELLA, 'sucesos.fecha', ['valor' => '1871-01-01', 'suceso' => self::MATRIMONIO], 'más de un sujeto'],
            'un pedido que no existe' => [self::ELLA, 'personas.apellidos', ['valor' => 'Nuevo', 'pedido' => 99], 'No existe el pedido de retiro 99'],
            'un pedido de otra persona' => [self::ELLA, 'personas.apellidos', ['valor' => 'Nuevo', 'pedido' => 2], 'no es sobre la persona'],
        ];
    }

    /**
     * @param array<string, mixed> $extra
     */
    #[DataProvider('rechazos')]
    public function testWhatCannotBeCorrectedIsRefusedAndNothingChanges(int $id, string $campo, array $extra, string $mensaje): void
    {
        foreach (self::drivers() as [$driver]) {
            $db = $this->mundo($driver);
            $antes = [
                $db->fetchAll('SELECT id, nombres, apellidos, sexo, grupo_id, actualizado_en FROM personas ORDER BY id'),
                $db->fetchAll('SELECT id, fecha, descripcion, actualizado_en FROM sucesos ORDER BY id'),
            ];

            // with the confirmation on: a bad pedido is only found after the UPDATE, and must still undo it
            foreach ([false, true] as $aplicar) {
                try {
                    (new RectificacionRepository($db))->rectificar($id, $campo, (string)$extra['valor'], $extra['suceso'] ?? null, $extra['pedido'] ?? null, $aplicar);
                    $this->fail("{$driver}: {$campo} must be refused");
                } catch (\DomainException $e) {
                    $this->assertStringContainsString($mensaje, $e->getMessage(), $driver);
                }
            }

            $this->assertSame($antes[0], $db->fetchAll('SELECT id, nombres, apellidos, sexo, grupo_id, actualizado_en FROM personas ORDER BY id'), "{$driver}: personas untouched");
            $this->assertSame($antes[1], $db->fetchAll('SELECT id, fecha, descripcion, actualizado_en FROM sucesos ORDER BY id'), "{$driver}: sucesos untouched");
            $this->assertSame(0, (int)$db->fetchValue('SELECT COUNT(*) FROM rectificaciones_persona'), "{$driver}: nothing recorded");
        }
    }
}
