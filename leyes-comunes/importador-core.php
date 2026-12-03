<?php
/**
 * Importador de CSV a MySQL / MariaDB, compartido por privacy-laws/ y copyright-laws/.
 *
 * Cada módulo conserva su `import_database.php` como envoltorio: dice solo lo suyo (nombres de la base y
 * de las tablas, columnas, y su validación propia) y llama a `ImportadorLeyes::ejecutar()`. Lo que los
 * dos hacían igual vive aquí una vez: la conexión, el esquema, la lectura del CSV, la transacción, los
 * avisos y los comandos.
 *
 * Conexión: DB_HOST (localhost), DB_PORT (3306), DB_USER (root), DB_PASSWORD (vacía).
 *
 * Comandos:
 *   --create-schema --yes   borra y vuelve a crear la base (sin --yes se niega, antes de conectarse)
 *   --import                reemplaza el contenido de las tablas con el CSV (se puede repetir)
 *   --validate              comprueba la base
 *   --all --yes             las tres cosas
 *
 * Configuración ($config):
 *   titulo, db, csv, esquema   nombre para mostrar, base, ruta del CSV y del esquema SQL
 *   padre, clavePadre, unidad  tabla de países/jurisdicciones, su clave, y cómo llamarlas en los mensajes
 *   ley, leyes                 tabla de leyes y cómo llamarlas en los mensajes
 *   columnas                   columnas del CSV que se insertan en la tabla de leyes, en orden
 *   obligatorias               las que tienen que estar en la cabecera del CSV (el resto puede faltar)
 *   fechas                     columnas de fecha: vacío o N/A es NULL; otra cosa que no sea AAAA-MM-DD, un error
 *   porDefecto                 valor de una columna que falta en la cabecera del CSV (data_status => curated)
 *   campoNoVacio               columna que se avisa si queda vacía en la validación
 *   validacionExtra            función opcional (PDO, callable $log): lo que valida solo ese módulo
 */
require_once __DIR__ . '/importador/Mensajes.php';
require_once __DIR__ . '/importador/Fechas.php';
require_once __DIR__ . '/importador/Comandos.php';
require_once __DIR__ . '/importador/Conexion.php';
require_once __DIR__ . '/importador/Laterales.php';
require_once __DIR__ . '/importador/FilasDeLeyes.php';
require_once __DIR__ . '/importador/Importacion.php';
require_once __DIR__ . '/importador/Validacion.php';

class ImportadorLeyes
{
    use Comandos, Conexion, Fechas, FilasDeLeyes, Importacion, Laterales, Mensajes, Validacion;

    private ?PDO $pdo = null;
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }
}
