<?php ob_start(); ?>
<h1>Carrito</h1>
<?php if ($lineas === []): ?>
<p class="vacio">El carrito está vacío.</p>
<?php else: ?>
<div class="tabla"><table>
    <thead><tr><th>Producto</th><th class="num">Precio</th><th class="num">Cantidad</th><th class="num">Subtotal</th><th><span class="solo-lector">Acciones</span></th></tr></thead>
    <tbody>
<?php foreach ($lineas as $l): ?>
        <tr>
            <td><?= ancla(enlace('producto', $l['producto_id']), $l['producto_nombre']) ?>
                <br><span class="meta"><?= esc($l['variante_nombre']) ?> · <?= esc($l['sku']) ?></span></td>
            <td class="num"><?= esc(dinero($l['precio_centavos'], $l['moneda'])) ?></td>
            <td class="num">
                <?= abrir_formulario('/c/2/', ['sku' => $l['sku']]) ?>
                    <?= campo_cantidad((int)$l['cantidad'], (int)$l['stock'], "{$l['producto_nombre']} ({$l['variante_nombre']})") ?>
                    <button type="submit">Actualizar</button>
                </form>
            </td>
            <td class="num"><?= esc(dinero($l['subtotal_centavos'], $l['moneda'])) ?></td>
            <td>
                <?= abrir_formulario('/c/3/', ['sku' => $l['sku']]) ?>
                    <button type="submit">Quitar</button>
                </form>
            </td>
        </tr>
<?php endforeach; ?>
    </tbody>
    <tfoot>
<?php foreach ($totales as $moneda => $centavos): ?>
        <tr><td colspan="3"><strong>Total<?= count($totales) > 1 ? ' ' . esc($moneda) : '' ?></strong></td><td class="num"><strong><?= esc(dinero($centavos, $moneda)) ?></strong></td><td></td></tr>
<?php endforeach; ?>
    </tfoot>
</table></div>
<p class="acciones">
    <a href="/">Seguir comprando</a>
    <a href="/p/">Continuar a pagar</a>
    <?= abrir_formulario('/c/4/', atributos: 'style="display: inline"') ?>
        <button type="submit">Vaciar carrito</button>
    </form>
</p>
<?php endif; ?>
<?php $content = ob_get_clean(); $title = 'Carrito'; include __DIR__ . '/../_layout.php';
