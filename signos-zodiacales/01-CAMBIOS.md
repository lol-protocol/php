# 🧾 Cambios del pulido · signos-zodiacales

Pulido pedido sobre `master` (commit `f8d84283`). Cambio mínimo: solo lo aprobado («APLICAR TODO»).

## 🐞 Hallazgos
- ✅ **C1** · `README.md`, `php/src/Zodiaco.php`, `php/pruebas/ejecutar.php` y `manifiesto.tsv` · el port a PHP necesita la extensión `mbstring` (la usan `nombreDelAnio` y `mayusculaInicial`) y los cuatro decían «sin dependencias». Ahora lo dicen: `mbstring` obligatoria e `intl` opcional. Solo cambia texto y comentarios, ninguna línea de código.

## 📝 Opcionales
- ✅ **D1** · `00-LEEME.md` · nuevo: qué necesitas, pasos y qué hacer si cambias algo. **Sin los pasos al VPS**: no hay en la conversación datos de ningún servidor.
- ✅ **D2** · `00-CONTEXTO_IA.md` · nuevo: stack, arquitectura, decisiones, comandos y reglas del repo, para pasárselo a otra IA.
- ⏭️ **D3** · `despliegue/desplegar-vps.sh` · **no aplicado**: inventaría host, usuario y ruta que no están en la conversación.
- ✅ **D4** · `02-PENDIENTES.md` · nuevo: lo que queda, con prioridad.
- ✅ **01-CAMBIOS.md** · nuevo: este archivo.

## 🗂️ Efecto en el manifiesto
`manifiesto.tsv` se regeneró con el script común del repo: cambian las líneas de `README.md`, `php/src/Zodiaco.php` y `php/pruebas/ejecutar.php`, y entran las filas de los cuatro archivos nuevos.

## 🧪 Comprobado
- `python3 generar.py --comprobar`, `python3 -m unittest pruebas`, `python3 -m doctest zodiaco.py` y `php php/pruebas/ejecutar.php`.
- `.github/scripts/comprobar-enlaces-md.py` (sin enlaces rotos) y `python3 .github/scripts/manifiesto.py signos-zodiacales --comprobar`.

## 🚧 No verificado
- **Ubuntu 26.04** y la prueba del navegador en este contenedor (la CI la corre).
- Que `php-cli` de Ubuntu no trae `mbstring`: lo entiendo así, pero no lo comprobé instalando el sistema.
