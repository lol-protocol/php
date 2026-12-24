<?php

declare(strict_types=1);

/**
 * Los datos fijos con los que bin/recrear_con_datos_de_ejemplo.php inventa clientes, boletas y pagos de ejemplo:
 * nombres, dominios, ciudades, idiomas y los pesos con que se sortean paises, canales, metodos de pago y generos.
 * Son solo de desarrollo; no los usa la app.
 */

return [
    'nombresPila' => ['Lucia', 'Mateo', 'Sofia', 'Diego', 'Valentina', 'Santiago', 'Camila', 'Emilio',
        'Martina', 'Nicolas', 'Renata', 'Sebastian', 'Paula', 'Joaquin', 'Daniela', 'Andres',
        'Isabella', 'Gabriel', 'Fernanda', 'Tomas', 'Antonia', 'Rodrigo', 'Carla', 'Ignacio',
        'Victoria', 'Emiliano', 'Regina', 'Alejandro', 'Ximena', 'Bruno'],
    'apellidos' => ['Garcia', 'Rodriguez', 'Martinez', 'Fernandez', 'Lopez', 'Gonzalez', 'Perez',
        'Sanchez', 'Ramirez', 'Torres', 'Flores', 'Diaz', 'Vargas', 'Castro', 'Ortiz',
        'Silva', 'Rojas', 'Medina', 'Herrera', 'Nunez'],
    // Bajo .example, reservado (RFC 2606): Cobranza enlaza cada email con mailto:, y uno de gmail.com podia ser de una persona real.
    'dominios' => ['acme.example', 'globalcorp.example', 'nimbus.example', 'vertice.example', 'delta-soft.example', 'correo.example'],
    'segmentos' => ['starter', 'pro', 'enterprise'],
    'conceptos' => ['Suscripcion mensual', 'Licencia anual', 'Implementacion', 'Soporte premium', 'Consultoria'],
    'canalPesos' => ['organico' => 35, 'ads' => 25, 'referido' => 20, 'redes_sociales' => 15, 'email' => 5],
    'metodoPesos' => ['transferencia' => 50, 'tarjeta' => 35, 'efectivo' => 15],
    // Subconjunto de paises usado para generar personas de ejemplo (el catalogo
    // completo de ~200 lo carga la migracion 005 y queda disponible igual para los
    // formularios de alta).
    'ciudadesPorPais' => [
        'MX' => ['Ciudad de Mexico', 'Guadalajara', 'Monterrey'],
        'CO' => ['Bogota', 'Medellin'],
        'AR' => ['Buenos Aires', 'Cordoba'],
        'CL' => ['Santiago'],
        'PE' => ['Lima'],
        'ES' => ['Madrid', 'Barcelona'],
        'US' => ['Miami', 'Los Angeles', 'Nueva York'],
        'BR' => ['Sao Paulo', 'Rio de Janeiro'],
        'EC' => ['Quito', 'Guayaquil'],
        'UY' => ['Montevideo'],
        'GT' => ['Ciudad de Guatemala'],
        'DO' => ['Santo Domingo'],
        'PA' => ['Ciudad de Panama'],
        'VE' => ['Caracas'],
        'PY' => ['Asuncion'],
        'BO' => ['La Paz'],
        'CA' => ['Toronto', 'Vancouver'],
        'FR' => ['Paris'],
        'DE' => ['Berlin', 'Munich'],
        'GB' => ['Londres'],
        'IT' => ['Roma', 'Milan'],
        'IN' => ['Bombay', 'Delhi'],
        'JP' => ['Tokio'],
        'CN' => ['Shanghai', 'Pekin'],
        'AU' => ['Sidney'],
        'ZA' => ['Johannesburgo'],
        'NG' => ['Lagos'],
        'PH' => ['Manila'],
    ],
    'idiomaPorPais' => [
        'MX' => 'Espanol', 'CO' => 'Espanol', 'AR' => 'Espanol', 'CL' => 'Espanol', 'PE' => 'Espanol',
        'ES' => 'Espanol', 'EC' => 'Espanol', 'UY' => 'Espanol', 'GT' => 'Espanol', 'DO' => 'Espanol',
        'PA' => 'Espanol', 'VE' => 'Espanol', 'PY' => 'Espanol', 'BO' => 'Espanol',
        'US' => 'Ingles', 'CA' => 'Ingles', 'GB' => 'Ingles', 'AU' => 'Ingles',
        'IN' => 'Ingles', 'ZA' => 'Ingles', 'NG' => 'Ingles', 'PH' => 'Ingles',
        'BR' => 'Portugues', 'FR' => 'Frances', 'DE' => 'Aleman', 'IT' => 'Italiano',
        'JP' => 'Japones', 'CN' => 'Chino',
    ],
    'paisPesos' => [
        'MX' => 22, 'CO' => 13, 'AR' => 10, 'CL' => 8, 'PE' => 7, 'ES' => 8, 'US' => 7, 'BR' => 5,
        'EC' => 2, 'UY' => 2, 'GT' => 2, 'DO' => 2, 'PA' => 1, 'VE' => 2, 'PY' => 1, 'BO' => 1,
        'CA' => 2, 'FR' => 2, 'DE' => 2, 'GB' => 2, 'IT' => 1,
        'IN' => 1, 'JP' => 1, 'CN' => 1, 'AU' => 1, 'ZA' => 1, 'NG' => 1, 'PH' => 1,
    ],
    'generoPesos' => ['Femenino' => 48, 'Masculino' => 48, 'No especifica' => 4],
];
