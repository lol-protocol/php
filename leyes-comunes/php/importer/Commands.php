<?php
declare(strict_types=1);

// Punto de entrada del envoltorio: las acciones de la línea de comandos.

trait Commands
{
    /**
     * Punto de entrada del envoltorio: `LawsImporter::run($config, $argv);`
     */
    public static function run(array $config, array $argv): void
    {
        $importer = new self($config);
        $args = array_slice($argv, 1);
        $confirmed = in_array('--yes', $args, true);
        $args = array_values(array_filter($args, fn ($a) => $a !== '--yes'));
        $action = $args[0] ?? 'help';

        if (in_array($action, ['--create-schema', '--all'], true) && !$confirmed) {
            $importer->error(
                "$action borra y vuelve a crear la base {$config['db']} en "
                . (getenv('DB_HOST') ?: 'localhost') . ':' . (getenv('DB_PORT') ?: '3306')
                . ". Si es lo que quieres, repítelo con --yes.",
                2
            );
        }

        switch ($action) {
            case '--create-schema':
                $importer->createSchema();
                break;
            case '--import':
                $importer->import();
                break;
            case '--validate':
                $importer->validate();
                break;
            case '--all':
                $importer->createSchema();
                $importer->import();
                $importer->validate();
                break;
            default:
                echo "{$config['title']} Database Importer\n\n";
                echo "Usage:\n";
                echo "  php import_database.php --create-schema --yes   Drop and recreate the database schema\n";
                echo "  php import_database.php --import                Replace the tables' contents with the CSV\n";
                echo "  php import_database.php --validate              Validate data integrity\n";
                echo "  php import_database.php --all --yes             All of the above\n";
                echo "\nConnection: DB_HOST (localhost), DB_PORT (3306), DB_USER (root), DB_PASSWORD (empty).\n";
        }
    }
}
