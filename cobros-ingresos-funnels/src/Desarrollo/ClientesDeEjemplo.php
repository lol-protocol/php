<?php

declare(strict_types=1);

namespace App\Desarrollo;

use DateTimeImmutable;
use PDO;

/** Los clientes de los datos de ejemplo: los que ya estaban antes de medir el funnel y los que salen de el. */
final class ClientesDeEjemplo
{
    private const ANTERIORES_AL_FUNNEL = 18;
    private const VISITANTES = 320;

    /** @var array<string, true> */
    private array $nombresUsados = [];
    /** @var array<string, true> */
    private array $emailsUsados = [];
    /** @var list<array{id: int, fecha_alta: string, moneda: string}> */
    private array $clientes = [];
    /** @var array<string, string> la moneda de cada pais, del catalogo que dejaron las migraciones */
    private array $monedaPorPais;
    /** @var array<string, int> desde que edad se admite un cliente en cada pais (migracion 010) */
    private array $mayoriaPorPais;

    /** @param array<string, mixed> $datos lo que trae datos/estaticos/datos-de-ejemplo.php */
    public function __construct(PDO $db, private readonly FilasDeEjemplo $filas, private readonly array $datos, private readonly DateTimeImmutable $hoy)
    {
        $this->monedaPorPais = $db->query('SELECT codigo, moneda_codigo FROM paises')->fetchAll(PDO::FETCH_KEY_PAIR);
        $this->mayoriaPorPais = array_map('intval', $db->query('SELECT codigo, mayoria_de_edad FROM paises')->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    /** @return list<array{id: int, fecha_alta: string, moneda: string}> */
    public function generar(): array
    {
        $inicio = $this->hoy->modify('-14 months');
        for ($i = 0; $i < self::ANTERIORES_AL_FUNNEL; $i++) {
            $persona = $this->nombreYEmail();
            $alta = Azar::diasAleatorios($inicio, 150);
            $this->cliente($persona, $this->perfil(), $alta);
        }

        $inicio = $this->hoy->modify('-6 months');
        for ($i = 0; $i < self::VISITANTES; $i++) {
            $this->visitante($inicio, Formato::diasEntre($inicio, $this->hoy));
        }

        return $this->clientes;
    }

    /** Un visitante, con las etapas a las que llega: visita -> registro -> lead -> cliente. */
    private function visitante(DateTimeImmutable $inicio, int $dias): void
    {
        $persona = $this->nombreYEmail();
        $canal = Azar::eleccionPonderada($this->datos['canalPesos']);
        $perfil = $this->perfil();
        $visita = Azar::diasAleatorios($inicio, $dias);
        $registro = $lead = $conversion = $clienteId = null;

        if (mt_rand(1, 100) <= 55) {
            $registro = min(Azar::diasAleatorios($visita, 5), $this->hoy);   // ninguna etapa cae en el futuro
            if (mt_rand(1, 100) <= 50) {
                $lead = min(Azar::diasAleatorios($registro, 10), $this->hoy);
                if (mt_rand(1, 100) <= 45 && $lead < $this->hoy) {
                    $conversion = min(Azar::diasAleatorios($lead, 14), $this->hoy);
                    $clienteId = $this->cliente($persona, $perfil, $conversion);
                }
            }
        }

        $this->filas->insertar('usuarios_funnel', $persona + ['canal' => $canal] + self::sinMoneda($perfil) + [
            'fecha_visita' => Formato::fecha($visita),
            'fecha_registro' => $registro === null ? null : Formato::fecha($registro),
            'fecha_lead' => $lead === null ? null : Formato::fecha($lead),
            'fecha_conversion' => $conversion === null ? null : Formato::fecha($conversion),
            'cliente_id' => $clienteId,
        ]);
    }

    /**
     * @param array{nombre: string, email: string} $persona
     * @param array{pais_codigo: string, ciudad: string, idioma: string, genero: string, rango_de_edad: string, moneda: string} $perfil
     */
    private function cliente(array $persona, array $perfil, DateTimeImmutable $alta): int
    {
        $segmentos = $this->datos['segmentos'];
        $id = $this->filas->insertar('clientes', $persona + [
            'segmento' => $segmentos[array_rand($segmentos)],
            'fecha_alta' => Formato::fecha($alta),
        ] + self::sinMoneda($perfil));
        $this->clientes[] = ['id' => $id, 'fecha_alta' => Formato::fecha($alta), 'moneda' => $perfil['moneda']];

        return $id;
    }

    /** @return array{nombre: string, email: string} que no se usaron todavia */
    private function nombreYEmail(): array
    {
        [$nombre] = Perfiles::nombreUnico($this->nombresUsados, $this->datos['nombresPila'], $this->datos['apellidos']);
        $this->nombresUsados[$nombre] = true;

        return ['nombre' => $nombre, 'email' => Perfiles::emailUnico($nombre, $this->datos['dominios'], $this->emailsUsados)];
    }

    /** @return array{pais_codigo: string, ciudad: string, idioma: string, genero: string, rango_de_edad: string, moneda: string} */
    private function perfil(): array
    {
        $d = $this->datos;

        return Perfiles::perfilAleatorio($d['paisPesos'], $d['ciudadesPorPais'], $d['idiomaPorPais'], $this->monedaPorPais, $this->mayoriaPorPais, $d['generoPesos'], $this->hoy);
    }

    /**
     * El perfil como columnas: la moneda no es una, sale del pais.
     *
     * @param array<string, string> $perfil
     * @return array<string, string>
     */
    private static function sinMoneda(array $perfil): array
    {
        return array_diff_key($perfil, ['moneda' => true]);
    }
}
