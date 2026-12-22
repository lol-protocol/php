<?php

namespace PhoneDirectory;

/**
 * Las listas de GivenNames: nombres de pila y apellidos comunes de los seis idiomas (plegados como TextFolding::fold(),
 * en minúsculas y sin tildes) y los títulos de santo tras los que un nombre no cuenta. Solo datos.
 */
final class GivenNameLists
{
    public const NAMES = [
        'es' => [
            'juan', 'jose', 'antonio', 'manuel', 'francisco', 'luis', 'carlos', 'jesus', 'miguel', 'pedro',
            'angel', 'rafael', 'fernando', 'jorge', 'alberto', 'ramon', 'enrique', 'andres', 'pablo', 'javier',
            'ricardo', 'eduardo', 'sergio', 'raul', 'alfonso', 'julio', 'mario', 'roberto', 'victor', 'hector',
            'arturo', 'ernesto', 'guillermo', 'gonzalo', 'ignacio', 'joaquin', 'agustin', 'tomas', 'santiago', 'diego',
            'maria', 'carmen', 'josefa', 'isabel', 'ana', 'dolores', 'pilar', 'teresa', 'rosa', 'mercedes',
            'concepcion', 'francisca', 'antonia', 'lucia', 'elena', 'cristina', 'marta', 'laura', 'beatriz', 'julia',
            'rosario', 'luisa', 'margarita', 'gloria', 'silvia', 'patricia', 'raquel', 'veronica', 'monica', 'susana',
            'ines', 'alicia', 'victoria', 'consuelo', 'amparo', 'esperanza', 'soledad', 'luz', 'paz', 'eva',
        ],
        'en' => [
            'john', 'william', 'james', 'george', 'charles', 'robert', 'joseph', 'frank', 'edward', 'thomas',
            'henry', 'walter', 'harry', 'arthur', 'albert', 'fred', 'frederick', 'richard', 'david', 'paul',
            'donald', 'kenneth', 'ronald', 'raymond', 'harold', 'jack', 'peter', 'michael', 'samuel', 'benjamin',
            'mary', 'margaret', 'helen', 'elizabeth', 'dorothy', 'ruth', 'anna', 'mildred', 'alice', 'florence',
            'ethel', 'lillian', 'edna', 'gladys', 'frances', 'betty', 'jean', 'doris', 'shirley', 'barbara',
            'patricia', 'joan', 'nancy', 'joyce', 'irene', 'grace', 'sarah', 'emma', 'lucy', 'annie',
        ],
        'fr' => [
            'jean', 'pierre', 'jacques', 'michel', 'andre', 'louis', 'rene', 'marcel', 'henri', 'paul',
            'georges', 'roger', 'robert', 'joseph', 'claude', 'bernard', 'francois', 'raymond', 'maurice', 'lucien',
            'marie', 'jeanne', 'marguerite', 'germaine', 'louise', 'suzanne', 'madeleine', 'yvonne', 'helene', 'simone',
            'denise', 'odette', 'paulette', 'jacqueline', 'monique', 'francoise', 'nicole', 'colette', 'josette', 'genevieve',
        ],
        'pt' => [
            'joao', 'jose', 'antonio', 'manuel', 'francisco', 'joaquim', 'luis', 'carlos', 'paulo', 'pedro',
            'fernando', 'jorge', 'mario', 'armando', 'alberto', 'artur', 'sebastiao', 'raimundo', 'sergio', 'rui',
            'maria', 'ana', 'rosa', 'francisca', 'antonia', 'teresa', 'isabel', 'conceicao', 'fatima', 'lucia',
            'helena', 'margarida', 'gloria', 'luisa', 'aparecida', 'rita', 'graca', 'celeste', 'amelia', 'olga',
        ],
        'de' => [
            'hans', 'karl', 'heinz', 'peter', 'walter', 'werner', 'gerhard', 'helmut', 'kurt', 'otto',
            'wilhelm', 'friedrich', 'herbert', 'horst', 'ernst', 'heinrich', 'paul', 'fritz', 'josef', 'franz',
            'gunter', 'klaus', 'manfred', 'rolf', 'dieter', 'jurgen', 'wolfgang', 'erich', 'hermann', 'ludwig',
            'maria', 'anna', 'gertrud', 'elisabeth', 'ursula', 'erika', 'hildegard', 'ilse', 'irmgard', 'helga',
            'margarete', 'ingrid', 'gisela', 'liselotte', 'ruth', 'charlotte', 'renate', 'hannelore', 'martha', 'frieda',
        ],
        'it' => [
            'giuseppe', 'giovanni', 'antonio', 'mario', 'luigi', 'francesco', 'angelo', 'vincenzo', 'pietro', 'salvatore',
            'carlo', 'franco', 'domenico', 'bruno', 'paolo', 'michele', 'giorgio', 'aldo', 'sergio', 'luciano',
            'giuliano', 'renato', 'umberto', 'enzo', 'alberto', 'roberto', 'giancarlo', 'gino', 'nicola', 'raffaele',
            'maria', 'anna', 'giuseppina', 'rosa', 'angela', 'giovanna', 'teresa', 'lucia', 'carmela', 'caterina',
            'francesca', 'antonietta', 'rita', 'franca', 'giulia', 'elena', 'luisa', 'concetta', 'assunta', 'carla',
        ],
    ];

    /**
     * Common surnames per language, folded like NAMES. Only the ones that are not also everyday words: a list of
     * surnames that hid every "Flores", "Costa" or "Torres" would hide shops that are named after a flower, a coast
     * or a tower.
     */
    public const SURNAMES = [
        'es' => [
            'garcia', 'rodriguez', 'martinez', 'lopez', 'gonzalez', 'hernandez', 'perez', 'sanchez', 'ramirez', 'fernandez',
            'gomez', 'diaz', 'alvarez', 'jimenez', 'munoz', 'gutierrez', 'ruiz', 'navarro', 'dominguez', 'mendoza',
            'guerrero', 'vargas', 'aguilar', 'molina', 'rojas',
        ],
        'en' => [
            'smith', 'johnson', 'williams', 'jones', 'davis', 'wilson', 'anderson', 'taylor', 'moore', 'jackson',
            'thompson', 'harris', 'clark', 'lewis', 'walker', 'robinson', 'edwards', 'campbell', 'mitchell', 'turner',
        ],
        'fr' => [
            'martin', 'bernard', 'dubois', 'durand', 'moreau', 'lefebvre', 'bertrand', 'girard', 'dupont', 'lambert',
            'rousseau',
        ],
        'pt' => [
            'silva', 'oliveira', 'souza', 'pereira', 'rodrigues', 'ferreira', 'alves', 'ribeiro', 'carvalho', 'gomes',
            'almeida', 'nascimento', 'barbosa', 'cardoso', 'teixeira',
        ],
        'de' => [
            'muller', 'mueller', 'schmidt', 'schneider', 'fischer', 'weber', 'meyer', 'meier', 'maier', 'wagner',
            'becker', 'schulz', 'hoffmann', 'hofmann', 'schafer', 'wolf', 'schroder', 'neumann', 'kruger', 'hartmann',
            'schmitt', 'krause', 'lehmann', 'herrmann',
        ],
        'it' => [
            'rossi', 'russo', 'ferrari', 'esposito', 'bianchi', 'romano', 'colombo', 'ricci', 'marino', 'giordano',
            'mancini', 'rizzo', 'lombardi', 'moretti', 'barbieri', 'santoro', 'mariani', 'rinaldi', 'caruso', 'ferraro',
            'martini', 'longo', 'martinelli', 'lombardo', 'coppola',
        ],
    ];

    /**
     * The titles of a saint, folded: the name right after one belongs to the saint ("San José", "Saint Joseph",
     * "St. Mary"), not to a person who may be alive.
     */
    public const SAINT_TITLES = ['san', 'santa', 'santo', 'sao', 'saint', 'sainte', 'st', 'sankt'];
}
