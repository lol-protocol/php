<?php

namespace PhoneDirectory\Cli;

use PhoneDirectory\Database\JuridicalEntityPDODatabase;
use PhoneDirectory\Manager\PhoneDirectoryManagerV2;
use PhoneDirectory\Parser\MultiLanguagePhoneDirectoryParser;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;
use PhoneDirectory\Privacy;

/** Arma las bases y el orquestador con la conexión que dan las opciones. */
final class Databases
{
    public static function natural(Options $options, ?Privacy $privacy = null): PhoneDirectoryPDODatabase
    {
        [$dsn, $user, $password] = $options->connection();

        return new PhoneDirectoryPDODatabase($dsn, $user, $password, $privacy ?? $options->privacy());
    }

    public static function juridical(Options $options, ?Privacy $privacy = null): JuridicalEntityPDODatabase
    {
        [$dsn, $user, $password] = $options->connection();

        return new JuridicalEntityPDODatabase($dsn, $user, $password, $privacy ?? $options->privacy());
    }

    public static function manager(Options $options, ?MultiLanguagePhoneDirectoryParser $parser = null): PhoneDirectoryManagerV2
    {
        $privacy = $options->privacy();

        return new PhoneDirectoryManagerV2(
            parser: $parser,
            naturalDatabase: self::natural($options, $privacy),
            juridicalDatabase: self::juridical($options, $privacy)
        );
    }
}
