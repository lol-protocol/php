<?php
// Punto de entrada del envoltorio: las acciones de la línea de comandos.

trait Comandos
{
    /**
     * Punto de entrada del envoltorio: `ImportadorLeyes::ejecutar($config, $argv);`
     */
    public static function ejecutar(array $config, array $argv): void
    {
        $importador = new self($config);
        $args = array_slice($argv, 1);
        $confirmado = in_array('--yes', $args, true);
        $args = array_values(array_filter($args, fn ($a) => $a !== '--yes'));
        $accion = $args[0] ?? 'help';

        if (in_array($accion, ['--create-schema', '--all'], true) && !$confirmado) {
            $importador->error(
                "$accion borra y vuelve a crear la base {$config['db']} en "
                . (getenv('DB_HOST') ?: 'localhost') . ':' . (getenv('DB_PORT') ?: '3306')
                . ". Si es lo que quieres, repítelo con --yes.",
                2
            );
        }

        switch ($accion) {
            case '--create-schema':
                $importador->crearEsquema();
                break;
            case '--import':
                $importador->importar();
                break;
            case '--validate':
                $importador->validar();
                break;
            case '--all':
                $importador->crearEsquema();
                $importador->importar();
                $importador->validar();
                break;
            default:
                echo "{$config['titulo']} Database Importer\n\n";
                echo "Usage:\n";
                echo "  php import_database.php --create-schema --yes   Drop and recreate the database schema\n";
                echo "  php import_database.php --import                Replace the tables' contents with the CSV\n";
                echo "  php import_database.php --validate              Validate data integrity\n";
                echo "  php import_database.php --all --yes             All of the above\n";
                echo "\nConnection: DB_HOST (localhost), DB_PORT (3306), DB_USER (root), DB_PASSWORD (empty).\n";
        }
    }
}
