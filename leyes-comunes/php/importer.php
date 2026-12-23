<?php
declare(strict_types=1);

/**
 * Importador de CSV a MySQL / MariaDB, compartido por privacy-laws/ y copyright-laws/.
 *
 * Cada módulo conserva su `import_database.php` como envoltorio: dice solo lo suyo (nombres de la base y
 * de las tablas, columnas, y su validación propia) y llama a `LawsImporter::run()`. Lo que los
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
 *   title, db, csv, schema    nombre para mostrar, base, ruta del CSV y del esquema SQL
 *   parent, parentKey, unit   tabla de países/jurisdicciones, su clave, y cómo llamarlas en los mensajes
 *   law, laws                 tabla de leyes y cómo llamarlas en los mensajes
 *   columns                    columnas del CSV que se insertan en la tabla de leyes, en orden
 *   required                   las que tienen que estar en la cabecera del CSV (el resto puede faltar)
 *   dates                      columnas de fecha: vacío o N/A es NULL; otra cosa que no sea AAAA-MM-DD, un error
 *   defaults                   valor de una columna que falta en la cabecera del CSV (data_status => curated)
 *   nonEmptyField              columna que se avisa si queda vacía en la validación
 *   extraValidation            función opcional (PDO, callable $log): lo que valida solo ese módulo
 */
require_once __DIR__ . '/csv.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/importer/Messages.php';
require_once __DIR__ . '/importer/Dates.php';
require_once __DIR__ . '/importer/Commands.php';
require_once __DIR__ . '/importer/Connection.php';
require_once __DIR__ . '/importer/SideTables.php';
require_once __DIR__ . '/importer/LawRows.php';
require_once __DIR__ . '/importer/ImportRun.php';
require_once __DIR__ . '/importer/Validation.php';

class LawsImporter
{
    use Commands, Connection, Dates, LawRows, ImportRun, SideTables, Messages, Validation;

    private ?PDO $pdo = null;
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }
}
