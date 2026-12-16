<?php

use App\Controllers\ClientesController;
use App\Http\Csrf;
use App\Http\EnvioUnico;
use App\Dominio\MayoriaDeEdad;
use App\Dominio\Validacion;

/** @var array $paises */
/** @var list<string> $idiomas */
/** @var array $generos */
/** @var array $segmentos */
/** @var string $nacimientoMasReciente la fecha de nacimiento mas reciente que todavia es de un mayor de edad en el pais de menor edad */
/** @var array<int, list<string>> $mayoriaDeEdadPorPais los paises cuya edad no es la general: edad => nombres */
/** @var string|null $error */
?>

<h1>Nuevo cliente</h1>
<p class="subtitulo"><a href="?page=clientes">&larr; Volver a Clientes</a></p>

<div class="panel">
    <form class="form-alta" method="post">
        <?= Csrf::campo() ?>
        <?= EnvioUnico::campo() ?>
        <?php include __DIR__ . '/../_error.php'; ?>

        <label for="nombre">Nombre</label>
        <input type="text" name="nombre" id="nombre" required maxlength="<?= Validacion::MAX_NOMBRE ?>" value="<?= e($_POST['nombre'] ?? '') ?>">

        <label for="email">Email</label>
        <input type="email" name="email" id="email" required maxlength="<?= Validacion::MAX_EMAIL ?>" value="<?= e($_POST['email'] ?? '') ?>">

        <label for="pais_codigo">País</label>
        <select name="pais_codigo" id="pais_codigo" required>
            <option value="">Seleccioná un país...</option>
            <?php foreach ($paises as $p): ?>
                <option value="<?= $p['codigo'] ?>" <?= ($_POST['pais_codigo'] ?? '') === $p['codigo'] ? 'selected' : '' ?>>
                    <?= e($p['nombre']) ?> (<?= $p['moneda_codigo'] ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <label for="ciudad">Ciudad</label>
        <input type="text" name="ciudad" id="ciudad" required maxlength="<?= Validacion::MAX_CIUDAD ?>" value="<?= e($_POST['ciudad'] ?? '') ?>">

        <label for="idioma">Idioma</label>
        <input type="text" name="idioma" id="idioma" list="idiomas" maxlength="<?= Validacion::MAX_IDIOMA ?>" value="<?= e($_POST['idioma'] ?? 'Espanol') ?>">
        <datalist id="idiomas">
            <?php foreach ($idiomas as $idioma): ?>
                <option value="<?= e($idioma) ?>">
            <?php endforeach; ?>
        </datalist>

        <label for="genero">Género</label>
        <select name="genero" id="genero">
            <?php foreach ($generos as $g): ?>
                <option value="<?= $g ?>" <?= ($_POST['genero'] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option>
            <?php endforeach; ?>
        </select>

        <label for="fecha_nacimiento">Fecha de nacimiento</label>
        <input type="date" name="fecha_nacimiento" id="fecha_nacimiento" required max="<?= $nacimientoMasReciente ?>" value="<?= e($_POST['fecha_nacimiento'] ?? '') ?>">
        <p class="nota">La fecha solo sirve para comprobar la mayoría de edad y calcular el rango de edad: <strong>no se guarda</strong>, queda únicamente el rango (por ejemplo «25-34»).
            Solo se admiten clientes mayores de edad (<?= MayoriaDeEdad::POR_DEFECTO ?> años cumplidos).
            <?php if ($mayoriaDeEdadPorPais !== []): ?>
                Según el país:
                <?php foreach ($mayoriaDeEdadPorPais as $edad => $nombres): ?>
                    <?= $edad ?> años en <?= e(implode(', ', $nombres)) ?>;
                <?php endforeach; ?>
                el resto, <?= MayoriaDeEdad::POR_DEFECTO ?>.
            <?php endif; ?>
        </p>

        <label for="segmento">Segmento</label>
        <select name="segmento" id="segmento">
            <?php foreach ($segmentos as $s): ?>
                <option value="<?= $s ?>" <?= ($_POST['segmento'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
        </select>

        <label class="casilla" for="sin_restricciones">
            <input type="checkbox" name="<?= ClientesController::CAMPO_SIN_RESTRICCIONES ?>" id="sin_restricciones" value="1" required <?= ($_POST[ClientesController::CAMPO_SIN_RESTRICCIONES] ?? '') === '1' ? 'checked' : '' ?>>
            Confirmo que la persona no está privada de libertad ni declarada interdicta.
        </label>
        <p class="nota">La empresa no atiende a personas en esa situación. La app no tiene ese dato y no puede verificarlo: queda asentado en la auditoría que se confirmó al dar el alta.</p>

        <button type="submit">Crear cliente</button>
    </form>
</div>
