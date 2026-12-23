<?php use App\Support\Dominio\Etiquetas; /* Expects $variantes (each with its atributos) and $producto (for the "agregar al carrito" form). */ ?>
<?php if ($variantes === []): ?>
<p class="vacio">Sin variantes registradas.</p>
<?php else: ?>
<div class="tabla"><table>
    <thead><tr><th>Variante</th><th>SKU</th><th class="num">Precio</th><th class="num">Disponibles</th><th><span class="solo-lector">Acciones</span></th></tr></thead>
    <tbody>
<?php foreach ($variantes as $v): ?>
        <tr>
            <td><?= esc($v['nombre']) ?>
<?php if ($v['atributos'] !== []): ?>
                <div class="meta"><?= implode(' · ', array_map(static fn(array $a): string => esc(Etiquetas::atributo($a['tipo'])) . ': '
                    . muestra_de_color($a) . ancla(accion('atributo', $a['id'], 1), $a['nombre']), $v['atributos'])) ?></div>
<?php endif; ?>
            </td>
            <td class="meta"><?= esc($v['sku']) ?></td>
            <td class="num"><?= esc(dinero($v['precio_centavos'], $v['moneda'])) ?></td>
            <td class="num"><?= (int)$v['stock'] > 0 ? (int)$v['stock'] : '<span class="meta">Agotado</span>' ?></td>
            <td>
<?php if ($producto['activo'] && (int)$v['stock'] > 0): ?>
                <?= abrir_formulario('/c/1/', ['sku' => $v['sku']]) ?>
                    <?= campo_cantidad(1, (int)$v['stock'], $v['nombre']) ?>
                    <button type="submit">Agregar al carrito</button>
                </form>
<?php endif; ?>
            </td>
        </tr>
<?php endforeach; ?>
    </tbody>
</table></div>
<?php endif; ?>
