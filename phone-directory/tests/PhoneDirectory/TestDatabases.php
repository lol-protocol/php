<?php

namespace Tests\PhoneDirectory;

/** The databases several tests start from: one with no tables, on any engine, and one of the first version of the module. */
trait TestDatabases
{
    /** A raw connection to a database left without the module's tables. */
    protected static function emptyDatabase(string $dsn, ?string $user, ?string $password): \PDO
    {
        $pdo = new \PDO($dsn, $user, $password, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('DROP TABLE IF EXISTS phone_directory');
        $pdo->exec('DROP TABLE IF EXISTS juridical_entities');

        return $pdo;
    }

    /** Creates in the SQLite $file the table of people as the first version made it, with one person in it. */
    protected static function createLegacyDatabase(string $file, string $fullName): void
    {
        $legacy = new \PDO("sqlite:{$file}", options: [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        $legacy->exec('CREATE TABLE phone_directory (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            full_name TEXT NOT NULL,
            street TEXT NOT NULL,
            phone_number TEXT,
            record_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )');
        $legacy->prepare("INSERT INTO phone_directory (full_name, street) VALUES (?, '123 Main Street')")->execute([$fullName]);
    }
}
