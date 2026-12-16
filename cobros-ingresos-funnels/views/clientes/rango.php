<?php

use App\Http\Csrf;

/** @var array $cliente */
/** @var list<string> $rangos */
/** @var string|null $error */
?>

<h1>Corregir el rango de edad de <?= e($cliente['nombre']) ?></h1>
<p class="subtitulo"><a href="?page=cliente&amp;id=<?= (int) $cliente['id'] ?>">&larr; Volver a la ficha</a></p>

<div class="panel">
    <?php if ($error !== null): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endif; ?>
    <p>El rango de edad es el que se calculó el <strong><?= e(substr((string) $cliente['rango_de_edad_al'], 0, 10)) ?></strong> y hoy dice
       <strong><?= e($cliente['rango_de_edad']) ?></strong>. No se recalcula solo: no se guarda la fecha de nacimiento.</p>
    <form method="post">
        <?= Csrf::campo() ?>
        <label for="rango_de_edad">Rango de edad de hoy</label>
        <select name="rango_de_edad" id="rango_de_edad">
            <?php foreach ($rangos as $r): ?>
                <option value="<?= e($r) ?>" <?= ($_POST['rango_de_edad'] ?? $cliente['rango_de_edad']) === $r ? 'selected' : '' ?>><?= e($r) ?></option>
            <?php endforeach; ?>
        </select>
        <p class="nota">Solo hay rangos de adulto: la empresa no atiende a menores. Queda anotado en la auditoría sin ningún dato personal.</p>
        <button type="submit">Guardar</button>
        <a href="?page=cliente&amp;id=<?= (int) $cliente['id'] ?>" style="margin-left:12px;">Cancelar</a>
    </form>
</div>
