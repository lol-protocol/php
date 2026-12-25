<?php

namespace PhoneDirectory\Cli;

/** El texto de `phonedir help`. */
final class Help
{
    public static function text(): string
    {
        return <<<TXT
        phonedir - herramienta de línea de comandos para el módulo PhoneDirectory

        Uso:
          phonedir import <archivo> [opciones]
          phonedir search --name=<texto> | --street=<texto> | --phone=<texto> | --surname-sound=<texto> [opciones]
          phonedir stats [--dsn=<dsn>]
          phonedir link --sources=<id1>,<id2>,... [--min-score=0.5] [--dsn=<dsn>]
          phonedir deceased <id> --year=AAAA --evidence=<texto> [--dsn=<dsn>]
          phonedir deceased <id> --clear [--dsn=<dsn>]
          phonedir publishable <id> --evidence=<texto> [--dsn=<dsn>]
          phonedir publishable <id> --clear [--dsn=<dsn>]
          phonedir catalog list [--country=XX] [--year-from=YYYY] [--year-to=YYYY]
          phonedir catalog show <id>
          phonedir help

        Opciones comunes:
          --dsn=<dsn>          Cadena de conexión PDO (por defecto: sqlite:phonedirectory.sqlite)
          --user=<usuario>     Usuario de la base de datos (MySQL/PostgreSQL)
          --password=<clave>   Contraseña de la base de datos (MySQL/PostgreSQL). Mejor por el entorno: una clave puesta aquí
                               queda en el historial del shell y en `ps`.
                               Variables de entorno: PHONEDIR_DSN, PHONEDIR_USER y PHONEDIR_PASSWORD (la opción manda sobre el entorno)
          --publico            Muestra solo lo que vería un visitante: sin las personas que podrían estar vivas
                               (guías de 92 años o menos). Por defecto se ve todo: quien corre este comando
                               tiene la base. Pensado para comprobar qué saldría si se publicara
          --hoy=<AAAA-MM-DD>   Fecha de referencia de --publico (por defecto: hoy)

        import:
          --catalog=<id>       Toma el país y el id de origen de un directorio del catálogo (ver 'catalog list')
          --country=<XX>       Código de país ISO 3166-1 (por defecto: US; ignorado si se usa --catalog)
          --source=<id>        Id de directorio de origen (ignorado si se usa --catalog)
          --language=<es|en|fr|pt|de|it>  Fuerza el idioma en vez de detectarlo automáticamente
          --clear              Vacía las tablas antes de importar
          --lote=<N>           Entradas que se leen y guardan de una vez (por defecto: 5000); la memoria no crece con el archivo

        search:
          --type=natural|juridical|all   Qué buscar (por defecto: all)
          --limite=<N>         Como mucho N resultados, por tipo (por defecto: todos)
          --desde=<N>          Salta los primeros N resultados, por tipo (por defecto: 0); sirve para pasar de página

        deceased:
          Marca que la persona de una entrada murió, para que un visitante pueda verla aunque su guía sea
          reciente (hoy se ocultan las de 92 años o menos), si murió hace más de 50 años; si no, sigue oculta.
          Una marca equivocada publica la dirección y el teléfono de alguien vivo, así que exige el
          comprobante y no se puede hacer desde la vista pública.
          --year=<AAAA>        Año de la defunción (no antes de un año antes de la guía, ni en el futuro)
          --evidence=<texto>   Dónde consta: una esquela, un acta de defunción, el libro de familia (máx. 1000)
          --clear              Quita la marca: la entrada vuelve a seguir el año de su guía
          El id sale de 'search' (la línea [persona] lo muestra como #id).

        publishable:
          Marca que una empresa cuyo nombre lleva un nombre de pila («Farmacia Rosa», «Hotel Azucena») no es
          el nombre de una persona, para que un visitante pueda verla aunque su guía sea reciente. Una marca
          equivocada publica el nombre, la dirección y el teléfono de alguien vivo, así que exige el comprobante
          y no se puede hacer desde la vista pública.
          --evidence=<texto>   Dónde se comprobó: el registro de la empresa, un letrero, el texto de la guía (máx. 1000)
          --clear              Quita la marca: la empresa vuelve a juzgarse por su nombre
          El id sale de 'search' (la línea [empresa] lo muestra como #id).

        Ejemplos:
          phonedir import directorio_1930.txt --catalog=es_1930_madrid --dsn=sqlite:madrid.sqlite
          phonedir search --name=garcia --dsn=sqlite:madrid.sqlite
          phonedir search --surname-sound=valdez --language=es --dsn=sqlite:madrid.sqlite
          phonedir link --sources=es_1930_madrid,es_1975_national --dsn=sqlite:madrid.sqlite
          phonedir deceased 42 --year=1975 --evidence="Esquela, La Vanguardia, 12/03/1975" --dsn=sqlite:madrid.sqlite
          phonedir publishable 7 --evidence="Razón social: Farmacia Rosa, S.L. (Registro Mercantil de Madrid)" --dsn=sqlite:madrid.sqlite

        TXT;
    }
}
