<?php

declare(strict_types=1);

namespace App\Repositories\Clientes;

use App\Repositories\Consultas;
use App\Repositories\Catalogos\PaisRepository;
use App\Consulta\Busqueda;
use App\Dominio\ClienteMenorDeEdad;
use App\Dominio\MayoriaDeEdad;
use App\Vista\Paginacion;
use App\Dominio\RangoEdad;
use DateTimeImmutable;

/**
 * CRUD de clientes. La segmentacion vive en SegmentacionRepository, el LTV en LtvRepository y la correccion a mano del rango de edad en RangoDeEdadDeCliente.
 *
 * @phpstan-import-type Pagina from Paginacion
 */
final class ClienteRepository
{
    use Consultas;

    /** Cuantos clientes caben en los desplegables de los formularios de alta (ver paraSelector()). */
    public const LIMITE_SELECTOR = SelectoresDeCliente::LIMITE;

    /** Valores que ofrece el formulario de alta. Los valida ReglasDeCliente y los restringe la migracion 004 (ValoresCerradosTest compara las listas). */
    public const GENEROS = ['Femenino', 'Masculino', 'No especifica'];
    public const SEGMENTOS = ['general', 'starter', 'pro', 'enterprise'];

    public function porId(int $id): ?array
    {
        return $this->fila(
            "SELECT c.*, p.nombre AS pais_nombre, p.moneda_codigo, m.simbolo AS moneda_simbolo
             FROM clientes c
             JOIN paises p ON p.codigo = c.pais_codigo
             JOIN monedas m ON m.codigo = p.moneda_codigo
             WHERE c.id = :id",
            [':id' => $id]
        );
    }

    /**
     * El cliente, con su fila bloqueada hasta que termine la transaccion (de quien llama): para lo que despues escribe su
     * nombre en la auditoria. Anonimizar la bloquea FOR UPDATE, asi que las dos operaciones se turnan: o se carga antes y
     * la anonimizacion saca el nombre, o se lee ya anonimizado. Sin esto se cruzaban y el nombre quedaba para siempre.
     *
     * @return array<string, mixed>|null
     */
    public function porIdConCandado(int $id): ?array
    {
        $this->ejecutar('SELECT id FROM clientes WHERE id = :id FOR SHARE', [':id' => $id]);

        return $this->porId($id);
    }

    /**
     * Listado paginado de clientes con buscador opcional por nombre/email.
     *
     * @return Pagina
     */
    public function buscar(string $busqueda = '', int $pagina = 1): array
    {
        [$where, $params] = Busqueda::filtro($busqueda, ['c.nombre', 'c.email'], 'q', ' WHERE ');

        return Paginacion::consultar(
            $this->db,
            columnas: 'c.id, c.nombre, c.email, c.segmento, c.fecha_alta, p.nombre AS pais_nombre',
            desde: "clientes c JOIN paises p ON p.codigo = c.pais_codigo{$where}",
            orden: 'c.nombre, c.id',
            params: $params,
            pagina: $pagina,
            desdeDelConteo: "clientes c{$where}",
        );
    }

    /** Lista plana para los desplegables de alta: ver SelectoresDeCliente::clientes(). */
    public function paraSelector(?int $incluir = null): array
    {
        return (new SelectoresDeCliente())->clientes($incluir);
    }

    /**
     * Los idiomas que ya tienen clientes, del mas usado al menos: ver SelectoresDeCliente::idiomas().
     * @return list<string>
     */
    public function idiomasEnUso(): array
    {
        return (new SelectoresDeCliente())->idiomas();
    }

    /** true si hay mas clientes de los que entran en el desplegable de los formularios de alta. */
    public function superaElLimiteDelSelector(): bool
    {
        return (new SelectoresDeCliente())->superaElLimite();
    }

    /**
     * Alta manual de un cliente. Devuelve el id creado.
     *
     * $datos['fecha_nacimiento'] (Y-m-d) NO se guarda (migracion 021): sirve para dos cosas y se descarta. Primero se comprueba
     * que la persona cumplio la edad de mayoria de su pais (ClienteMenorDeEdad si no: la base ya no puede, solo ve el tramo);
     * despues se guarda el tramo de edad de hoy en clientes.rango_de_edad.
     *
     * @throws ClienteMenorDeEdad si no cumplio la edad de mayoria del pais
     */
    public function crear(array $datos): int
    {
        $hoy = new DateTimeImmutable('today');
        $pais = (new PaisRepository())->mayoriaDeEdad((string) $datos['pais_codigo']);
        // Un pais que no existe lo rechaza la clave foranea al insertar, igual que antes: aca no se adivina su edad.
        if ($pais !== null && !MayoriaDeEdad::cumplida((string) $datos['fecha_nacimiento'], $hoy, $pais['mayoria_de_edad'])) {
            throw new ClienteMenorDeEdad(MayoriaDeEdad::mensaje($pais['mayoria_de_edad'], $pais['nombre']));
        }

        return (int) $this->valor(
            "INSERT INTO clientes (nombre, email, segmento, fecha_alta, pais_codigo, ciudad, idioma, genero, rango_de_edad, rango_de_edad_al)
             VALUES (:nombre, :email, :segmento, :fecha_alta, :pais_codigo, :ciudad, :idioma, :genero, :rango_de_edad, :rango_al)
             RETURNING id",
            [
                ':nombre' => $datos['nombre'],
                ':email' => mb_strtolower($datos['email']),   // el unico es sobre lower(email): se guarda ya en minusculas
                ':segmento' => $datos['segmento'],
                ':fecha_alta' => $datos['fecha_alta'],
                ':pais_codigo' => $datos['pais_codigo'],
                ':ciudad' => $datos['ciudad'],
                ':idioma' => $datos['idioma'],
                ':genero' => $datos['genero'],
                ':rango_de_edad' => RangoEdad::deFecha((string) $datos['fecha_nacimiento'], $hoy),
                ':rango_al' => $hoy->format('Y-m-d'),   // el tramo es de hoy (migracion 023)
            ]
        );
    }
}
