# Pendientes de `portadas-svg/`

Solo lo que consta en el repositorio o en lo trabajado. Prioridad: **Media** = falta información o una decisión tuya; **Baja** = mejora o comprobación extra.

## Media
1. **Decir si el proyecto se instala en un VPS.** Hoy no consta ningún despliegue: es un generador de línea de comandos, sin servidor. Si hace falta un `despliegue/desplegar-vps.sh`, hay que saber dónde corre y cómo llegan los cambios. **Faltante**: no se inventó.
2. **Pasos de Windows al VPS** de `00-LEEME.md`. **Faltante**: no consta cómo se copian los cambios desde Windows.

## Baja
3. **Pruebas de Python en un servidor real:** `herramientas/pruebas/visual.py` y las de `herramientas/pruebas/` se corrieron con las versiones fijas de `herramientas/requirements.txt` (regresión visual sin diferencias) y las corre la CI; falta solo probarlas en el servidor donde se vayan a usar.
5. **Limitaciones del `README.md`** que son trabajo futuro, si se quieren: el chino tradicional, los kanji de nivel 2 y las letras raras no salen a trazos; el bidi es reducido; no genera el PDF para imprenta; el código de barras con complemento no se probó con un lector real (confirmar con la imprenta).
6. **Ubuntu 24.04 y 26.04:** la CI prueba PHP 8.3, 8.4 y 8.5 y no hay patrones obsoletos, pero no se probó el generador en un servidor real con esos sistemas.

## Ya resuelto en este pulido
- La ruta de la regresión visual en el `README.md` y en el propio script (C1).
- La ruta para añadir un adorno en `docs/clasificacion-y-ficha.md` (C2).
- El párrafo repetido del `README.md` (antes punto 4).
- `ext-ctype` declarada en `composer.json` y mencionada en el `README.md` (C3).
