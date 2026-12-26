# 📌 Pendientes de `marcalibros_b/`

Resumen de [`docs/PLAN.md`](docs/PLAN.md) y [`docs/REVISION-DUDAS.md`](docs/REVISION-DUDAS.md), que tienen el detalle.

## 🔴 Alta
1. 🧑 **Verificar el contenido escrito de memoria:** títulos, tipos, atribuciones y frases marcados `sin_verificar`. Empieza por `docs/REVISION-DUDAS.md`, que reúne lo más dudoso.

## 🟡 Media
2. 🧑 **Ids de Project Gutenberg.** Desde un equipo con acceso a `gutendex.com` y `gutenberg.org`:
   - `python generator/bin/verificar_gutenberg.py --csv`
   - Revisar a mano `salida/revision/gutenberg-prellenado.csv`
   - `python generator/bin/gutenberg_manual.py aplicar salida/revision/gutenberg-prellenado.csv`
3. **Frases en árabe, persa, hindi y chino:** se retiraron o son pocas hasta tener texto verificado. Al sumarlas, sube la proporción de Literaturas de Oriente en `frases.yaml`.

## 🟢 Baja
4. **Tiempo de la CI:** cada SVG abre su propio Chromium. Reutilizar uno por proceso se dejó como mejora opcional.
5. **El id `eliot` está repetido** (George Eliot y T. S. Eliot). Se deja así por decisión; una prueba impide que aparezcan otros.
