<?php

declare(strict_types=1);

/**
 * SOLO DESARROLLO: borra toda la base, la reconstruye con las migraciones y
 * carga datos de ejemplo reproducibles. El catalogo de paises y monedas no es
 * un dato de ejemplo: lo trae la migracion 005, igual que en produccion.
 * Uso: APP_ENV=dev php bin/recrear_con_datos_de_ejemplo.php
 * Variables de conexion: DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD.
 *
 * Para crear o actualizar el esquema de una base con datos reales, sin
 * tocarlos, esta bin/migrar.php.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Nucleo\Config;
use App\Nucleo\Database;
use App\Dominio\Dinero;
use App\Dominio\MayoriaDeEdad;
use App\Dominio\RangoEdad;
use App\Nucleo\Migrador;

// Borra todo lo que haya en la base: que no pueda correr por accidente contra
// produccion por haberse olvidado de una variable.
if (!Config::esDesarrollo()) {
    fwrite(STDERR, "recrear_con_datos_de_ejemplo.php borra TODA la base y la regenera con datos de ejemplo: solo corre con APP_ENV=dev.\n"
        . "Para crear o actualizar el esquema sin tocar datos: php bin/migrar.php\n");
    exit(1);
}

// Todo el azar del seed sale de mt_rand() y sus derivados (array_rand, shuffle):
// mt_srand() los hace repetibles, asi que la misma fecha da siempre los mismos
// clientes, boletas y pagos. random_int() y random_bytes() no se pueden sembrar
// y romperian eso sin avisar (lo vigila tests/Unit/SeedReproducibleTest.php).
mt_srand(2024);

$pdo = Database::connection();

// Todas las tablas del esquema, incluida la de control de migraciones, asi
// las migraciones vuelven a correr desde la 001 sobre una base vacia. Las
// vistas caen con el CASCADE de las tablas de las que dependen.
foreach ($pdo->query("SELECT tablename FROM pg_tables WHERE schemaname = 'public'")->fetchAll(PDO::FETCH_COLUMN) as $tabla) {
    $pdo->exec('DROP TABLE IF EXISTS "' . str_replace('"', '""', (string) $tabla) . '" CASCADE');
}
(new Migrador())->aplicar();

const DIA = 86400;
$hoy = new DateTimeImmutable('today');

function fecha(DateTimeImmutable $d): string
{
    return $d->format('Y-m-d');
}

function diasAleatorios(DateTimeImmutable $desde, int $maxDias): DateTimeImmutable
{
    return $desde->modify('+' . mt_rand(0, max(0, $maxDias)) . ' days');
}

/** @param array<string,float> $pesos */
function eleccionPonderada(array $pesos): string
{
    $total = array_sum($pesos);
    $r = mt_rand() / mt_getrandmax() * $total;
    $acum = 0.0;
    foreach ($pesos as $clave => $peso) {
        $acum += $peso;
        if ($r <= $acum) {
            return $clave;
        }
    }
    return (string) array_key_last($pesos);   // $pesos nunca viene vacio
}

$nombresPila = ['Lucia', 'Mateo', 'Sofia', 'Diego', 'Valentina', 'Santiago', 'Camila', 'Emilio',
    'Martina', 'Nicolas', 'Renata', 'Sebastian', 'Paula', 'Joaquin', 'Daniela', 'Andres',
    'Isabella', 'Gabriel', 'Fernanda', 'Tomas', 'Antonia', 'Rodrigo', 'Carla', 'Ignacio',
    'Victoria', 'Emiliano', 'Regina', 'Alejandro', 'Ximena', 'Bruno'];
$apellidos = ['Garcia', 'Rodriguez', 'Martinez', 'Fernandez', 'Lopez', 'Gonzalez', 'Perez',
    'Sanchez', 'Ramirez', 'Torres', 'Flores', 'Diaz', 'Vargas', 'Castro', 'Ortiz',
    'Silva', 'Rojas', 'Medina', 'Herrera', 'Nunez'];
$dominios = ['acme.com', 'globalcorp.com', 'nimbus.io', 'vertice.mx', 'delta-soft.com', 'gmail.com'];

function nombreUnico(array $usados, array $pila, array $apellidos): array
{
    do {
        $nombre = $pila[array_rand($pila)] . ' ' . $apellidos[array_rand($apellidos)];
    } while (isset($usados[$nombre]));
    return [$nombre, $nombre . ' ' . $apellidos[array_rand($apellidos)]];
}

$emailsUsados = [];
function emailUnico(string $nombre, array $dominios, array &$emailsUsados): string
{
    $base = strtolower(str_replace(' ', '.', $nombre));
    $base = strtr($base, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
    $dominio = $dominios[array_rand($dominios)];
    $email = $base . '@' . $dominio;
    $i = 1;
    while (isset($emailsUsados[$email])) {
        $email = $base . $i . '@' . $dominio;
        $i++;
    }
    $emailsUsados[$email] = true;
    return $email;
}

$segmentos = ['starter', 'pro', 'enterprise'];
$conceptos = ['Suscripcion mensual', 'Licencia anual', 'Implementacion', 'Soporte premium', 'Consultoria'];
$canalPesos = ['organico' => 35, 'ads' => 25, 'referido' => 20, 'redes_sociales' => 15, 'email' => 5];
$metodoPesos = ['transferencia' => 50, 'tarjeta' => 35, 'efectivo' => 15];

// Subconjunto de paises usado para generar personas de ejemplo (el catalogo
// completo de ~200 lo carga la migracion 005 y queda disponible igual para los
// formularios de alta).
$ciudadesPorPais = [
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
];
$idiomaPorPais = [
    'MX' => 'Espanol', 'CO' => 'Espanol', 'AR' => 'Espanol', 'CL' => 'Espanol', 'PE' => 'Espanol',
    'ES' => 'Espanol', 'EC' => 'Espanol', 'UY' => 'Espanol', 'GT' => 'Espanol', 'DO' => 'Espanol',
    'PA' => 'Espanol', 'VE' => 'Espanol', 'PY' => 'Espanol', 'BO' => 'Espanol',
    'US' => 'Ingles', 'CA' => 'Ingles', 'GB' => 'Ingles', 'AU' => 'Ingles',
    'IN' => 'Ingles', 'ZA' => 'Ingles', 'NG' => 'Ingles', 'PH' => 'Ingles',
    'BR' => 'Portugues', 'FR' => 'Frances', 'DE' => 'Aleman', 'IT' => 'Italiano',
    'JP' => 'Japones', 'CN' => 'Chino',
];
$paisPesos = [
    'MX' => 22, 'CO' => 13, 'AR' => 10, 'CL' => 8, 'PE' => 7, 'ES' => 8, 'US' => 7, 'BR' => 5,
    'EC' => 2, 'UY' => 2, 'GT' => 2, 'DO' => 2, 'PA' => 1, 'VE' => 2, 'PY' => 1, 'BO' => 1,
    'CA' => 2, 'FR' => 2, 'DE' => 2, 'GB' => 2, 'IT' => 1,
    'IN' => 1, 'JP' => 1, 'CN' => 1, 'AU' => 1, 'ZA' => 1, 'NG' => 1, 'PH' => 1,
];
$generoPesos = ['Femenino' => 48, 'Masculino' => 48, 'No especifica' => 4];
// La moneda de cada pais sale del catalogo que dejaron las migraciones.
$monedaPorPais = $pdo->query('SELECT codigo, moneda_codigo FROM paises')->fetchAll(PDO::FETCH_KEY_PAIR);
// Y la edad desde la que se admite un cliente en cada pais (migracion 010): 18 casi siempre, 19 en Canada, 20 en Tailandia...
$mayoriaPorPais = array_map('intval', $pdo->query('SELECT codigo, mayoria_de_edad FROM paises')->fetchAll(PDO::FETCH_KEY_PAIR));
// Y los decimales de cada moneda (migracion 014): los montos de una moneda sin decimales (yen, won) son enteros.
$decimalesPorMoneda = array_map('intval', $pdo->query('SELECT codigo, decimales FROM monedas')->fetchAll(PDO::FETCH_KEY_PAIR));

/**
 * Un monto redondeado a los decimales de su moneda, con tope en 3 (las columnas de monto son NUMERIC(15, 3), migracion 019).
 *
 * @param array<string, int> $decimalesPorMoneda
 */
function enLaMoneda(float $monto, string $moneda, array $decimalesPorMoneda): float
{
    return round($monto, min($decimalesPorMoneda[$moneda] ?? 2, 3));
}

/** @return array{pais_codigo:string, ciudad:string, idioma:string, genero:string, rango_de_edad:string, moneda:string} */
function perfilAleatorio(array $paisPesos, array $ciudadesPorPais, array $idiomaPorPais, array $monedaPorPais, array $mayoriaPorPais, array $generoPesos, DateTimeImmutable $hoy): array
{
    $paisCodigo = eleccionPonderada($paisPesos);
    // Nadie por debajo de la mayoria de su pais. Para los paises de 18 el sorteo es el de siempre.
    $mayoria = $mayoriaPorPais[$paisCodigo];
    $edad = mt_rand(max(18, $mayoria), 68);
    $nacimiento = $hoy->modify("-{$edad} years")->modify('-' . mt_rand(0, 364) . ' days');
    // Un 29 de febrero, restarle 18 anios cae en el 1 de marzo de hace 18 anios: esa persona todavia tiene 17, y el
    // ClienteRepository no la deja entrar como cliente. Cualquier otro dia esto no hace nada.
    while (!MayoriaDeEdad::cumplida(fecha($nacimiento), $hoy, $mayoria)) {
        $nacimiento = $nacimiento->modify('-1 day');
    }
    $ciudades = $ciudadesPorPais[$paisCodigo];

    return [
        'pais_codigo' => $paisCodigo,
        'ciudad' => $ciudades[array_rand($ciudades)],
        'idioma' => $idiomaPorPais[$paisCodigo],
        'genero' => eleccionPonderada($generoPesos),
        'rango_de_edad' => RangoEdad::deFecha(fecha($nacimiento), $hoy),   // la fecha no se guarda (migracion 021)
        'moneda' => $monedaPorPais[$paisCodigo],
    ];
}

$insCliente = $pdo->prepare(
    'INSERT INTO clientes (nombre, email, segmento, fecha_alta, pais_codigo, ciudad, idioma, genero, rango_de_edad)
     VALUES (:nombre, :email, :segmento, :fecha_alta, :pais_codigo, :ciudad, :idioma, :genero, :rango_de_edad)
     RETURNING id'
);
$insUsuario = $pdo->prepare(
    'INSERT INTO usuarios_funnel (nombre, email, canal, pais_codigo, ciudad, idioma, genero, rango_de_edad,
                                  fecha_visita, fecha_registro, fecha_lead, fecha_conversion, cliente_id)
     VALUES (:nombre, :email, :canal, :pais_codigo, :ciudad, :idioma, :genero, :rango_de_edad,
             :fecha_visita, :fecha_registro, :fecha_lead, :fecha_conversion, :cliente_id)'
);
$insBoleta = $pdo->prepare(
    'INSERT INTO boletas (cliente_id, concepto, monto, moneda_codigo, fecha_emision, fecha_vencimiento)
     VALUES (:cliente_id, :concepto, :monto, :moneda_codigo, :fecha_emision, :fecha_vencimiento)
     RETURNING id'
);
$insPago = $pdo->prepare(
    'INSERT INTO pagos (boleta_id, cliente_id, monto, moneda_codigo, fecha_pago, metodo)
     VALUES (:boleta_id, :cliente_id, :monto, :moneda_codigo, :fecha_pago, :metodo)
     RETURNING id'
);

$pdo->beginTransaction();

// 1) Base de clientes "legacy": ya existian antes de que se empezara a medir el funnel.
$clientesInfo = [];
$nombresUsados = [];
$inicioLegacy = $hoy->modify('-14 months');
for ($i = 0; $i < 18; $i++) {
    [$nombre] = nombreUnico($nombresUsados, $nombresPila, $apellidos);
    $nombresUsados[$nombre] = true;
    $email = emailUnico($nombre, $dominios, $emailsUsados);
    $altaLegacy = diasAleatorios($inicioLegacy, 150);
    $perfil = perfilAleatorio($paisPesos, $ciudadesPorPais, $idiomaPorPais, $monedaPorPais, $mayoriaPorPais, $generoPesos, $hoy);
    $insCliente->execute([
        ':nombre' => $nombre,
        ':email' => $email,
        ':segmento' => $segmentos[array_rand($segmentos)],
        ':fecha_alta' => fecha($altaLegacy),
        ':pais_codigo' => $perfil['pais_codigo'],
        ':ciudad' => $perfil['ciudad'],
        ':idioma' => $perfil['idioma'],
        ':genero' => $perfil['genero'],
        ':rango_de_edad' => $perfil['rango_de_edad'],
    ]);
    $id = (int) $insCliente->fetchColumn();
    $clientesInfo[] = ['id' => $id, 'fecha_alta' => fecha($altaLegacy), 'moneda' => $perfil['moneda']];
}

// 2) Funnel de conversion: visitantes -> registro -> lead -> cliente, ultimos 6 meses.
$inicioFunnel = $hoy->modify('-6 months');
$rangoFunnelDias = (int) (($hoy->getTimestamp() - $inicioFunnel->getTimestamp()) / DIA);

for ($i = 0; $i < 320; $i++) {
    [$nombre] = nombreUnico($nombresUsados, $nombresPila, $apellidos);
    $nombresUsados[$nombre] = true;
    $email = emailUnico($nombre, $dominios, $emailsUsados);
    $canal = eleccionPonderada($canalPesos);
    $perfil = perfilAleatorio($paisPesos, $ciudadesPorPais, $idiomaPorPais, $monedaPorPais, $mayoriaPorPais, $generoPesos, $hoy);

    $fVisita = diasAleatorios($inicioFunnel, $rangoFunnelDias);
    $fRegistro = $fLead = $fConversion = null;
    $clienteId = null;

    if (mt_rand(1, 100) <= 55) {
        $fRegistro = min(diasAleatorios($fVisita, 5), $hoy);   // ninguna etapa cae en el futuro
        if (mt_rand(1, 100) <= 50) {
            $fLead = min(diasAleatorios($fRegistro, 10), $hoy);
            if (mt_rand(1, 100) <= 45 && $fLead < $hoy) {
                $fConversion = diasAleatorios($fLead, 14);
                if ($fConversion > $hoy) {
                    $fConversion = $hoy;
                }
                $insCliente->execute([
                    ':nombre' => $nombre,
                    ':email' => $email,
                    ':segmento' => $segmentos[array_rand($segmentos)],
                    ':fecha_alta' => fecha($fConversion),
                    ':pais_codigo' => $perfil['pais_codigo'],
                    ':ciudad' => $perfil['ciudad'],
                    ':idioma' => $perfil['idioma'],
                    ':genero' => $perfil['genero'],
                    ':rango_de_edad' => $perfil['rango_de_edad'],
                ]);
                $clienteId = (int) $insCliente->fetchColumn();
                $clientesInfo[] = ['id' => $clienteId, 'fecha_alta' => fecha($fConversion), 'moneda' => $perfil['moneda']];
            }
        }
    }

    $insUsuario->execute([
        ':nombre' => $nombre,
        ':email' => $email,
        ':canal' => $canal,
        ':pais_codigo' => $perfil['pais_codigo'],
        ':ciudad' => $perfil['ciudad'],
        ':idioma' => $perfil['idioma'],
        ':genero' => $perfil['genero'],
        ':rango_de_edad' => $perfil['rango_de_edad'],
        ':fecha_visita' => fecha($fVisita),
        ':fecha_registro' => $fRegistro ? fecha($fRegistro) : null,
        ':fecha_lead' => $fLead ? fecha($fLead) : null,
        ':fecha_conversion' => $fConversion ? fecha($fConversion) : null,
        ':cliente_id' => $clienteId,
    ]);
}

// 3) Boletas (ingresos devengados) y pagos del usuario (cobros/caja) por cliente.
// Cada boleta y sus pagos quedan en la moneda del pais del cliente.
$boletaIds = [];
$pagoIds = [];
/** @var array<int, int|null> $boletaDelPago id del pago => id de su boleta (null: anticipo) */
$boletaDelPago = [];
foreach ($clientesInfo as $cliente) {
    $altaCliente = new DateTimeImmutable($cliente['fecha_alta']);
    if ($altaCliente >= $hoy) {
        continue;
    }
    $numBoletas = mt_rand(1, 6);
    $cursor = $altaCliente;

    for ($f = 0; $f < $numBoletas; $f++) {
        if ($cursor >= $hoy) {
            break;
        }
        $emision = diasAleatorios($cursor, 25);
        if ($emision >= $hoy) {
            break;
        }
        $vencimiento = $emision->modify('+30 days');
        $monto = enLaMoneda(mt_rand(15000, 320000) / 100, $cliente['moneda'], $decimalesPorMoneda);
        $concepto = $conceptos[array_rand($conceptos)];

        $insBoleta->execute([
            ':cliente_id' => $cliente['id'],
            ':concepto' => $concepto,
            ':monto' => $monto,
            ':moneda_codigo' => $cliente['moneda'],
            ':fecha_emision' => fecha($emision),
            ':fecha_vencimiento' => fecha($vencimiento),
        ]);
        $boletaId = (int) $insBoleta->fetchColumn();
        $boletaIds[] = $boletaId;

        $comportamiento = eleccionPonderada(['pagada' => 70, 'parcial' => 15, 'pendiente' => 15]);
        if ($comportamiento !== 'pendiente') {
            $montoPago = $comportamiento === 'pagada'
                ? $monto
                : enLaMoneda($monto * (mt_rand(30, 70) / 100), $cliente['moneda'], $decimalesPorMoneda);
            $limitePago = min($hoy, $vencimiento->modify('+20 days'));
            $fPago = diasAleatorios($emision, max(1, (int) (($limitePago->getTimestamp() - $emision->getTimestamp()) / DIA)));
            if ($fPago <= $hoy) {
                $insPago->execute([
                    ':boleta_id' => $boletaId,
                    ':cliente_id' => $cliente['id'],
                    ':monto' => $montoPago,
                    ':moneda_codigo' => $cliente['moneda'],
                    ':fecha_pago' => fecha($fPago),
                    ':metodo' => eleccionPonderada($metodoPesos),
                ]);
                $pagoId = (int) $insPago->fetchColumn();
                $pagoIds[] = $pagoId;
                $boletaDelPago[$pagoId] = $boletaId;
            }
        }

        $cursor = $emision->modify('+' . mt_rand(20, 45) . ' days');
    }
}

// 4) Un puñado de anticipos / pagos sueltos no ligados a una boleta puntual.
for ($i = 0; $i < 10; $i++) {
    $cliente = $clientesInfo[array_rand($clientesInfo)];
    // Desde 90 dias atras, pero nunca antes de que el cliente exista: con las
    // boletas ya se respeta (se emiten desde su alta) y los anticipos
    // aparecian fechados hasta 84 dias antes de que el cliente se diera de alta.
    $desde = max($hoy->modify('-90 days'), new DateTimeImmutable($cliente['fecha_alta']));
    $fPago = diasAleatorios($desde, (int) $desde->diff($hoy)->days);
    $insPago->execute([
        ':boleta_id' => null,
        ':cliente_id' => $cliente['id'],
        ':monto' => enLaMoneda(mt_rand(5000, 60000) / 100, $cliente['moneda'], $decimalesPorMoneda),
        ':moneda_codigo' => $cliente['moneda'],
        ':fecha_pago' => fecha($fPago),
        ':metodo' => eleccionPonderada($metodoPesos),
    ]);
    $pagoId = (int) $insPago->fetchColumn();
    $pagoIds[] = $pagoId;
    $boletaDelPago[$pagoId] = null;
}

// 5) Anular un par de boletas y pagos de ejemplo, para poder ver la insignia
// "Anulada" y probar el filtro sin tener que anular nada a mano primero.
// Si la boleta anulada ya tenia pagos, se emite su nota de credito igual que
// lo hace la app, para que los datos de ejemplo queden consistentes (los
// pagos siguen en el historial y la devolucion los netea en los reportes).
$anulBoleta = $pdo->prepare('UPDATE boletas SET anulada = TRUE WHERE id = :id');
$cobradoDe = $pdo->prepare(
    'SELECT b.cliente_id, b.concepto, b.moneda_codigo,
            COALESCE((SELECT SUM(p.monto) FROM pagos p WHERE p.boleta_id = b.id AND NOT p.anulada), 0) AS pagado
     FROM boletas b WHERE b.id = :id'
);
$insNota = $pdo->prepare(
    'INSERT INTO notas_credito (boleta_id, cliente_id, monto, moneda_codigo, fecha, motivo)
     VALUES (:boleta_id, :cliente_id, :monto, :moneda_codigo, :fecha, :motivo)'
);
$idsBoletasAAnular = array_slice($boletaIds, 4, 2);
foreach ($idsBoletasAAnular as $id) {
    $cobradoDe->execute([':id' => $id]);
    $datos = $cobradoDe->fetch();
    $anulBoleta->execute([':id' => $id]);

    if (!Dinero::cuentaComoCero((float) $datos['pagado'])) {
        $insNota->execute([
            ':boleta_id' => $id,
            ':cliente_id' => $datos['cliente_id'],
            ':monto' => $datos['pagado'],
            ':moneda_codigo' => $datos['moneda_codigo'],
            ':fecha' => $hoy->format('Y-m-d'),
            ':motivo' => sprintf('Anulación de la boleta #%d ("%s")', $id, $datos['concepto']),
        ]);
    }
}
// Los pagos de una boleta anulada quedan congelados (la app responde 409 si se
// intenta anularlos despues) y su devolucion ya la cubre la nota de credito:
// anularlos tambien los descontaria dos veces. Por eso solo se anulan pagos de
// boletas que siguen vigentes y anticipos.
$pagosAnulables = array_values(array_filter(
    $pagoIds,
    static fn (int $id): bool => !in_array($boletaDelPago[$id], $idsBoletasAAnular, true)
));
$anulPago = $pdo->prepare('UPDATE pagos SET anulada = TRUE WHERE id = :id');
foreach (array_slice($pagosAnulables, 4, 2) as $id) {
    $anulPago->execute([':id' => $id]);
}

$pdo->commit();

$totalPaises = $pdo->query('SELECT COUNT(*) FROM paises')->fetchColumn();
$totalMonedas = $pdo->query('SELECT COUNT(*) FROM monedas')->fetchColumn();
$totalClientes = $pdo->query('SELECT COUNT(*) FROM clientes')->fetchColumn();
$totalUsuarios = $pdo->query('SELECT COUNT(*) FROM usuarios_funnel')->fetchColumn();
$totalBoletas = $pdo->query('SELECT COUNT(*) FROM boletas')->fetchColumn();
$totalPagos = $pdo->query('SELECT COUNT(*) FROM pagos')->fetchColumn();
$boletasAnuladas = $pdo->query('SELECT COUNT(*) FROM boletas WHERE anulada')->fetchColumn();
$pagosAnulados = $pdo->query('SELECT COUNT(*) FROM pagos WHERE anulada')->fetchColumn();
$totalNotas = $pdo->query('SELECT COUNT(*) FROM notas_credito')->fetchColumn();

echo "Seed completado:\n";
echo "  paises:          {$totalPaises}\n";
echo "  monedas:         {$totalMonedas}\n";
echo "  clientes:        {$totalClientes}\n";
echo "  usuarios_funnel: {$totalUsuarios}\n";
echo "  boletas:         {$totalBoletas} ({$boletasAnuladas} anuladas)\n";
echo "  pagos:           {$totalPagos} ({$pagosAnulados} anulados)\n";
echo "  notas de crédito: {$totalNotas}\n";
