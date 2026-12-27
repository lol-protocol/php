# Phone Directory Parser for Genealogical Records

Un módulo para parsear guías telefónicas históricas en varios idiomas, extraer personas naturales y jurídicas con sus datos geográficos, y almacenarlas en una base de datos relacional (SQLite, MySQL/MariaDB o PostgreSQL) con fines genealógicos.

> **Privacidad.** El catálogo llega hasta 1975: muchas de las personas de esas
> guías viven, con su nombre, dirección y teléfono. **Por omisión, la base y el
> enlazador solo devuelven entradas de guías de hace más de 92 años** (ver
> [Privacidad: personas que podrían estar vivas](#privacidad-personas-que-podrían-estar-vivas));
> para leer todo lo que hay guardado hay que pedirlo (`Privacy::forOwner()`).
> Una persona de la que se sabe que murió se puede marcar entrada por entrada
> (`markDeceased()`, con su comprobante) y entonces sí se muestra, si murió hace
> más de 50 años.
> El criterio general está en [`../PRIVACIDAD-Y-HONRA.md`](../PRIVACIDAD-Y-HONRA.md).

## Características

- **Dos parsers**: `PhoneDirectoryParser` (inglés, un solo formato) y `MultiLanguagePhoneDirectoryParser` (detecta el idioma y separa personas de empresas)
- **Dos formatos de entrada**: un campo por línea (formato clásico) y una entrada por línea (formato más común en guías digitalizadas), detectados automáticamente
- **Nombres**: separa nombre, apellido(s) y tratamiento (Mr., Mrs., Dr., Vda. de...); reconoce partículas (de, van, von...) y el número de apellidos según el idioma
- **Geografía**: país (ISO 3166-1), zona, ciudad y calle en columnas separadas
- **Multi-idioma**: español, inglés, francés, portugués, alemán, italiano
- **Base de datos relacional**: SQLite, MySQL/MariaDB o PostgreSQL vía PDO, con migración automática de tablas existentes
- **Búsqueda**: por nombre, calle o teléfono, insensible a mayúsculas y acentos en las tres bases de datos
- **Búsqueda fonética**: encuentra variantes de apellidos (Smith/Smyth, Valdez/Baldez)
- **Enlace de registros**: propone qué entradas de distintas ediciones son la misma persona
- **Catálogo histórico**: 16 guías telefónicas de referencia de 10 países (1878-1975)
- **Manejo de errores**: registra errores de parsing sin detener el proceso

## Componentes

### PhoneDirectoryEntry
Modelo de una persona natural.

```php
use PhoneDirectory\Entity\PhoneDirectoryEntry;

$entry = new PhoneDirectoryEntry(
    fullName: 'SMITH, John',
    countryCode: 'US',       // obligatorio, ISO 3166-1 alpha-2
    street: '123 Main Street',
    phoneNumber: '555-123-4567',
    zone: 'New York',        // opcional
    city: 'New York',        // opcional
    language: 'en',          // opcional; afecta cómo se separan nombre/apellidos
);

$entry->getFormattedName();  // "Smith, John"
$entry->getFullName();       // "John Smith"
$entry->getRawName();        // "SMITH, John" (texto original, tal como se transcribió)
$entry->getLastNames();      // ["Smith"]
$entry->getTitle();          // null (o "Mrs.", "Vda. de", etc. si el nombre traía un tratamiento)
$entry->getCountryCode();    // "US"
```

`countryCode` es el único parámetro posicional obligatorio además de `fullName` y `street`; el resto son opcionales. El nombre se vuelve a interpretar desde `getRawName()` cada vez que se reconstruye el objeto (por ejemplo al leerlo de la base de datos), así que el texto original nunca se pierde.

### PersonName
Separa un nombre completo en nombre(s), apellido(s) y tratamiento. Lo usa internamente `PhoneDirectoryEntry`, pero también se puede usar solo:

```php
use PhoneDirectory\Entity\PersonName;

$name = new PersonName('GARCÍA LÓPEZ, José', 'es');
$name->getFirstName();     // "José"
$name->getLastNames();     // ["García", "López"]  (español y portugués usan 2 apellidos)

$name = new PersonName('SMITH, Mrs. John');
$name->getFirstName();     // "John"
$name->getTitle();         // "Mrs."

$name = new PersonName('María del Carmen García López', 'es');
$name->getFirstNames();    // ["María", "del", "Carmen"]
$name->getLastNames();     // ["García", "López"]
```

Reconoce partículas (de, del, van, von, di, le, la...), conectores según idioma (y en español, e en portugués/italiano), y tratamientos/frases de viudez (Mr., Mrs., Dr., Sr., Sra., Herr, Frau, Sig., Vda. de, Wid. of, Veuve de...). El tratamiento se separa del nombre en vez de leerse como si fuera parte de él.

### GeoLocation
Ubicación geográfica de una entrada: país, zona, ciudad y calle.

```php
use PhoneDirectory\Entity\GeoLocation;

$location = new GeoLocation('ES', 'Calle Mayor 12', 'Madrid', 'Madrid');
$location->getFullAddress();  // "Calle Mayor 12, Madrid, Madrid, ES"
```

### PhoneDirectoryParser
Parser en inglés para un solo idioma/país por instancia.

```php
use PhoneDirectory\Parser\PhoneDirectoryParser;

$parser = new PhoneDirectoryParser('US', 'us_1950_comprehensive'); // país y directorio de origen (opcionales)
$entries = $parser->parseFile('directory.txt');

// O construir el parser a partir de un directorio del catálogo (toma el país automáticamente)
$parser = PhoneDirectoryParser::forCatalogDirectory('uk_1880_london');

// O parsear contenido directamente
$entries = $parser->parseContent($textContent);
```

**Formatos de entrada reconocidos** (se detectan automáticamente, línea por línea):

- **Un campo por línea** (formato clásico):
  ```
  SMITH, John
  123 Main Street
  555-123-4567
  ```
- **Una entrada por línea** (el formato más común en guías digitalizadas), con o sin separadores explícitos:
  ```
  SMITH John 12 Oak St ........ 555-111-2222
  BROWN, Alfred, 12 Fleet Street, BUtterfield 8-4521
  ```
  Sin coma, el nombre se interpreta apellido-primero ("SMITH John" → "Smith, John"), la misma convención que usa el resto del proyecto.

**Teléfonos reconocidos:** formatos numéricos estándar (`555-123-4567`, `5551234567`, `555.123.4567`, `555 123 4567`, además con el código entre paréntesis, `(555) 123-4567`, o con guiones separados por espacios como los deja un escáner, `555 - 123 - 4567`) y el formato de central telefónica con nombre, común en Estados Unidos y el Reino Unido hasta mediados del siglo XX (`BUtterfield 8-4521`). `MultiLanguagePhoneDirectoryParser` reconoce además los formatos de los países de cada idioma: francés `01 42 68 53 00` y `+33 1 42 68 53 00`; alemán `030 123456`, `(089) 654321`, `(030) 12 34 56` y `0711/12345`; italiano `06 1234567`; portugués `21 342 0000` y `21 342 00 00`; español `91 234 56 78`, `912 345 678`, `2-345-678` y `(2) 345 6789`. Van por idioma, y no juntos, porque los más sueltos tomarían el número de la calle como parte del teléfono en la guía de otro idioma. Los dos parsers corrigen además las confusiones típicas del OCR dentro de un teléfono («l» o «I» por 1, «O» u «o» por 0: `555-l23-4567` → `555-123-4567`), solo en una tira de dígitos con al menos 6 dígitos de verdad y no más de 2 letras dudosas, y aceptan el teléfono en la misma línea que el nombre (`SMITH, John ........ 555-123-4567`).

**Calles:** las reglas de los dos parsers están en un solo lugar, `StreetRules`. Se detectan por palabra clave (Street, Avenue, Road, Drive, Lane...; «Dr» y «St» solo si la línea tiene un número o no empiezan por ellas, para que «Dr. SMITH, John» y «St. Mary Bakery» sigan siendo nombres) o, si no hay ninguna reconocida, cuando toda la línea es un número seguido solo de palabras (`9 Wexford Close`, `8 Clos Saint-Éloi`). En español, portugués, italiano y alemán, que escriben el número al final, `MultiLanguagePhoneDirectoryParser` acepta además una línea de solo palabras y luego el número (`Los Aromos 123`, `Travessa do Carmo 5`), pero solo después de leer el nombre del registro, porque «Restaurante Siglo 21» tiene la misma forma. Con la misma condición, en inglés una línea que empieza con la vivienda y su número (`Apt 4 Building 7`, `Unit #3`, `Flat 2B Rose Court`) se guarda entera como calle. También son calle, en inglés, las direcciones de correo rural (`RR 2`, `R.F.D. 3, Box 14`, `General Delivery`) y, en portugués, `R.` seguida de un nombre y un número (`R. Augusta 100 - 2.º Esq.`), para que «R. SILVA» siga siendo un nombre. En una línea, además de la coma, separan los campos la barra vertical y el punto y coma (`SMITH, John | 12 Oak Street | 555-123-4567`); si ese separador cortó una vivienda en inglés, vuelve a su calle (`12 Oak St; Apt 3` da `12 Oak St, Apt 3`). Las razones sociales con sus puntos («S.L.», «S.A.», «G.m.b.H.») se leen como «SL», «SA» y «GmbH», las palabras de las listas. Un título entre paréntesis tras el nombre («SMITH, John (Dr.)») no se toma por calle, y una calle con coma y código postal («Hauptstr. 5, 10115 Berlin») sigue siendo una sola calle. En una sola línea con coma tras el apellido («SMITH, John 12 Oak Street 555-123-4567») el nombre de pila se queda en el nombre, no en la calle. En una sola línea sin separadores («GARCÍA LÓPEZ Juan Calle Mayor 12 555-123-4567»), en esos idiomas la calle empieza en la palabra de calle, no en el número; las dos primeras palabras se dejan siempre al nombre, para que un apellido como «Plaza» no se tome por calle. Una línea que es solo un número de teléfono nunca se toma como calle. En español se reconoce también la abreviatura `C/` («C/ Mayor 12»). Una palabra que el escaneo cortó con guion al final de la línea («WASHING- / TON, George») se vuelve a unir, sin el guion; un apellido compuesto cortado justo en su guion («SMITH- / JONES») lo pierde.

### MultiLanguagePhoneDirectoryParser
Detecta el idioma del contenido (o lo recibe explícito) y separa personas naturales de empresas.

```php
use PhoneDirectory\Parser\MultiLanguagePhoneDirectoryParser;

$parser = new MultiLanguagePhoneDirectoryParser('ES', 'es_1930_madrid');
$entries = $parser->parseContent($content); // idioma detectado automáticamente
// o
$entries = $parser->parseContent($content, 'es'); // idioma explícito

$parser->getDetectedLanguage(); // 'es'

foreach ($entries as $item) {
    if ($item['type'] === 'natural') {
        $item['entity']; // PhoneDirectoryEntry
    } else {
        $item['entity']; // JuridicalEntity
    }
}

// Filtros de conveniencia
$parser->getNaturalPeople();
$parser->getJuridicalEntities();
```

Idiomas soportados: español, inglés, francés, portugués, alemán, italiano. La detección de idioma usa solo palabras claramente distintivas de cada idioma (evita palabras como "plaza" o "avenue" que también son inglesas comunes); sin ninguna palabra reconocida, o en caso de empate, el idioma por defecto es inglés. En alemán reconoce compuestos donde el tipo de calle va pegado al nombre (`Hauptstraße`).

### JuridicalEntity / JuridicalEntityPDODatabase
Modelo y base de datos para empresas, con la misma estructura de país/procedencia que `PhoneDirectoryEntry`.

```php
use PhoneDirectory\Entity\JuridicalEntity;

$entity = new JuridicalEntity(
    businessName: 'Farmacia Central',
    street: 'Calle Luna 3',
    businessType: 'farmacia',
    phoneNumber: '555-444-5555',
    countryCode: 'ES',
);
```

### PhoneDirectoryPDODatabase
Implementación con PDO, soporta SQLite, MySQL/MariaDB y PostgreSQL a través de `SqlDialect`.

```php
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;

// SQLite (en memoria o archivo)
$db = new PhoneDirectoryPDODatabase('sqlite::memory:');
$db = new PhoneDirectoryPDODatabase('sqlite:/path/to/database.db');

// MySQL / MariaDB
$db = new PhoneDirectoryPDODatabase('mysql:host=localhost;dbname=genealogy;charset=utf8mb4', 'usuario', 'contraseña');

// PostgreSQL
$db = new PhoneDirectoryPDODatabase('pgsql:host=localhost;dbname=genealogy', 'usuario', 'contraseña');

$db->connect();
$db->createTable(); // crea la tabla si no existe, y agrega columnas nuevas a una tabla ya existente
```

El cuarto parámetro del constructor es quién pregunta (`Privacy`; ver más abajo). Sin él, la base se comporta como para un visitante: **no devuelve** las entradas que podrían ser de personas vivas. Para leer todo lo guardado: `new PhoneDirectoryPDODatabase($dsn, privacy: Privacy::forOwner())`.

`createTable()` es segura de llamar repetidamente: en una base ya creada con una versión anterior de este módulo, agrega las columnas que falten (país, zona, ciudad, claves de búsqueda fonética, columnas de búsqueda sin acentos...) y recalcula esos valores para las filas existentes.

Una base creada antes de que las claves reconocieran las letras `ș`, `ț`, `ķ`, `ŵ` y parecidas (ver `TextFolding`) guarda las claves de antes. También conviene recalcular si ya se hizo antes de la ronda 24 de `01-CAMBIOS.md`: ese recálculo indexaba «GARCÍA LÓPEZ, Juan» por «López» cuando la entrada no tenía idioma. Lo mismo si guardaste textos con blancos dobles, tabuladores, espacios duros, caracteres de ancho cero o acentos descompuestos (la ronda 31 de `01-CAMBIOS.md` los iguala al buscar): sus columnas de búsqueda sin acentos guardan la forma de antes. Para ponerlas al día, vacía la columna que marca lo pendiente y vuelve a llamar a `createTable()` de cada base:

```sql
UPDATE phone_directory SET full_name_folded = NULL;
UPDATE juridical_entities SET business_name_folded = NULL;
```

```php
$db->findByName('garcia');        // encuentra "García", insensible a mayúsculas y acentos
$db->findByStreet('Oak Avenue');
$db->findByPhone('555-123-4567');
$db->findBySurnameSound('Valdez', 'es'); // encuentra "Baldez" también (variante fonética)
$db->findBySourceDirectory('es_1930_madrid'); // todas las entradas de un directorio, en orden
$db->search(['name' => 'Smith', 'street' => 'Oak']);
```

Las búsquedas por nombre y calle son insensibles a mayúsculas y a acentos, de manera consistente en las tres bases de datos soportadas (antes esto solo era cierto en MySQL, por su collation por defecto).

`search()` acepta `name`, `street` y `phone` en la base de personas, y `businessName`, `street`, `phone` y `businessType` en la de empresas. Una clave que no conoce lanza `InvalidArgumentException` (con la lista de las válidas) en vez de ignorarla y devolver toda la tabla; un valor vacío (`''` o `null`) cuenta como «sin criterio», y `'0'` como un valor más.

**Paginación.** Los buscadores que devuelven listas (`findByName`, `findByStreet`, `findBySurnameSound`, `findBySourceDirectory`, `findByBusinessName`, `findByBusinessType`, `search` y `getAll`, en las dos bases y en `PhoneDirectoryManagerV2`) aceptan `?int $limit = null, int $offset = 0` al final: `$limit` es el máximo de resultados (sin él, todos) y `$offset` cuántos saltar antes. El orden es el de siempre y los empates se desempatan por `id`, así que dos páginas seguidas nunca se pisan ni se saltan una fila. Una página se cuenta sobre **lo que el lector puede ver**: para el visitante, una página nunca sale corta porque la vista de privacidad descartó filas (para el propietario es un solo `LIMIT`/`OFFSET` en SQL; para el visitante se cuenta desde el principio, por trozos, hasta llenar la página). Un `$limit` menor que 1 o un `$offset` negativo lanzan `InvalidArgumentException`. En la línea de comandos, `phonedir search --limite=N --desde=N` (por tipo: con `--type=all` salen hasta N personas y hasta N empresas).

### Privacidad: personas que podrían estar vivas

Una entrada de guía no trae fecha de nacimiento, pero sí la fecha de la guía, y quien figura en una guía de un año *Y* era adulto entonces: nació, como mucho, en *Y* − 18. Se presume viva a una persona durante 110 años desde su nacimiento (la misma línea que `url-routing/`), así que una entrada solo se puede mostrar cuando *Y* − 18 + 110 ya pasó. En 2026 eso es todo hasta la guía de 1933: **las guías de 1934 a 1975, la mitad reciente del catálogo, quedan ocultas.**

```php
use PhoneDirectory\Privacy;

$visitante = Privacy::forVisitors();   // lo que se puede publicar (por omisión en todas partes)
$propietario = Privacy::forOwner();    // todo lo guardado: para quien tiene la base

$visitante->latestPublishableYear();   // 1933 (en 2026)
$visitante->mayBeAlive($entry);        // true para una entrada de es_1975_national
$visitante->filter($entries);          // solo las que se pueden mostrar, en su orden
```

Dónde se aplica:

- **`PhoneDirectoryPDODatabase`**: `findById`, `findByName`, `findByStreet`, `findByPhone`, `findBySurnameSound`, `findBySourceDirectory`, `search` y `getAll`. Un número de teléfono reusado en una edición posterior sigue encontrando la entrada antigua. Las filas que no se pueden mostrar por ningún motivo (una guía del catálogo demasiado reciente, o ninguna guía, sin defunción registrada) se dejan fuera ya en el `WHERE`, sin traerlas; el resto (por ejemplo un id fuera del catálogo, con el año en el id) lo decide `Privacy` en PHP. `count()` cuenta lo que el lector puede ver: todo para el propietario, solo lo que se muestra para el visitante (contar lo oculto le diría cuántas entradas recientes hay; lo mismo en la base de empresas). `update()`, `delete()` y `clear()` no cambian: ocultar es sobre lo que se muestra, no sobre lo que se guarda.
- **`JuridicalEntityPDODatabase`** (empresas): con la misma vista por omisión y en los mismos métodos (`findById`, `findByBusinessName`, `findByStreet`, `findByPhone`, `findByBusinessType`, `search`, `getAll`), oculta la empresa que **lleva un nombre de pila** en su nombre o razón social («Panadería Juan Pérez», «Chez Marie», «Jürgen Weber GmbH») cuando su guía es reciente o no tiene año: es el nombre, la dirección y el teléfono de una persona igual (issue #233). Las demás se muestran siempre. Los nombres salen de `GivenNames`: los nombres de pila más comunes entre 1930 y 1975 en los seis idiomas y los apellidos más comunes de cada uno (sin los que también son palabras corrientes, como «Flores», «Torres» o «Costa»), todo mirado junto sea cual sea el país. Un nombre que va justo después de «San», «Santa», «Saint», «St.» o «São» se salta, porque ese negocio lleva el nombre de un santo («Farmacia San José»). Es una heurística: se sigue escapando el apellido que no está en la lista, y se sigue ocultando de más la palabra que también es un nombre sin santo delante («Florería Rosa»).
- **`PhoneDirectoryManagerV2`**: contesta con lo que sus bases pueden mostrar.
- **`RecordLinker`**: `new RecordLinker(privacy: …)`. Descarta antes de enlazar toda entrada que pueda ser de una persona viva, porque unir a una persona de dos ediciones arma un perfil (dónde vivía, y cuándo) que ninguna guía tenía por sí sola.
- **`bin/phonedir`** usa la vista del propietario: quien corre el comando tiene la base. `--publico` muestra lo que vería un visitante (y lo dice al final), y `--hoy=AAAA-MM-DD` fija la fecha de referencia.

#### Una empresa que no es el nombre de una persona

Cuando el filtro oculta una empresa por error («Farmacia Rosa»: la flor, no una persona), el propietario puede marcarla como publicable, con el mismo criterio que la defunción: **una marca equivocada publica el nombre, la dirección y el teléfono de alguien vivo**, así que pide el comprobante.

```php
$propietario = new JuridicalEntityPDODatabase($dsn, privacy: Privacy::forOwner());

$propietario->markPublishable($id, 'Razón social: Farmacia Rosa, S.L. (Registro Mercantil de Madrid)');
$propietario->getPublishableEvidence($id);   // solo el propietario lo lee
$propietario->clearPublishable($id);         // la empresa vuelve a juzgarse por su nombre
```

- **Solo con la vista del propietario**; una base abierta para visitantes lanza `LogicException`. El comprobante es obligatorio (hasta 1000 caracteres: dónde se comprobó, no el documento) y no sale con la empresa.
- **`insert()` y `update()` no tocan la marca**, y `withPublishable()` solo sirve para razonar en memoria: la única forma de registrarla es `markPublishable()`.
- Las bases creadas antes reciben la columna (`publishable_evidence`) la próxima vez que se llama a `createTable()`.

```bash
php bin/phonedir search --name=farmacia --dsn=sqlite:madrid.sqlite        # [empresa #7] Farmacia Rosa | …
php bin/phonedir publishable 7 --evidence="Registro Mercantil de Madrid" --dsn=sqlite:madrid.sqlite
php bin/phonedir publishable 7 --clear --dsn=sqlite:madrid.sqlite
```

#### Una persona que murió

Si se sabe que la persona de una entrada murió, ya no es alguien que «podría estar viva» y un visitante puede ver su entrada aunque la guía sea reciente, **si murió hace más de 50 años** (`Privacy::YEARS_SINCE_DEATH`, el mismo plazo que `url-routing/`; la ley no fija ninguno). Se marca entrada por entrada, y **una marca equivocada publica la dirección y el teléfono de alguien que vive**, así que la base pide lo que otra persona necesita para comprobarla:

```php
$propietario = new PhoneDirectoryPDODatabase($dsn, privacy: Privacy::forOwner());

$propietario->markDeceased($id, 1975, 'Esquela, La Vanguardia, 12/03/1975');   // año y comprobante
$propietario->getDeceasedEvidence($id);                                         // solo el propietario lo lee
$propietario->clearDeceased($id);                                               // la entrada vuelve a seguir el año de su guía
```

- **Solo con la vista del propietario.** Una base abierta para visitantes (también la que se abre sin decir nada) lanza `LogicException` al marcar, quitar la marca o leer el comprobante.
- **El comprobante es obligatorio** (hasta 1000 caracteres: dónde consta, no el documento) y **el año tiene que ser verosímil**: entre 1800 y el año en curso, y no más de un año antes de la guía de la entrada (una defunción anterior sería otra persona con el mismo nombre). Si no, `InvalidArgumentException` y no queda ninguna marca.
- **Una muerte reciente oculta la entrada**, también la de una guía antigua que sin la marca se vería. Como solo se guarda el año, se cuentan años completos: en 2026 se ve a quien murió hasta 1975, y a quien murió en 1976, desde el 1 de enero de 2027. La marca se puede anotar igual; `phonedir deceased` avisa de que todavía no se ve.
- **El comprobante no forma parte de la entrada**: puede nombrar a parientes. El visitante ve solo el año (`getDeceasedYear()`, y `deceasedYear` en `toArray()`).
- **`update()` no toca la marca, e `insert()` no guarda una que traiga la entrada** (`withDeceasedYear()` solo sirve para razonar en memoria): la única forma de registrar una defunción es `markDeceased()`, con su comprobante.
- **También levanta el límite del enlazador**: las ediciones de una persona que murió se pueden enlazar, porque no arman el perfil de alguien vivo.
- Las bases creadas antes reciben las dos columnas (`deceased_year`, `deceased_evidence`) la próxima vez que se llama a `createTable()`.

```bash
php bin/phonedir search --name=garcia --dsn=sqlite:madrid.sqlite            # [persona #42] García Ruiz, José | …
php bin/phonedir deceased 42 --year=1975 --evidence="Esquela, La Vanguardia, 12/03/1975" --dsn=sqlite:madrid.sqlite
php bin/phonedir deceased 42 --clear --dsn=sqlite:madrid.sqlite
```

Qué ve entonces un visitante: nombre, dirección y teléfono de esa persona, con `† 1975`. **Lo que la marca no hace:** no muestra la entrada mientras otra que pueda estar viva (un pariente) tenga el mismo teléfono o la misma dirección, porque la guía de una persona recién fallecida puede ser la de una familia viva. Se muestra cuando esa otra también está marcada o cuando su guía es lo bastante antigua. Cuenta como «puede estar viva» cualquier entrada sin marca que no esté en una guía del catálogo lo bastante antigua (incluidas las de un id fuera del catálogo): se oculta de más, nunca de menos. No mira si comparten apellido, solo teléfono o dirección (sin distinguir mayúsculas, tildes, comas, las abreviaturas de `LinkText`, «n.º» ni «de la»: `C/ MAYOR, n.º 12` y `Calle Mayor 12` son la misma; el teléfono se compara sin signos ni prefijo internacional, ver `PhoneKey`); una entrada de una guía antigua nunca depende de esto. El propietario lo ve todo.

Límites, a propósito:

- **Una guía sin año conocido se oculta.** Sin fuente, o con un id fuera del catálogo que no trae un año de cuatro cifras (como `custom_1990_x`): no se sabe cuántos años tiene esa gente, y un error publica el teléfono de alguien que vive. Si el id trae dos años (`scan_1925_reimpresion_1985`), vale el más reciente. `url-routing/` hace lo contrario con las personas sin fechas, porque ahí los datos son de antepasados.
- **La edad mínima de 18 años es un supuesto.** Un abonado más joven (raro) quedaría fuera de lo que esta regla cubre.
- **Una empresa con un nombre de pila no se oculta si el nombre no está en la lista** («Panadería Torres»), y se oculta de más la que tiene una palabra que también es nombre sin título de santo («Farmacia Rosa», «Hotel Azucena»). Para esas, el propietario puede marcar la empresa como publicable (más abajo).
- **Qué es una empresa lo decide una lista corta de palabras** (`hotel`, `banco`, `Ltd`, `GmbH`…, por idioma) que solo se busca en el nombre, no en la calle ni en el teléfono. Un apellido que es una de esas palabras, escrito «APELLIDO, Nombre» (`BANK, Henry`), es una persona. La lista incluye también palabras de negocios de familia y de oficios que casi nadie tiene de apellido (`Smith & Sons`, `Hermanos García`, `Hnos.`, `Plumbing`, `Taller`, `Frères`, `Söhne`, `Fratelli`…). Lo que la lista no conoce se guarda como persona, con un apellido que no lo es: es el lado seguro para la privacidad (se oculta de más), pero ensucia la búsqueda fonética y el enlace de registros. Una palabra que muchos llevan de apellido (`Baker`, `Miller`) no entra en la lista, por el mismo motivo. Lo ya importado conserva su clasificación hasta que se vuelva a importar.

### PersonName / SurnameKeys — búsqueda fonética
Cada entrada guarda, junto con su apellido, dos claves fonéticas calculadas al insertarla: un código Soundex (sirve para cualquier idioma, encuentra variantes como Smith/Smyth) y una clave por idioma, basada en las reglas fonéticas específicas de cada uno, que encuentra confusiones que Soundex no ve (Valdez/Baldez en español). `findBySurnameSound()` busca por cualquiera de las dos.

### RecordLinker
Propone qué entradas de distintas ediciones de un directorio son probablemente la misma persona.

```php
use PhoneDirectory\RecordLinker;

$entries = array_merge(
    $db->findBySourceDirectory('es_1930_madrid'),
    $db->findBySourceDirectory('es_1975_national')
);

$links = (new RecordLinker())->link($entries);

foreach ($links as $link) {
    $link->earlier;   // PhoneDirectoryEntry de la edición más antigua
    $link->later;     // PhoneDirectoryEntry de la edición más reciente
    $link->score;      // 0.0 a 1.0
    $link->evidence;   // ["same given name", "same surname", "same address", ...]
}
```

Los candidatos comparten apellido (por sonido), país, y vienen de directorios distintos; un nombre de pila distinto (no solo una inicial) descarta el enlace. Una dirección distinta baja la puntuación pero no lo impide, ya que las familias se mudaban entre ediciones. El orden `earlier`/`later` usa el año del catálogo cuando el directorio está en él, o el año que aparezca en el propio id del directorio (`"custom_1990_x"`) cuando no lo está.

### PhoneDirectoryCatalog
Catálogo de referencia con 16 guías telefónicas históricas de 10 países (1878-1975).

```php
use PhoneDirectory\PhoneDirectoryCatalog;

$catalog = new PhoneDirectoryCatalog();
$catalog->get('es_1930_madrid');       // datos de un directorio concreto
$catalog->getByCountry('ES');
$catalog->getByYearRange(1900, 1950);
$catalog->getStatistics();
```

### PhoneDirectoryManagerV2
Coordinador de alto nivel que integra `MultiLanguagePhoneDirectoryParser` con dos bases de datos: una para personas naturales y otra para empresas.

El `PhoneDirectoryManager` anterior (v1, solo inglés y solo personas naturales) ya no existe: `PhoneDirectoryManagerV2` hace lo mismo para las personas naturales y además maneja empresas.

## Uso Básico

### 1. Instalación
Requiere PHP 8.1 o superior con `mbstring` y `pdo_sqlite` (o `pdo_mysql` / `pdo_pgsql`).
```bash
composer install   # enlaza también ../defamatory-content-review como dependencia
```
`defamatory-content-review/` tiene que estar **al lado** de `phone-directory/`: si copias solo esta carpeta a otra máquina, `composer install` falla con «Source path "../defamatory-content-review" is not found». Copia las dos juntas (`despliegue/desplegar-vps.sh` lo hace).

En Ubuntu 24.04, `php8.3-cli` no trae `mbstring` ni SQLite; en un servidor limpio hacen falta (los dos primeros paquetes están verificados en 24.04; para Composer, ver su instalador oficial):
```bash
sudo apt install php8.3-cli php8.3-mbstring php8.3-sqlite3 unzip
# con MySQL o PostgreSQL, en vez de SQLite: php8.3-mysql o php8.3-pgsql
```
El número de esos paquetes es el de la versión de PHP de la distribución (`php -v` te la dice). Lo anterior es de Ubuntu 24.04, que trae PHP 8.3; en Ubuntu 26.04 se espera PHP 8.5 y, con él, paquetes `php8.5-…` (sin verificar: aún no se ha probado el módulo en 26.04).

### 2. Crear base de datos e insertar datos
```php
use PhoneDirectory\Database\JuridicalEntityPDODatabase;
use PhoneDirectory\Manager\PhoneDirectoryManagerV2;
use PhoneDirectory\Parser\MultiLanguagePhoneDirectoryParser;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;

$dsn = 'sqlite:genealogy.db';
$manager = new PhoneDirectoryManagerV2(
    naturalDatabase: new PhoneDirectoryPDODatabase($dsn),
    juridicalDatabase: new JuridicalEntityPDODatabase($dsn)
);

$result = $manager->processFile('sample_directory.txt');   // idioma detectado automáticamente

// Para un directorio del catálogo, el parser toma el país y el id de origen de ahí
// y las entradas quedan asociadas a esa edición:
$manager = new PhoneDirectoryManagerV2(
    parser: MultiLanguagePhoneDirectoryParser::forCatalogDirectory('es_1930_madrid'),
    naturalDatabase: new PhoneDirectoryPDODatabase($dsn),
    juridicalDatabase: new JuridicalEntityPDODatabase($dsn)
);

echo "Insertadas: {$result['totalInserted']} entradas\n";
echo "Errores: {$result['errorCount']}\n";
```

### 3. Buscar información
```php
$people = $manager->findNaturalPeopleByName('ANDERSON');
$people = $manager->findNaturalPeopleBySurnameSound('Anderson'); // también encuentra variantes fonéticas
$byStreet = $manager->findByStreet('Main Street');   // ['natural' => [...], 'juridical' => [...]]
$byPhone = $manager->findByPhone('555-123-4567');    // ['natural' => ?entrada, 'juridical' => ?empresa]
$shops = $manager->findJuridicalEntitiesByType('farmacia');

$results = $manager->searchNaturalPeople([
    'name' => 'SMITH',
    'street' => 'Avenue'
]);
```

### 4. Gestionar datos
```php
use PhoneDirectory\Entity\PhoneDirectoryEntry;

$entry = new PhoneDirectoryEntry(
    fullName: 'WILSON, Charles',
    countryCode: 'US',
    street: '913 Oak Street',
    phoneNumber: '555-456-7890'
);
$id = $manager->addNaturalPerson($entry);

$entry->setId($id);
$manager->updateNaturalPerson($entry);

$manager->deleteNaturalPerson($id);

echo "Total: {$manager->getTotalCount()}";
print_r($manager->getStatistics());
```

Hay ejemplos completos y ejecutables en `examples/` (los ejecuta `ExamplesRunTest`).

## Herramienta de línea de comandos

`bin/phonedir` cubre los usos más comunes (importar, buscar, ver estadísticas, enlazar registros entre ediciones, consultar el catálogo) sin escribir código PHP. Detecta personas y empresas automáticamente y funciona con SQLite, MySQL/MariaDB o PostgreSQL.

```bash
php bin/phonedir import directorio.txt --catalog=es_1930_madrid --dsn=sqlite:madrid.sqlite
php bin/phonedir search --name=garcia --dsn=sqlite:madrid.sqlite
php bin/phonedir search --surname-sound=valdez --language=es --dsn=sqlite:madrid.sqlite
php bin/phonedir stats --dsn=sqlite:madrid.sqlite
php bin/phonedir link --sources=es_1930_madrid,es_1975_national --dsn=sqlite:madrid.sqlite
php bin/phonedir catalog list --country=ES
php bin/phonedir catalog show es_1930_madrid
php bin/phonedir help
```

`--catalog=<id>` toma el país y el id de origen de un directorio ya listado en el catálogo (el idioma se detecta, o se fija con `--language`); para un archivo propio, se usan `--country` y `--source` en su lugar. Ver `php bin/phonedir help` para todas las opciones.

`search` muestra el id de cada persona (`[persona #42]`), que es el que usa `deceased`. `search` y `link` muestran todo lo guardado. Con `--publico` muestran solo lo que vería un visitante (sin las guías que pueden incluir personas vivas) y lo dicen al final:

```bash
php bin/phonedir search --name=garcia --publico --dsn=sqlite:madrid.sqlite
php bin/phonedir link --sources=es_1930_madrid,es_1975_national --publico --dsn=sqlite:madrid.sqlite   # 0 enlaces: 1975 está oculta
```

## Formato de Archivo TXT

El parser acepta dos formatos, línea por línea, sin necesidad de indicarlo:

**Un campo por línea:**
```
NOMBRE, Apellido
Dirección (calle)
Número de teléfono (opcional)

NOMBRE2, Apellido2
Dirección 2
Número de teléfono (opcional)

------- (separador opcional: líneas de -, =, _ o *)

NOMBRE3, Apellido3
Dirección 3
```

**Una entrada por línea** (con línea de puntos, comas, tabulaciones o espacios como separador):
```
SMITH John 12 Oak St ........ 555-111-2222
JONES, Mary, 40 Elm Road, 555-333-4444
```

**Reglas:**
- Nombre y calle son obligatorios; el teléfono es opcional
- Líneas en blanco, o de puntuación repetida, separan entradas en el formato de varias líneas
- Los números telefónicos y las calles se detectan automáticamente

## Estructura de Base de Datos

La tabla `phone_directory` contiene:

```
id                    INTEGER PRIMARY KEY
full_name             TEXT NOT NULL       -- nombre normalizado (para mostrar)
raw_name              TEXT                -- texto original, tal como se transcribió
language              TEXT                -- idioma usado para separar nombre/apellidos
country_code          TEXT NOT NULL       -- ISO 3166-1 alpha-2
zone                  TEXT
city                  TEXT
street                TEXT NOT NULL
phone_number          TEXT
source_directory_id   TEXT                -- id del directorio de origen (catálogo o propio)
source_line           INTEGER             -- línea del archivo donde empieza la entrada
surname_soundex       TEXT                -- clave fonética (búsqueda de variantes)
surname_phonetic      TEXT                -- clave fonética por idioma
full_name_folded      TEXT                -- copia en minúsculas y sin acentos, para buscar
street_folded         TEXT                -- copia en minúsculas y sin acentos, para buscar
street_key            TEXT                -- la calle con sus abreviaturas unificadas, para saber si dos entradas comparten dirección
phone_key             TEXT                -- el teléfono sin signos ni prefijo, para saber si dos entradas lo comparten
deceased_year         INTEGER             -- año en que murió, si alguien lo comprobó (markDeceased)
deceased_evidence     TEXT                -- dónde consta; solo lo lee el propietario
record_date           DATETIME
created_at            DATETIME
updated_at            DATETIME
```

`juridical_entities` tiene la misma estructura de procedencia geográfica (`country_code`, `source_directory_id`, `source_line`) y de búsqueda sin acentos (`business_name_folded`, `street_folded`), además de `business_name`, `legal_name`, `business_type`.

Las columnas `raw_name`/`surname_soundex`/`full_name_folded`/`deceased_year` (y sus equivalentes) se agregan automáticamente, junto con sus índices, la primera vez que `createTable()` se ejecuta sobre una tabla creada con una versión anterior de este módulo.

## Pruebas

```bash
./vendor/bin/phpunit
```

Las pruebas cruzadas contra MySQL/MariaDB y PostgreSQL (`CrossDatabase*Test`) se saltan si no hay servidor configurado; para incluirlas:

```bash
PHONEDIR_PGSQL_DSN="pgsql:host=127.0.0.1;dbname=phonedir_test;user=postgres" \
PHONEDIR_MYSQL_DSN="mysql:host=127.0.0.1;dbname=phonedir_test;charset=utf8mb4" \
PHONEDIR_MYSQL_USER=usuario PHONEDIR_MYSQL_PASSWORD=contraseña \
./vendor/bin/phpunit
```

El análisis estático (PHPStan, nivel 9; configuración en `phpstan.neon.dist`) también lo corre la CI, en PHP 8.1 a 8.5:

```bash
phpstan analyse
```

PHPStan no es una dependencia del proyecto: se instala aparte (por ejemplo `composer global require phpstan/phpstan:^2.1`) y la CI lo trae con `shivammathur/setup-php`. Revisa `src/`, `bin/` (incluido `bin/phonedir`) y `examples/`, no los tests.

Los ports a Python y Java (`ports/`) tienen sus propios tests; ver `docs/PROJECT_COMPLETION_REPORT.md`. Leen las guías con las mismas reglas que el parser de PHP: las de calle por idioma (incluida `C/`, y «Dr.» y «St.» al abrir un nombre), la lectura de un bloque de líneas (palabras partidas con guion, varios registros sin línea en blanco, la calle sin palabra que cede ante una con palabra), las entradas de una sola línea, los teléfonos (los formatos de cada idioma, la central con nombre, la corrección de dígitos del OCR, el teléfono en la línea del nombre) y la detección de negocios. Corren además el mismo conjunto de evaluación que el parser de PHP (`tests/fixtures/parser-evaluation.json`): todo caso tiene que salir bien, salvo los que lista `ports/fallas-conocidas.txt`, que tienen que seguir fallando (hoy ninguno: la lista está vacía). Si agregas un caso al conjunto y los puertos no lo resuelven, va a esa lista; si un cambio en un puerto arregla uno, sale de ella.

**Paridad entre los tres parsers.** Además del conjunto de evaluación (que dice lo que es *correcto*), `tests/fixtures/parser-paridad.json` guarda lo que el parser de PHP da hoy en más de 700 entradas: más de 150 escritas a mano (`tests/fixtures/parser-paridad-entradas.json`, líneas inventadas de OCR en los seis idiomas) y 600 mezclas al azar con semilla fija (`ParityCorpus`). Los puertos de Python y Java tienen que dar exactamente lo mismo en todas, y el parser de PHP no puede lanzar una excepción con ninguna ni con líneas enormes, UTF-8 inválido o comillas tipográficas (`ParityCorpusTest`). Si cambias el parser de PHP, `php bin/generar-corpus-paridad.php` rehace el archivo (`--comprobar` solo dice si está al día); los puertos fallan hasta que sigan el cambio. Así se encontraron las diferencias de #632.

### Listas de palabras

Las palabras de calle, los sufijos alemanes, las abreviaturas que abren un nombre («Dr.», «St.»), las palabras que detectan un idioma y las que nombran un negocio están en **un solo archivo**, `data/palabras.json`, y de ahí se escriben en el parser de PHP (`StreetRules`, `LanguageDetector`, `BusinessTypeDetector`) y en los puertos a Python y Java, entre líneas `BEGIN generated: palabras/…` y `END generated: palabras/…`. No se editan a mano en esos archivos:

```bash
# cambia data/palabras.json, y luego:
php bin/generar-palabras.php              # reescribe las regiones desactualizadas
php bin/generar-palabras.php --comprobar  # solo dice cuáles lo están (sale con 1); como --comprobar de Listado-colores/
```

`WordListSyncTest` (que corre la CI con el resto de las pruebas) falla si una región no coincide con el JSON, o si el JSON es incoherente (un idioma que no está en `idiomas`, una palabra repetida o en mayúsculas, una abreviatura que no es palabra de calle). Las reglas que no son listas de palabras (las expresiones regulares, como la de «Via Roma 10» o las de teléfono) siguen escritas a mano en cada lenguaje, y el conjunto de evaluación avisa si se desfasan.

### Cuánto acierta el parser

`tests/fixtures/parser-evaluation.json` es un conjunto fijo de guías cortas en los seis idiomas, cada una con lo que una persona leería en ella (nombre, calle, teléfono, persona o empresa). `bin/evaluate-parser.php` pasa `MultiLanguagePhoneDirectoryParser` por esos casos y dice cuántos salen bien, cuántas entradas encuentra y cuántas de ellas son correctas, y qué sigue fallando, agrupado por causa:

```bash
php bin/evaluate-parser.php            # resumen
php bin/evaluate-parser.php --detail   # además, lo esperado y lo obtenido en cada caso que falla
```

Los casos que el parser todavía resuelve mal están marcados con `falla_conocida` y su motivo. `ParserEvaluationTest` (y el script, que corre también en la CI) exige que los demás salgan exactamente como dice el conjunto y que los marcados sigan fallando: un cambio que arregla uno tiene que quitarle la marca, y uno que rompe otro no pasa. Para medir una mejora, agrega primero los casos que la muestran.

## API Completa

### PhoneDirectoryParser / MultiLanguagePhoneDirectoryParser

- `__construct(string $countryCode = 'US', ?string $sourceDirectoryId = null)`
- `static forCatalogDirectory(string $directoryId): self` — toma el país del catálogo
- `parseFile(string $filePath): array`
- `parseFileInBatches(string $filePath, int $batchSize = 1000): \Generator` (`MultiLanguagePhoneDirectoryParser` recibe además `?string $language`): entrega las entradas de a `$batchSize` sin guardarlas, así que la memoria no crece con el archivo; ver «Consideraciones de Rendimiento»
- `parseContent(string $content): array` (`MultiLanguagePhoneDirectoryParser` recibe además `?string $language`)
- `getEntries(): array`, `getErrors(): array`
- `getEntriesCount(): int`, `getErrorsCount(): int` (solo `PhoneDirectoryParser`)
- `getDetectedLanguage(): string`, `getNaturalPeople(): array`, `getJuridicalEntities(): array` (solo `MultiLanguagePhoneDirectoryParser`)
- `reset(): void`

### PhoneDirectoryPDODatabase

- `__construct(string $dsn = 'sqlite::memory:', ?string $username = null, ?string $password = null)`
- `connect(): void`, `disconnect(): void`, `isConnected(): bool`
- `createTable(): void` — crea o migra la tabla, y recalcula columnas derivadas para filas existentes
- `insert(PhoneDirectoryEntry): int`, `insertBatch(array): int`
- `findById(int): ?PhoneDirectoryEntry`
- `findByName(string): array`, `findByStreet(string): array`, `findByPhone(string): ?PhoneDirectoryEntry`
- `findBySurnameSound(string $surname, ?string $language = null): array`
- `findBySourceDirectory(string): array`
- `getAll(): array`
- `update(PhoneDirectoryEntry): bool`, `delete(int): bool`
- `count(): int`
- `search(array): array`
- `clear(): bool`

## Consideraciones de Rendimiento

`php bin/benchmark.php [entradas]` mide parseo, inserción y búsquedas; los resultados y proyecciones están en `docs/ESTIMATES_AND_SCALABILITY.md`.

Para directorios telefónicos grandes:
- `parseFile()` lee el archivo línea a línea, pero devuelve todas las entradas juntas (~1,8 KB de memoria por entrada). Para archivos grandes, `parseFileInBatches()` las entrega de a lotes y la memoria queda plana (con 400 000 entradas: pico de 6 MB, frente a 716 MB de `parseFile()`, con la misma velocidad). `PhoneDirectoryManagerV2::processFile()` y `phonedir import` ya lo usan: guardan de a `$batchSize` entradas (`--lote=N`, por defecto 5000), cada lote en su propia transacción, así que si la importación se corta a la mitad los lotes anteriores quedan guardados (se repite con `--clear`)
- Usar base de datos en archivo (o MySQL/PostgreSQL) en lugar de SQLite en memoria
- Usar `insertBatch()` para inserciones masivas (una transacción y una sentencia preparada para todo el lote)
- `RecordLinker` agrupa internamente por apellido, país e inicial del nombre antes de comparar pares, para que enlazar apellidos muy comunes siga siendo rápido
- Considerar particionamiento de datos por período o región

## Limitaciones conocidas

- Solo se extrae el número de calle de la dirección completa; no hay descomposición de piso/apartamento
- No se valida que un número de teléfono sea real, solo que tenga un formato reconocido (por fines genealógicos)
- El formato de una entrada por línea asume, sin coma, que el apellido va primero (la convención de este proyecto); un formato de nombre-primero sin coma no se reconoce
- Un tratamiento (Mrs., Dr...) insertado en medio de un nombre sin coma, en el formato de una entrada por línea, no se separa correctamente
- Con "viuda de" o "widow of", solo se guarda el tratamiento; el nombre del marido que sigue no se vuelve a separar en nombre/apellido
- Ver «Privacidad: personas que podrían estar vivas» para lo que la base no devuelve por omisión y por qué
- La detección automática de idioma es una heurística por palabras clave; con muy poco texto, o en un idioma no soportado, puede fallar (siempre se puede indicar el idioma explícitamente). «Via» cuenta como italiano solo con la forma «Via Roma 10» (al principio de la línea y con el número al final), porque también existe en inglés
- Los dos parsers leen cada bloque con `BlockReader`, que mira cada línea una sola vez (`LineFacts`). Separa dos registros seguidos sin línea en blanco cuando el primero ya tiene nombre y calle y la línea siguiente al nuevo nombre (también un nombre junto a su teléfono) es una calle; una línea de ciudad o una nota después del teléfono se quedan en su registro. Si el segundo registro no trae calle justo después del nombre, los dos se siguen leyendo como uno. Una calle sin palabra de calle cede ante una con palabra que venga después en el mismo registro («Luis Sur / División 2 / Calle Mayor 5» da «Calle Mayor 5»)
- Los casos de `tests/fixtures/parser-evaluation.json` marcados con `falla_conocida` documentan lo que el parser multilingüe todavía no resuelve (hoy no queda ninguno: para medir algo nuevo, agrega primero los casos que lo muestran)
- En una sola línea sin separadores, la calle con el número al final necesita una palabra de calle (`Calle`, `Via`, `-straße`...) y al menos dos palabras de nombre antes; si no, se corta en el primer dígito como en inglés

## Licencia

MIT

## Documentación (`docs/`)

| Archivo | Qué trae |
|---|---|
| `ARCHITECTURE.md` | Diagramas de arquitectura y flujo, y los índices de la base |
| `PROJECT_COMPLETION_REPORT.md` | Estado del proyecto, CI y pendientes |
| `ESTIMATES_AND_SCALABILITY.md` | Rendimiento medido y proyecciones de volumen |
| `ERRORES_ENCONTRADOS.md` | Los 14 errores de la revisión estática: su estado, dónde se corrigieron y qué prueba los cubre |
