# Pendientes de `portadas-svg/`

Solo lo que consta en el repositorio o en lo trabajado. Prioridad: **Media** = falta información o una decisión tuya; **Baja** = mejora o comprobación extra.

## Media
1. **Decir si el proyecto se instala en un VPS.** Hoy no consta ningún despliegue: es un generador de línea de comandos, sin servidor. Si hace falta un `despliegue/desplegar-vps.sh`, hay que saber dónde corre y cómo llegan los cambios. **Faltante**: no se inventó.
2. **Pasos de Windows al VPS** de `00-LEEME.md`. **Faltante**: no consta cómo se copian los cambios desde Windows.

## Baja
3. **Probar `herramientas/pruebas/visual.py` y las pruebas de Python** donde se instalen las versiones fijas de `herramientas/requirements.txt`: la CI las corre, pero no se pudieron ejecutar en la máquina donde se hizo este pulido (faltaban `fonttools`, `brotli` y compañía). La ruta del script ya está corregida (C1).
4. **Un párrafo repetido en `README.md`**, en «El JSON de un libro»: dice dos veces que las medidas fuera de límites se rechazan con un error que nombra el campo. Se dejó tal cual (es de forma, no de fondo).
5. **Limitaciones del `README.md`** que son trabajo futuro, si se quieren: el chino tradicional y las letras raras no salen a trazos; el bidi es reducido; no genera el PDF para imprenta.
6. **Ubuntu 24.04 y 26.04:** la CI prueba PHP 8.3, 8.4 y 8.5 y no hay patrones obsoletos, pero no se probó el generador en un servidor real con esos sistemas.

## Ya resuelto en este pulido
- La ruta de la regresión visual en el `README.md` y en el propio script (C1).
- La ruta para añadir un adorno en `docs/clasificacion-y-ficha.md` (C2).
- `ext-ctype` declarada en `composer.json` y mencionada en el `README.md` (C3).
