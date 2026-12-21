<?php

declare(strict_types=1);

// Panel interno de interruptores. NO se publica: ver interruptores/README.md.
// Los usuarios se crean con bin/usuarios.php. Sin usuarios, el panel no entra.

require_once __DIR__ . '/../src/Interruptores.php';
require_once __DIR__ . '/../src/Usuarios.php';
require_once __DIR__ . '/../src/RegistroJsonl.php';
require_once __DIR__ . '/../src/Ip.php';
require_once __DIR__ . '/../src/Escenas.php';
require_once __DIR__ . '/../src/Programados.php';

use LolProtocol\Interruptores\DependenciaRota;
use LolProtocol\Interruptores\Escenas;
use LolProtocol\Interruptores\Programados;
use LolProtocol\Interruptores\Interruptores;
use LolProtocol\Interruptores\Ip;
use LolProtocol\Interruptores\RegistroJsonl;
use LolProtocol\Interruptores\UnknownInterruptor;
use LolProtocol\Interruptores\Usuarios;

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('Content-Type: text/html; charset=utf-8');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'");

// Carpeta con estado, usuarios y registros. Por defecto, var/ del proyecto; las pruebas la cambian.
$var = rtrim((string) (getenv('INTERRUPTORES_VAR') ?: __DIR__ . '/../var'), '/');
$rutaCat = __DIR__ . '/../catalogo.json';
$rutaEst = $var . '/estado.json';
$rutaEscenas = __DIR__ . '/../escenas.json';
$usuarios = new Usuarios($var . '/usuarios.json');
$accesos = new RegistroJsonl($var . '/accesos.jsonl');
$caducidad = max(1, (int) (getenv('INTERRUPTORES_CADUCIDAD') ?: 1800));
$origen = Ip::enmascarar((string) ($_SERVER['REMOTE_ADDR'] ?? ''));

if (!$usuarios->hay()) {
    http_response_code(503);
    echo 'Panel sin usuarios. Crea uno con: php interruptores/bin/usuarios.php crear <nombre> editor';
    exit;
}

ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', '1');
if (!empty($_SERVER['HTTPS'])) {
    ini_set('session.cookie_secure', '1');
}
session_start();

function escapar(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Nombre de usuario seguro para el registro: solo lo que de verdad es un nombre válido. */
function nombreParaRegistro(string $nombre): string
{
    return preg_match('/^[a-z0-9][a-z0-9._-]{2,31}$/', $nombre) === 1 ? $nombre : '(no válido)';
}

/** Un evento de acceso: nunca lleva claves; la IP ya viene enmascarada. */
function registrarAcceso(RegistroJsonl $accesos, string $origen, string $evento, string $usuario = ''): void
{
    $accesos->anotar([
        'ts' => gmdate('Y-m-d\TH:i:s\Z'),
        'evento' => $evento,
        'usuario' => nombreParaRegistro($usuario),
        'origen' => $origen,
    ]);
}

function volver(string $mensaje = ''): never
{
    if ($mensaje !== '') {
        $_SESSION['aviso'] = $mensaje;
    }
    header('Location: index.php');
    exit;
}

/** Cierra la sesión y deja un aviso para la página de entrada. */
function cerrarSesion(string $aviso): never
{
    $_SESSION = [];
    session_destroy();
    session_start();
    $_SESSION['aviso'] = $aviso;
    header('Location: index.php');
    exit;
}

function tokenCsrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

// --- Sesión vigente ---------------------------------------------------------
// Se revisa en cada petición: una sesión caducada o de un usuario borrado se cierra aquí,
// y un cambio de rol se aplica en la siguiente acción, no al volver a entrar.

if (!empty($_SESSION['usuario'])) {
    $usuario = (string) $_SESSION['usuario'];
    if (time() - (int) ($_SESSION['ultimo'] ?? 0) > $caducidad) {
        registrarAcceso($accesos, $origen, 'caducada', $usuario);
        cerrarSesion('Sesión caducada por inactividad. Entra de nuevo.');
    }
    $vigente = $usuarios->buscar($usuario);
    if ($vigente === null) {
        registrarAcceso($accesos, $origen, 'usuario_borrado', $usuario);
        cerrarSesion('Tu usuario ya no existe.');
    }
    $_SESSION['rol'] = $vigente['rol'];
    $_SESSION['ultimo'] = time();
}

// --- Acciones ---------------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = (string) ($_POST['accion'] ?? '');

    if ($accion === 'entrar') {
        $nombre = strtolower(trim((string) ($_POST['usuario'] ?? '')));
        $clave = (string) ($_POST['clave'] ?? '');
        // Un origen bloqueado recibe el mismo mensaje y la misma espera que una clave mala: un usuario que existe y uno
        // que no se ven igual. Que está bloqueado queda solo en el registro de accesos.
        $bloqueado = $usuarios->bloqueado($nombre, $origen);
        $ok = $usuarios->verificar($nombre, $clave, $origen);
        if ($ok !== null) {
            session_regenerate_id(true);
            $_SESSION = [
                'usuario' => $ok['nombre'],
                'rol' => $ok['rol'],
                'csrf' => bin2hex(random_bytes(16)),
                'ultimo' => time(),
            ];
            registrarAcceso($accesos, $origen, 'entrar', $ok['nombre']);
            volver();
        }
        registrarAcceso($accesos, $origen, $bloqueado ? 'bloqueado' : 'entrar_fallido', $nombre);
        usleep(400000); // frena la fuerza bruta además del bloqueo
        volver('Usuario o clave incorrectos.');
    }

    if ($accion === 'salir') {
        // Con token: una página ajena no puede cerrarle la sesión a nadie.
        if (!empty($_SESSION['usuario']) && hash_equals(tokenCsrf(), (string) ($_POST['csrf'] ?? ''))) {
            registrarAcceso($accesos, $origen, 'salir', (string) $_SESSION['usuario']);
            $_SESSION = [];
            session_destroy();
        }
        header('Location: index.php');
        exit;
    }

    if (empty($_SESSION['usuario'])) {
        volver('Entra primero.');
    }
    if (!hash_equals(tokenCsrf(), (string) ($_POST['csrf'] ?? ''))) {
        volver('La sesión venció: vuelve a intentarlo.');
    }

    if ($accion === 'cambiar') {
        // El rol se comprueba aquí, en el servidor: un lector no cambia nada aunque falsifique el formulario.
        if (($_SESSION['rol'] ?? '') !== 'editor') {
            volver('Tu rol (lector) no permite cambiar nada.');
        }
        $ref = (string) ($_POST['ref'] ?? '');
        $encender = ($_POST['valor'] ?? '') === '1';
        try {
            (new Interruptores($rutaCat, $rutaEst))->cambiar($ref, $encender, (string) $_SESSION['usuario']);
            volver(($encender ? 'Encendido: ' : 'Apagado: ') . $ref . '.');
        } catch (DependenciaRota | UnknownInterruptor $e) {
            volver($e->getMessage());
        } catch (\Throwable $e) {
            error_log('interruptores: ' . $e->getMessage());
            volver('No se pudo guardar. Revisa el registro del servidor.');
        }
    }

    if (in_array($accion, ['escena', 'deshacer', 'agendar', 'cancelar_programado'], true)) {
        // Como con «cambiar»: el rol se comprueba en el servidor.
        if (($_SESSION['rol'] ?? '') !== 'editor') {
            volver('Tu rol (lector) no permite cambiar nada.');
        }
        $quien = (string) $_SESSION['usuario'];
        try {
            $int = new Interruptores($rutaCat, $rutaEst);
            $escenas = new Escenas($rutaEscenas, $int, $var . '/ultima-escena.json');
            $programados = new Programados($var . '/programados.json');
            if ($accion === 'escena') {
                $id = (string) ($_POST['escena'] ?? '');
                if (($escenas->escenas()[$id]['confirmar'] ?? false) && ($_POST['confirmo'] ?? '') !== '1') {
                    volver('Esta escena pide confirmación: marca la casilla «Confirmo».');
                }
                $cambiados = $escenas->aplicar($id, $quien);
                volver("Escena «{$escenas->escenas()[$id]['nombre']}» aplicada: " . count($cambiados) . ' interruptor(es) cambiado(s).');
            }
            if ($accion === 'deshacer') {
                $resultado = $escenas->deshacer($quien);
                $saltados = count($resultado['saltados']);
                volver('Escena deshecha: ' . count($resultado['restaurados']) . ' interruptor(es) restaurado(s)'
                    . ($saltados > 0 ? ", y {$saltados} no se tocaron porque alguien los cambió después" : '') . '.');
            }
            if ($accion === 'agendar') {
                $cuando = (string) ($_POST['cuando'] ?? '');
                if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $cuando) !== 1 || ($marca = strtotime($cuando . ':00 UTC')) === false) {
                    volver('La fecha no es válida (UTC).');
                }
                $escena = (string) ($_POST['escena'] ?? '');
                $escenas->cambios($escena); // falla si la escena no existe
                $programados->agendar($marca, ['escena' => $escena], $quien);
                volver('Programada la escena «' . $escenas->escenas()[$escena]['nombre'] . '» para ' . gmdate('Y-m-d H:i', $marca) . ' UTC.');
            }
            $programados->cancelar((string) ($_POST['id'] ?? ''));
            volver('Cambio programado cancelado.');
        } catch (DependenciaRota | UnknownInterruptor | \InvalidArgumentException | \RuntimeException $e) {
            volver($e->getMessage());
        }
    }

    volver('Acción desconocida.');
}

// --- Vista ------------------------------------------------------------------

if (empty($_SESSION['usuario'])) {
    $aviso = (string) ($_SESSION['aviso'] ?? '');
    unset($_SESSION['aviso']);
    ?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Interruptores · entrar</title>
<style>
body{margin:0;min-height:100vh;display:grid;place-items:center;background:#15110e;color:#f3ead8;font:16px system-ui,sans-serif}
form{background:#221b16;padding:2rem;border-radius:12px;display:grid;gap:.8rem;min-width:260px}
input,button{font:inherit;padding:.6rem;border-radius:8px;border:1px solid #4a3d32;background:#15110e;color:inherit}
button{background:#d9a441;color:#15110e;font-weight:600;cursor:pointer}
.aviso{color:#ff9d7a}
</style>
</head>
<body>
<form method="post" action="index.php">
  <h1 style="margin:0;font-size:1.2rem">Interruptores</h1>
  <?php if ($aviso !== ''): ?><p class="aviso"><?= escapar($aviso) ?></p><?php endif; ?>
  <input type="text" name="usuario" placeholder="Usuario" autocomplete="username" required autofocus>
  <input type="password" name="clave" placeholder="Clave" autocomplete="current-password" required>
  <input type="hidden" name="accion" value="entrar">
  <button type="submit">Entrar</button>
</form>
</body>
</html>
    <?php
    exit;
}

$cat = new Interruptores($rutaCat, $rutaEst);
$cat->congelar(); // el panel calcula las dependencias de cada botón: una sola lectura del estado
$propios = $cat->interruptores();
$aviso = (string) ($_SESSION['aviso'] ?? '');
unset($_SESSION['aviso']);
$csrf = tokenCsrf();
$puedeCambiar = ($_SESSION['rol'] ?? '') === 'editor';

$porPlataforma = [];
foreach ($cat->catalogo() as $id => $f) {
    $porPlataforma[$f['plataforma']][$id] = $f;
}
$encendidos = count(array_filter($propios));
$total = count($propios);

/**
 * Botón on/off de una ref, con su motivo si no se puede cambiar ahora.
 *
 * @param array<string, bool> $propios el interruptor propio de cada ref (Interruptores::interruptores())
 */
function boton(Interruptores $cat, array $propios, string $ref, string $csrf, bool $esOpcion, bool $puedeCambiar): string
{
    $on = $propios[$ref];
    $motivo = '';
    if (!$puedeCambiar) {
        $motivo = 'Solo lectura: tu rol no cambia interruptores.';
    } elseif (!$on) {
        $faltan = $cat->faltanParaEncender($ref);
        $motivo = $faltan !== [] ? 'Necesita encendido: ' . implode(', ', $faltan) : '';
    } elseif ($on) {
        $dep = $cat->dependientesActivos($ref);
        $motivo = $dep !== [] ? 'Otras la necesitan: ' . implode(', ', $dep) : '';
    }

    $html = '<form class="boton" method="post" action="index.php">';
    $html .= '<input type="hidden" name="accion" value="cambiar">';
    $html .= '<input type="hidden" name="csrf" value="' . escapar($csrf) . '">';
    $html .= '<input type="hidden" name="ref" value="' . escapar($ref) . '">';
    $html .= '<input type="hidden" name="valor" value="' . ($on ? '0' : '1') . '">';
    $html .= '<button type="submit" class="sw' . ($on ? ' on' : '') . '"' . ($motivo !== '' ? ' disabled' : '')
        . ' title="' . escapar($motivo) . '">' . ($on ? 'Encendido' : 'Apagado') . '</button>';
    $html .= '</form>';
    if ($motivo !== '' && $puedeCambiar) {
        $html .= '<div class="dep">' . escapar($motivo) . '</div>';
    }
    return $html;
}

$historial = $cat->historial(20);
$escenasLista = new Escenas($rutaEscenas, $cat, $var . '/ultima-escena.json');
$ultimaEscena = $escenasLista->ultima();
$programadosLista = (new Programados($var . '/programados.json'))->listar();
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Interruptores</title>
<style>
:root{--fondo:#15110e;--panel:#221b16;--borde:#3a2f26;--texto:#f3ead8;--sutil:#a89a88;--on:#8fd16b;--off:#6b5e52;--oro:#d9a441;--rojo:#ff9d7a}
*{box-sizing:border-box}
body{margin:0;background:var(--fondo);color:var(--texto);font:15px/1.45 system-ui,sans-serif}
header{position:sticky;top:0;background:var(--fondo);border-bottom:1px solid var(--borde);padding:1rem 1.25rem;display:flex;gap:1rem;align-items:center;flex-wrap:wrap;z-index:1}
header h1{font-size:1.1rem;margin:0;flex:1}
.resumen,.quien{color:var(--sutil)}
main{padding:1rem 1.25rem 3rem;max-width:1100px;margin:auto}
h2{font-size:1rem;color:var(--oro);margin:2rem 0 .5rem;text-transform:uppercase;letter-spacing:.06em}
.canal{background:var(--panel);border:1px solid var(--borde);border-radius:10px;padding:.7rem .9rem;margin:.5rem 0}
.fila{display:grid;grid-template-columns:auto 1fr auto;gap:.9rem;align-items:center}
.led{width:12px;height:12px;border-radius:50%;background:var(--off)}
.canal.on > .fila .led{background:var(--on);box-shadow:0 0 10px var(--on)}
.nombre{font-weight:600}
.meta{color:var(--sutil);font-size:.85rem}
.dep{color:var(--rojo);font-size:.85rem;margin-top:.2rem}
form.boton{margin:0}
button.sw{min-width:110px;font:inherit;font-weight:600;padding:.45rem .8rem;border-radius:999px;border:1px solid var(--borde);cursor:pointer;background:#15110e;color:var(--texto)}
button.sw.on{background:var(--on);color:#15110e;border-color:var(--on)}
button.sw:disabled{opacity:.4;cursor:not-allowed}
.opciones{margin:.7rem 0 0 1.6rem;display:grid;gap:.35rem;border-left:2px solid var(--borde);padding-left:1rem}
.opcion{display:grid;grid-template-columns:1fr auto;gap:.6rem;align-items:center}
.opcion.inactiva{opacity:.6}
.aviso{background:#3a2a1c;border:1px solid var(--oro);padding:.6rem .8rem;border-radius:8px;margin:1rem 0}
table{width:100%;border-collapse:collapse;font-size:.88rem}
th,td{text-align:left;padding:.35rem .5rem;border-bottom:1px solid var(--borde)}
header form button{background:none;border:1px solid var(--borde);color:var(--sutil);padding:.4rem .8rem;border-radius:8px;cursor:pointer;font:inherit}
@media (max-width:600px){.fila{grid-template-columns:auto 1fr}.fila form{grid-column:1/-1}button.sw{width:100%}}
</style>
</head>
<body>
<header>
  <h1>Interruptores</h1>
  <span class="resumen"><?= $encendidos ?> de <?= $total ?> encendidos (funciones y opciones)</span>
  <span class="quien"><?= escapar((string) $_SESSION['usuario']) ?> · <?= escapar((string) $_SESSION['rol']) ?></span>
  <form method="post" action="index.php"><input type="hidden" name="accion" value="salir"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><button type="submit">Salir</button></form>
</header>
<main>
<?php if ($aviso !== ''): ?><p class="aviso"><?= escapar($aviso) ?></p><?php endif; ?>

<?php foreach ($cat->plataformas() as $clave => $titulo): ?>
  <?php if (empty($porPlataforma[$clave])) { continue; } ?>
  <h2><?= escapar($titulo) ?></h2>
  <?php foreach ($porPlataforma[$clave] as $id => $f): ?>
    <?php $on = $propios[$id]; ?>
    <div class="canal <?= $on ? 'on' : '' ?>">
      <div class="fila">
        <span class="led" aria-hidden="true"></span>
        <div>
          <div class="nombre"><?= escapar($f['nombre']) ?></div>
          <div class="meta"><code><?= escapar($id) ?></code> · <?= escapar($f['tipo']) ?><?= $f['opciones'] !== [] ? ' · ' . count($f['opciones']) . ' opciones' : '' ?><?= $f['al_apagar'] !== 'ocultar' ? ' · al apagar: no disponible' : '' ?><?= $f['supuesto'] ? ' · supuesto' : '' ?></div>
        </div>
        <div><?= boton($cat, $propios, $id, $csrf, false, $puedeCambiar) ?></div>
      </div>
      <?php if ($f['opciones'] !== []): ?>
        <div class="opciones">
          <?php foreach ($f['opciones'] as $op): ?>
            <?php $ref = $id . ':' . $op['id']; $efectiva = $cat->activo($ref); ?>
            <div class="opcion <?= $efectiva ? '' : 'inactiva' ?>">
              <div>
                <span class="nombre" style="font-weight:500"><?= escapar($op['nombre']) ?></span>
                <span class="meta"><code><?= escapar($ref) ?></code><?= $efectiva ? '' : ' · inactiva ahora' ?></span>
              </div>
              <div><?= boton($cat, $propios, $ref, $csrf, true, $puedeCambiar) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
<?php endforeach; ?>

<h2>Escenas</h2>
<?php foreach ($escenasLista->escenas() as $e): ?>
  <div class="canal">
    <div class="fila" style="grid-template-columns:1fr auto">
      <div>
        <div class="nombre"><?= escapar($e['nombre']) ?></div>
        <div class="meta"><?= escapar($e['descripcion']) ?> · <?= count($escenasLista->cambios($e['id'])) ?> interruptores</div>
      </div>
      <form class="boton" method="post" action="index.php">
        <input type="hidden" name="accion" value="escena"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="escena" value="<?= escapar($e['id']) ?>">
        <?php if ($e['confirmar']): ?><label class="meta"><input type="checkbox" name="confirmo" value="1"> Confirmo</label><?php endif; ?>
        <button type="submit" class="sw"<?= $puedeCambiar ? '' : ' disabled title="Solo lectura"' ?>>Aplicar</button>
      </form>
    </div>
  </div>
<?php endforeach; ?>
<?php if ($ultimaEscena !== null): ?>
  <p class="meta">Última escena: «<?= escapar((string) $ultimaEscena['escena']) ?>» por <?= escapar((string) $ultimaEscena['quien']) ?> (<?= escapar((string) $ultimaEscena['ts']) ?>).</p>
  <form class="boton" method="post" action="index.php"><input type="hidden" name="accion" value="deshacer"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><button type="submit" class="sw"<?= $puedeCambiar ? '' : ' disabled' ?>>Deshacer la última escena</button></form>
<?php endif; ?>

<h2>Cambios programados (UTC)</h2>
<?php if ($puedeCambiar): ?>
  <form class="boton" method="post" action="index.php" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
    <input type="hidden" name="accion" value="agendar"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>">
    <select name="escena" required><?php foreach ($escenasLista->escenas() as $e): ?><option value="<?= escapar($e['id']) ?>"><?= escapar($e['nombre']) ?></option><?php endforeach; ?></select>
    <input type="datetime-local" name="cuando" required>
    <button type="submit" class="sw">Programar escena</button>
  </form>
<?php endif; ?>
<?php if ($programadosLista === []): ?>
  <p class="meta">No hay cambios programados. Se ejecutan con <code>php bin/programados.php ejecutar</code> en un cron.</p>
<?php else: ?>
  <table>
    <thead><tr><th>Cuándo (UTC)</th><th>Qué</th><th>Estado</th><th>Quién</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($programadosLista as $p): ?>
      <tr>
        <td><?= escapar(gmdate('Y-m-d H:i', (int) $p['cuando'])) ?></td>
        <td><?= isset($p['accion']['escena']) ? 'escena ' . escapar((string) $p['accion']['escena']) : '<code>' . escapar((string) $p['accion']['ref']) . '</code> → ' . ($p['accion']['valor'] ? 'on' : 'off') ?></td>
        <td><?= escapar((string) $p['estado']) ?><?= $p['resultado'] !== '' ? ' · ' . escapar((string) $p['resultado']) : '' ?></td>
        <td><?= escapar((string) $p['creado_por']) ?></td>
        <td><?php if ($p['estado'] === 'pendiente' && $puedeCambiar): ?>
          <form class="boton" method="post" action="index.php"><input type="hidden" name="accion" value="cancelar_programado"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="id" value="<?= escapar((string) $p['id']) ?>"><button type="submit" class="sw">Cancelar</button></form>
        <?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<h2>Últimos cambios</h2>
<?php if ($historial === []): ?>
  <p class="meta">Todavía no hay cambios.</p>
<?php else: ?>
  <table>
    <thead><tr><th>Cuándo (UTC)</th><th>Quién</th><th>Interruptor</th><th>Cambio</th></tr></thead>
    <tbody>
    <?php foreach ($historial as $e): ?>
      <tr>
        <td><?= escapar((string) $e['ts']) ?></td>
        <td><?= escapar((string) $e['quien']) ?></td>
        <td><code><?= escapar((string) $e['ref']) ?></code></td>
        <td><?= $e['antes'] ? 'encendido' : 'apagado' ?> → <?= $e['despues'] ? 'encendido' : 'apagado' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
</main>
</body>
</html>
