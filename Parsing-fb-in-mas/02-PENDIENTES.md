# Pendientes de Parsing-fb-in-mas

Solo lo que consta como pendiente. Orden: prioridad.

## Alta
1. **Validar con páginas reales** WikiTree, Find a Grave, BillionGraves y los formatos de redes sociales: hoy las muestras son
   inventadas y los campos de la API de WikiTree están «escritos de memoria». Lo hace una persona guardando las páginas y
   corriendo `php bin/diagnostico.php --esqueleto`.
2. **Decidir la base legal** del tratamiento y el uso de los resultados (ver `../PREGUNTAS-PARA-ABOGADO.md`). Mientras tanto no se
   documenta como decidida.

## Media
3. **Medir con un volcado real de Wikidata** (tiempo y memoria de `bin/wikidata.php` y `bin/wikidata-nombres.php`).
4. **Vincular retiros y exclusiones:** hoy es manual (un pedido de retiro de `url-routing/` se pasa a mano a la lista de exclusión).
5. **Ajustar los umbrales del cruce** (`--umbral`, `--anios`, `--palabras`) con datos reales: los valores son una primera aproximación.

## Baja
6. `Exclusiones::cantidad()` quedó `@deprecated` (solo la usan pruebas): decidir si se conserva.
7. Probar en Ubuntu 26.04 (PHP más nuevo): no se ha podido verificar.
8. Probar `despliegue/desplegar-vps.sh --aplicar` contra un VPS real: solo se probó la simulación (sin `ssh` en el entorno de desarrollo).
9. **Decisiones sobre lo que sale en los informes** (pulido de la vigésima vuelta, sin aplicar a propósito):
   - El campo `archivo` de la salida de `bin/analizar.php` lleva el nombre del archivo guardado, que puede contener el nombre de la persona: decidir si se deja o se enmascara.
   - `bin/diagnostico.php` enmascara los dominios de instancias de Mastodon (conservador, pero resta utilidad al informe): decidir si se dejan visibles.
   - `shellcheck` no estaba en el entorno de desarrollo: pasar `despliegue/desplegar-vps.sh` por él en una máquina que lo tenga.
