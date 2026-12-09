# Cómo probarla y qué escuchar

Esta guía sirve para dos cosas: probar la aplicación la primera vez, y contar lo que oyes de una forma que permita afinarla. Las pruebas automáticas miden que el volumen sea parejo, que no haya picos ni cortes y que nada se rompa, pero **si suena bien lo decide el oído**, y eso solo lo puedes decir tú.

## Probarla en cinco minutos

1. Abre `index.html` en Chrome o Edge (doble clic o arrastrándolo a la ventana) y pulsa **Empezar**.
2. Con **Cargar MIDI** (o **Cargar carpeta**, o arrastrando archivos) agrega tus canciones. Con MIDI propios, los ejemplos de dominio público se apagan solos. Si quieres que suenen de nuevo, márcalos en la lista.
3. Déjala sonar unos minutos. Con **N** pasa a otra sección, con **V** cambia de visualización, con **?** ves todos los atajos.
4. Para mejor sonido, carga una **SoundFont** (`.sf2` o `.sf3`, por ejemplo GeneralUser GS). Si no la cargas, suena con los instrumentos sintetizados de la propia aplicación.
5. Abre **☰** para mover los ajustes de abajo.

## Lo que se puede mover

| Ajuste | Qué cambia | Cuándo tocarlo |
|---|---|---|
| Volumen (**↑ ↓**, **M** silencia) | El nivel de salida | Solo si todo suena bajo o alto. La mezcla ya se nivela sola entre estilos y secciones. |
| Reverberación | Cuánta sala tiene el sonido | Si suena seco, o si las notas se empastan. |
| Tempo | Qué tan rápido va (×0,6 a ×1,4) | Si todo te parece lento o apurado. |
| Estilo | Los instrumentos y los patrones | «Automático» los cambia solo; fíjalo para juzgar uno. |
| Fidelidad y variación | Qué tanto cita tus canciones o inventa | Para que suene más a tu música (arriba) o más a otra cosa (abajo). |
| Color modal, contramelodía, cambios de compás | Modos exóticos, una segunda voz, 3/4 ↔ 4/4 | Si algo te suena raro o monótono. |

## Qué escuchar

Fíjate en esto, y si algo te molesta, apunta **cuándo** y **con qué estilo**:

- **Volumen entre instrumentos.** ¿La melodía se oye por encima del acompañamiento? ¿El bajo o la batería tapan algo? ¿Algún instrumento suena mucho más fuerte que los demás?
- **Entre estilos y secciones.** ¿Al cambiar de estilo o de sección hay un salto de volumen?
- **La batería.** ¿Suena a batería, o a ruido? ¿Los platillos se pasan?
- **Cada estilo.** ¿Suena a lo que dice su nombre (pop, lo-fi, orquestal…)? ¿Qué le falta o le sobra?
- **La reverberación.** ¿Demasiada, poca, o se come las notas rápidas?
- **Con SoundFont.** ¿Algún instrumento suena distinto a como debería, desafinado o con clics?
- **Las visualizaciones.** ¿Alguna es incómoda de mirar (muy brillante, muy rápida, parpadea)? Con **menos movimiento** se calman.

## Cómo contármelo

Lo más útil es una frase como: «en **pop**, el bajo tapa la melodía» o «en **lo-fi**, la batería suena a ruido». Si es un momento puntual, la pantallita de arriba a la izquierda muestra el **estilo**, la **tonalidad** y la **semilla** de lo que suena: con la semilla (y los ajustes) esa misma música se puede repetir. Si algo suena mal solo con tu SoundFont, dime cuál es y qué instrumento.

Lo que te pido que **no** hagas es subirme tus MIDI o SoundFont: se quedan en tu navegador y no se suben a ninguna parte.

## Qué se puede medir sin oír

`node pruebas/mezcla.js` exporta 30 s de cada estilo y mide la sonoridad (LUFS), el pico y la corriente continua. Los estilos quedan dentro de unos 3 a 4 LU entre sí. Eso dice que el volumen es parejo, no que la mezcla sea bonita.
