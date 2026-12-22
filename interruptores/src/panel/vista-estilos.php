<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores\Panel;

/** Los estilos del panel (dentro de la página: la CSP no deja cargar nada de fuera). */
function vistaEstilos(): void
{
    ?>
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
    <?php
}
