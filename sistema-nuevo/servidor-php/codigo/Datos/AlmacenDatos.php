<?php

declare(strict_types=1);

namespace SistemaNuevo\Datos;

/**
 * Acceso de solo lectura a usuarios/países/grupos — PostgreSQL, no JSON (los
 * JSON en datos/ quedan como artefacto legible + insumo del CSV para Java).
 * Las acciones viven en AlmacenAcciones.php (son la tabla grande, paginada).
 */
final class AlmacenDatos extends Almacen
{
    private const CAMPOS_USUARIO =
        'u.id, u.nombre AS name, u.pais_codigo AS country, u.edad AS age, u.genero AS gender,
         p.nombre AS country_name';

    /** @return array{items: list<array<string,mixed>>, total: int} */
    public function usersPage(int $pagina, int $porPagina, string $busqueda): array
    {
        // Un % o un _ de lo que se tipea es un carácter como cualquier otro, no un comodín de ILIKE: con «%» se listaba a
        // todos. La barra invertida es el escape por omisión de LIKE e ILIKE en PostgreSQL.
        $patron = '%' . addcslashes($busqueda, '\\%_') . '%';
        $desde = 'FROM usuarios u JOIN paises p ON p.codigo = u.pais_codigo WHERE u.nombre ILIKE :patron OR p.nombre ILIKE :patron';

        $pagina = $this->paginar(
            "SELECT COUNT(*) $desde",
            'SELECT ' . self::CAMPOS_USUARIO . " $desde ORDER BY u.nombre, u.id",
            ['patron' => $patron],
            $pagina,
            $porPagina
        );
        return ['items' => $pagina['filas'], 'total' => $pagina['total']];
    }

    /** @return array<string,mixed>|null la fila del usuario, o null si no existe */
    public function userById(string $id): ?array
    {
        return $this->fila(
            'SELECT ' . self::CAMPOS_USUARIO . '
             FROM usuarios u JOIN paises p ON p.codigo = u.pais_codigo WHERE u.id = :id',
            ['id' => $id]
        );
    }

    /** @return array{presets: list<array{key: string, label: string, countries: list<string>}>, countries: array<string,string>} countries: código => nombre */
    public function groups(): array
    {
        $grupos = $this->ejecutar('SELECT clave, etiqueta FROM grupos_paises ORDER BY etiqueta')->fetchAll();
        $miembros = $this->ejecutar('SELECT grupo_clave, pais_codigo FROM grupo_pais ORDER BY pais_codigo')->fetchAll();

        $paisesPorGrupo = [];
        foreach ($miembros as $m) {
            $paisesPorGrupo[$m['grupo_clave']][] = $m['pais_codigo'];
        }

        $presets = array_values(array_map(fn ($g) => [
            'key' => (string) $g['clave'],
            'label' => (string) $g['etiqueta'],
            'countries' => $paisesPorGrupo[$g['clave']] ?? [],
        ], $grupos));

        $paises = [];
        foreach ($this->ejecutar('SELECT codigo, nombre FROM paises')->fetchAll() as $fila) {
            $paises[(string) $fila['codigo']] = (string) $fila['nombre'];
        }

        return ['presets' => $presets, 'countries' => $paises];
    }
}
