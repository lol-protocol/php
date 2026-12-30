# Música infinita

Aplicación personal de música que no se acaba, hecha con las melodías de tus propios MIDI, y con visualizaciones al estilo de Winamp. Funciona en el navegador, sin servidor, sin dependencias y sin cuentas. Lo que cargues (MIDI y SoundFont) se queda en tu navegador.

![Recorrido por las diez visualizaciones](docs/demo.gif)

- **Música infinita.** Aprende de las canciones que marques y compone sin parar. Va por secciones con su tonalidad, su tempo, su compás, su estilo y una forma (A A' B A…). Cita frases reales de tus canciones, llevadas a la tonalidad del momento y a veces adornadas, y las mezcla con frases nuevas al estilo de esas mismas canciones. Entre secciones modula (a la relativa, a la dominante, un tono más arriba…), y las frases libres pueden sonar en dórico, frigio, mixolidio o lidio. Cada frase cierra con su cadencia, y una segunda voz (la contramelodía) acompaña a la melodía.
- **Buen sonido.** Trae instrumentos propios sintetizados en el navegador: piano aditivo, piano eléctrico FM, cuerdas pulsadas Karplus-Strong, campanas, cuerdas frotadas, pads, coro, vientos y batería. Si cargas una **SoundFont** (`.sf2` o `.sf3`), suena con muestras de instrumentos reales. La mezcla pasa por reverberación de convolución, eco sincronizado con el tempo, un nivelador de sonoridad, un compresor y un limitador. El nivelador (una compresión lenta y fuerte) evita que una sección suene mucho más fuerte que otra: medido en LUFS, la diferencia entre los doce estilos y varias semillas baja de 6,6 a unos 3,4 LU, con el promedio en −13,2 LUFS y los picos por debajo de −1,3 dBFS.
- **Visualizaciones.** Son diez: la **MilkDrop** (WebGL2: cada cuadro se dibuja sobre el anterior, acercado, girado y deformado, con la onda encima), el **espectro** clásico de barras con los picos que caen, el **osciloscopio** (con Lissajous), una **lluvia de notas** que muestra qué toca cada voz y lo que viene, **partículas** que nacen de cada nota y de cada golpe de bombo, una curva de **Lissajous 3D** que gira con la señal estéreo, un **espectro circular** que gira alrededor de la onda, un **túnel de anillos** que se acelera con los graves, un **caleidoscopio de ondas** y una **cascada** (espectrograma que se desplaza hacia la izquierda). Siguen a la música: cada estilo trae su color y su grupo de ajustes de la MilkDrop, que cambian al empezar cada sección.
- **Sesiones.** Guarda como **favorito** lo que suena (la semilla, los ajustes y las canciones en uso), arma **listas de reproducción** con favoritos y MIDI «tal cual», consulta el **historial** de lo que sonó y exporta o importa la sesión entera.
- **Calidad sin pérdida.** Puedes grabar lo que suena en **FLAC** de 16 o 24 bits, o exportar los minutos que quieras en FLAC, WAV o MIDI. La exportación se calcula más rápido que el tiempo real y siempre da la misma música con la misma semilla.

| | |
|---|---|
| ![MilkDrop](docs/capturas/milkdrop.jpg) | ![Espectro](docs/capturas/espectro.jpg) |
| ![Lluvia de notas](docs/capturas/notas.jpg) | ![Osciloscopio](docs/capturas/osciloscopio.jpg) |
| ![Partículas](docs/capturas/particulas.jpg) | ![Lissajous 3D](docs/capturas/lissajous3d.jpg) |
| ![Espectro circular](docs/capturas/circular.jpg) | ![Túnel de anillos](docs/capturas/tunel.jpg) |
| ![Caleidoscopio de ondas](docs/capturas/kaleidoscopio.jpg) | ![Cascada](docs/capturas/cascada.jpg) |

## Uso

Abre `index.html` en el navegador (Chrome, Edge o Firefox; no hace falta servidor) y pulsa **Empezar**. Suena primero con siete melodías de ejemplo de dominio público. Para que suene con las tuyas:

1. Abre el panel con **☰**.
2. En «Biblioteca», usa **Cargar MIDI** o **Cargar carpeta**, o arrastra los `.mid` a la ventana.
3. Marca las canciones que quieras en la mezcla. Cuando hay MIDI propios, los ejemplos empiezan desmarcados.

Cada canción muestra la tonalidad, el tempo, el compás y la cantidad de frases que se detectaron. **▶ tal cual** toca el MIDI sin cambiarlo, con el mismo sintetizador y las mismas visualizaciones. Cuando termina, sigue la música infinita. Si un MIDI no suena como esperabas al citarlo, mira la [guía de MIDI](docs/GUIA-MIDI.md): explica cómo elige la melodía y cómo prepararlo.

**Elegir la pista de la melodía.** Cuando un MIDI tiene más de una pista con notas, su fila trae un selector: «Melodía: automática (pista 2 «Melody»…)» y, debajo, cada pista con su canal, su cantidad de notas y su registro. Elige la que de verdad lleva la melodía y la canción se vuelve a analizar al instante (frases, y citas desde la próxima sección). La última opción, «todas las pistas juntas», toma la línea superior del conjunto: sirve cuando la melodía pasa de un instrumento a otro. La tonalidad y los acordes se siguen detectando de todo el archivo. La elección queda guardada en tu navegador y vuelve a «automática» con la primera opción del selector. Si una pista no tiene una melodía que se pueda usar, avisa y se queda la automática.

![El panel de ajustes](docs/capturas/panel.jpg)

| Ajuste | Qué hace |
|---|---|
| Fidelidad | Cuántos bloques son citas de tus canciones. Con 1 suena casi a las canciones tal cual; con 0, todo es música nueva con su estilo. |
| Variación | Cuánto se transforman las citas: notas de paso, ritmo con puntillo, octava, otro final, inversión. |
| Color modal | Con qué frecuencia una sección toca sus frases libres en un modo (dórico, frigio, mixolidio o lidio, según sea mayor o menor la canción de la que parte). Las citas conservan el modo de su canción. |
| Contramelodía | Cuántas secciones llevan una segunda voz: en terceras por debajo de la melodía, o que le responde en sus silencios. 60 % es lo que trae cada estilo; 0 la quita. |
| Cambios de compás | Cuántas secciones pasan de 3/4 a 4/4 o al revés. Sin cambio, cada sección toma el compás de su canción. |
| Estilo | Ambiente, Pop, Orquestal, Chiptune, Lo-fi, Cajita de música, Bossa nova, Blues, Rock, Barroco, Tango o Jazz (cambian los instrumentos, los patrones del acompañamiento y el swing). En «Automático» cambia de vez en cuando. |
| Tempo | Multiplica el tempo de las canciones. |
| Semilla | La misma semilla da la misma música. Vacía, sale una al azar, y la pantallita muestra cuál fue. |

**Accesibilidad y seguridad visual.** La aplicación pasa axe-core (WCAG 2.2 AA) sin violaciones: tiene su región principal, todos los controles con nombre, y la bienvenida deja «inerte» lo de atrás (el Tab no se escapa detrás de ella). La pantallita de lo que suena no es `aria-live`, para que un lector de pantalla no la lea con cada bloque de música; lo que haces tú se anuncia en el aviso. Los textos sobre las visualizaciones cumplen contraste 4,5:1 aunque detrás haya algo blanco (los paneles son más opacos por eso). Ninguna de las diez visualizaciones pasa de 3 destellos por segundo (WCAG 2.3.1): se mide cuadro a cuadro con pop y chiptune, y en las pruebas un estroboscopio real a 10 Hz se mide como 10. **Menos movimiento** (casilla en la barra de controles) calma las visualizaciones: la MilkDrop con ajustes suavizados y sin latidos de brillo (se mueve un tercio de lo normal), partículas menos y más lentas, Lissajous 3D que gira más despacio, sin cambio automático de visualización. Viene encendido solo si el sistema pide «reducir movimiento»; si lo cambias tú, se recuerda.

Atajos de teclado: **espacio** reproduce o pausa, **N** pasa a otra sección (o sale del modo «tal cual»), **V** cambia de visualización, **P** cambia el ajuste de la MilkDrop, **F** pone la pantalla completa, **R** graba, **H** oculta el panel, **↑** y **↓** suben y bajan el volumen (de 5 en 5 %), **M** silencia y devuelve el sonido sin mover el volumen, y **?** muestra la lista de atajos. El panel también se esconde solo cuando no mueves el ratón. Para probarla la primera vez y contar lo que oyes, ver la [guía para ajustar el sonido](docs/AJUSTAR-EL-SONIDO.md).

### Ajustes de la MilkDrop

En el panel, «MilkDrop» deja elegir uno de los 12 ajustes de fábrica y editar en vivo su zoom, giro, ondulación, estela, color, brillo, la forma de la onda y el espejo. **Guardar como…** guarda el actual con tu nombre (queda en el navegador), **Borrar** quita uno propio, **Exportar** descarga tus ajustes en un JSON e **Importar** carga los de otra persona: los valores fuera de rango se recortan y lo inválido se descarta, con un aviso. **Fijar** evita que cambien solos al empezar cada sección. Cada estilo tiene su grupo de ajustes y su color: Ambiente va con azules y verdes y ajustes lentos, Pop con magentas y ajustes de pulso, Orquestal con dorados, Chiptune con verdes neón, Lo-fi con naranjas, y Cajita de música con lilas.

### Sesiones: favoritos, listas e historial

![El panel de sesiones](docs/capturas/sesiones.jpg)

En el panel, «Sesiones» tiene cuatro partes. Todo queda en tu navegador.

- **Favoritos.** **☆ Guardar lo que suena** guarda la semilla de la sesión, los ajustes del compositor (fidelidad, variación, color modal, contramelodía, cambios de compás, estilo y tempo) qué canciones estaban en uso y qué pista de melodía tenías elegida en cada una (o la automática). **▶** lo toca desde el principio: repone los ajustes, las canciones y sus pistas de melodía, y empieza con esa semilla. La primera sección vuelve a ser la misma, y la música sigue igual que la primera vez mientras no muevas nada. Una misma configuración no se guarda dos veces. Si a un favorito le faltan canciones que ya no están en la biblioteca, o se guardó con otra versión del compositor (los favoritos guardan `G.VERSION`, que sube cuando un cambio hace que una semilla suene distinta; una prueba lo vigila), avisa y suena igual con lo que hay.
- **Listas de reproducción.** Una lista mezcla favoritos (cada uno con los minutos que suena) y MIDI «tal cual» (suenan hasta que terminan). Se tocan en orden o al azar (sin repetir hasta agotar la vuelta) y, si quieres, en bucle. Avanzan solas, y al terminar sigue la música infinita. Un elemento que ya no existe (un favorito borrado, un MIDI que quitaste) se marca y se salta. Con **■ Parar lista** se detiene sin cortar la música.
- **Historial.** Cada fila es una «corrida»: una semilla con su configuración, con los estilos que pasaron, las secciones y cuánto duró. **▶** la vuelve a oír desde el principio y **☆** la guarda como favorita. Si moviste los controles mientras sonaba, la corrida lleva «≈»: ya no sale de su semilla sola, y volver a oírla da la configuración del final. Guarda las últimas 200.
- **Exportar e importar la sesión.** Un JSON con los favoritos, las listas, los ajustes de la aplicación y de la MilkDrop, y qué canciones están en uso. Con **incluir mis MIDI** lleva también esos archivos (los de ejemplo nunca: ya vienen con la aplicación); ese archivo pesa más y lleva la música de tus canciones, así que guárdalo para ti. Al importar, se une con lo que ya tienes: no repite un favorito que ya está, renombra los que chocan por nombre y ajusta las listas importadas a los favoritos que quedaron. Lo importado se sanea (números recortados, textos acotados, lo inválido se descarta con un aviso) y tiene topes: 200 favoritos, 50 listas, 500 canciones y 4 MB por MIDI.

Una semilla que sacas de un favorito no queda guardada como «la semilla» de tus ajustes: al abrir la aplicación otra vez no suena siempre lo mismo. Solo la semilla que escribas tú en el panel queda guardada.

### Mejor sonido: una SoundFont

Los instrumentos propios suenan bien, pero una SoundFont con muestras grabadas suena mucho mejor. Algunas libres y buenas (búscalas por su nombre):

- **GeneralUser GS**: los 128 instrumentos General MIDI y la batería, en unos 30 MB. Es la más equilibrada.
- **FluidR3_GM** (licencia MIT): General MIDI completa, unos 140 MB.
- **MuseScore_General** (licencia MIT): la de MuseScore, General MIDI completa, también en versión `.sf3` (comprimida, mucho más chica).
- **Salamander Grand Piano**, en versión `.sf2`: un piano de cola muy bueno, solo piano.

Cárgala con **Cargar SoundFont** o arrastrándola a la ventana. Queda guardada en el navegador para la próxima vez. Si a la SoundFont le falta un instrumento, ese instrumento suena con el sintetizador propio.

Del formato se usan los rangos, el bucle, la afinación, la atenuación, el paneo, la envolvente de volumen, el filtro, la reverberación, la clase exclusiva, el vibrato y el LFO de modulación (a la afinación, al filtro y al volumen), la envolvente de modulación (a la afinación y al filtro) y los moduladores del archivo, con cualquier fuente (velocidad, nota, controladores, presión, rueda de tono o la salida de otro modulador) y con sus cuatro curvas. La velocidad actúa como en la norma: la amplitud sube como (v/127)² y el filtro se abre. Las muestras izquierda y derecha enlazadas se separan a los lados si la zona no trae paneo. Las `.sf3` (muestras en Ogg Vorbis) se decodifican con el navegador antes de tocar, de a poco: una nota cuya muestra aún no está decodificada suena esa vez con el instrumento propio.

La aplicación no genera controles MIDI: los moduladores del archivo que dependen de ellos (rueda de modulación, volumen, expresión, paneo, reverberación, rueda de tono, presión) se evalúan con los valores de reposo (volumen 100, expresión 127, paneo en el centro, rueda de tono al medio, el resto en 0). Los moduladores enlazados a otros se resuelven (un ciclo vale cero). De los moduladores por defecto de la norma se aplican los que valen cero en reposo y responden a los controles (rueda de modulación y presión al vibrato, paneo CC10 y expresión CC11); no se aplican el volumen (CC7), la reverberación (CC91), el coro (CC93) ni la rueda de tono, porque la mezcla ya tiene sus propios controles. `SoundFont.regiones()` acepta un último argumento con los controles (`{ cc: { 1: 64 }, rueda, presion, sensibilidad }`) para quien quiera moverlos.

### Grabar y exportar

- **● Grabar** guarda lo que suena, tal cual, en FLAC (16 o 24 bits, en «Guardar»). Al detenerla se descarga el archivo.
- **Exportar** calcula de 1 a 120 minutos desde el principio, con la semilla y los ajustes del momento, en FLAC (16 o 24 bits), WAV o MIDI. El audio se calcula por tramos de dos minutos, así que una hora no necesita una hora de audio en memoria. Cada tramo arranca 12 segundos antes, para que las notas largas y la reverberación del tramo anterior empalmen sin costura. El MIDI va a 120 bpm fijos, con un pulso por cada medio segundo, así que sus tiempos son exactos; los cambios de instrumento van dentro de cada pista.

El codificador FLAC es propio (`js/flac.js`): cada canal de cada bloque se guarda con el más corto entre constante, literal, predictor fijo y predictor lineal (LPC de orden 4, 8 o 12, con ventana de Tukey, Levinson-Durbin y coeficientes de 13 bits), con código de Rice por particiones y decorrelación estéreo. En música generada por la propia aplicación ocupa entre un 3 y un 6 % menos que el predictor fijo solo, y queda a la par del codificador FLAC de ffmpeg (nivel 5: igual o menos; nivel 8: dentro de un 0,5 %). Codifica unas 14 veces más rápido que el tiempo real. Las muestras son exactamente las mismas que en un WAV, y el archivo lleva su MD5, así que `flac -t` y ffmpeg pueden verificarlo.

## Privacidad y derechos

- No se sube nada. Los MIDI, la SoundFont y tus ajustes se guardan en el almacenamiento de tu navegador (IndexedDB y localStorage). Puedes quitar los MIDI de la biblioteca con ✕, o borrarlo todo borrando los datos del sitio.
- Las melodías de ejemplo (`js/ejemplos.js`) son de dominio público: tradicionales o de compositores muertos hace más de 70 años, y escritas a mano para este proyecto.
- El `.gitignore` de esta carpeta ignora `.mid`, `.sf2`, `.sf3`, `.flac` y `.wav`, para que lo tuyo no termine en el repositorio por accidente.
- La aplicación es para uso personal: lo que genera se basa en las melodías de tus MIDI, y si esas canciones tienen dueño, las grabaciones también llevan su música.

## Cómo compone

1. **Análisis** (`js/analisis.js`). En cada MIDI busca la pista más melódica: la más aguda, la menos polifónica y la que tenga un nombre como «melody» o «voz» (detalle en la [guía de MIDI](docs/GUIA-MIDI.md)). De esa pista toma la línea superior y la cuantiza a semicorcheas o tresillos. La tonalidad sale por Krumhansl-Schmuckler, ayudado por la nota del bajo al principio y al final. La melodía se guarda en **grados de la escala**, no en semitonos, y se corta en frases en los silencios, en las notas largas o cada cuatro compases. Los acordes se detectan cada medio compás y se guardan relativos a la tónica.
2. **Modelos** (`js/generador.js`). Una cadena de Markov de orden 1 a 3 aprende los intervalos y ritmos de todas las melodías marcadas. Otra, de orden 1 a 2, aprende las progresiones de acordes, por separado en mayor y en menor.
3. **Secciones.** Cada sección se ancla en una de las canciones, de la que toma el modo, el compás y el tempo. Además elige estilo, instrumentos y una forma. Cada bloque de la forma es una **cita**, que sigue la canción frase a frase y toca sus acordes, o una **frase libre**, que sale de las cadenas y cae en notas del acorde en los tiempos fuertes. Las letras repetidas de la forma (A, A') son la misma idea con variaciones, y eso es lo que hace que suene a música y no a notas al azar.
4. **Color modal.** Una sección puede tocar sus frases libres en un modo: dórico o frigio si la canción es menor, mixolidio o lidio si es mayor. Cada modo trae sus progresiones (por ejemplo, bVII–I en mixolidio o IV–i en dórico) y la melodía cae en su escala. Las citas conservan el modo de su canción, porque sus acordes son los originales.
5. **Cadencias.** Cada frase libre cierra con sentido. La primera de cada pareja de bloques queda abierta, en semicadencia sobre la dominante. La última de la sección cierra con cadencia auténtica (dominante a tónica, o la del modo), y la melodía cae sobre la tónica. Una frase que se repite al final de la sección se cierra aunque la primera vez haya quedado abierta.
6. **Contramelodía.** Una segunda voz, con su instrumento, va en terceras por debajo de la melodía (saltándose algunas notas, y en nota del acorde en los tiempos fuertes), o le responde: llena sus silencios con una figura por grados conjuntos en sentido contrario al último movimiento, y sostiene una nota del acorde bajo cada nota larga. Nunca va en unísono ni por encima.
7. **Compás.** Cada sección toma el compás de su canción (3/4 o 4/4) y, a veces, cambia al otro al empezar. Las citas se sacan de canciones del mismo compás cuando las hay.
8. **Arreglo.** La melodía, los acordes (con conducción de voces: cada acorde queda cerca del anterior), el bajo, el arpegio y la batería salen de patrones por estilo. Cada nota lleva un poco de humanización en el tiempo y en la fuerza. Hay swing en lo-fi, jazz (0,85) y blues (1, el shuffle de tresillo). Cada estilo tiene lo suyo: la guitarra y la clave de la bossa nova, el boogie del blues sobre séptimas dominantes, el rasgueo apagado del rock, el bajo caminante con ride del jazz, el bajo de Alberti y el clavecín del barroco, y los cuatro tiempos marcados del tango.

Todo es determinista con la semilla: el mismo generador da la misma música en vivo, en la exportación y en las pruebas. Agregar estilos cambia qué estilo sale en «Automático» con una semilla dada, así que subió la versión del compositor (2): un favorito guardado con la versión 1 avisa con «⚠» que puede sonar distinto.

## Contenido

| Archivo | Qué es |
|---|---|
| `index.html`, `css/estilo.css` | La aplicación. |
| `js/midi.js` | Lectura y escritura de archivos MIDI estándar (SMF): la API pública, que junta las piezas de abajo. Navegador y Node. |
| `js/comun.js` | Lo que usan módulos sin relación entre sí: acotar un número, limpiar un texto que se va a mostrar, el canal de la batería, pasar a bytes y leer un archivo que puede venir dañado. |
| `js/midi-bytes.js` | Lectura de bytes y cabeceras, y el tempo por omisión. |
| `js/midi-pista.js` | Lectura de una pista y el reloj de ticks a segundos. |
| `js/midi-lectura.js` | Lectura de un archivo completo: notas emparejadas, tempos y compases. |
| `js/midi-escritura.js` | Escritura de un SMF de formato 1. |
| `js/teoria.js` | Teoría musical mínima (escalas, grados, tonalidad y acordes): la API pública, que junta las piezas de abajo. Navegador y Node. |
| `js/teoria-escalas.js` | Nombres de notas, escalas, perfiles de tonalidad y su detección. |
| `js/teoria-acordes.js` | Tipos de acorde, detección, grados diatónicos y nombres (cifrado y romano). |
| `js/analisis.js` | Análisis de una canción MIDI (tonalidad, melodía en grados, frases y acordes): la API pública, que junta las piezas de abajo. Navegador y Node. |
| `js/analisis-notas.js` | Cuantización de duraciones e inicios, y puntaje de una pista como melodía. |
| `js/analisis-pistas.js` | Agrupar las notas por pista y canal, y elegir candidatas a melodía. |
| `js/analisis-frases.js` | Segmentación en frases y extracción de acordes. |
| `js/analisis-cancion.js` | El análisis de una canción completa. |
| `js/ejemplos.js` | Las siete melodías de dominio público y su conversión a MIDI. |
| `js/generador.js` | El compositor infinito: la clase `Generador` (estado, configuración y avance en el tiempo) y la API pública; enchufa los métodos de los módulos siguientes. |
| `js/generador-modelo.js` | Modelos aprendidos: las cadenas de Markov de la melodía y de los acordes. |
| `js/generador-secciones.js` | Métodos de `Generador`: secciones (tonalidad, modos, tempo, estilo, compás) y bloques. |
| `js/generador-frases.js` | Métodos de `Generador`: citas, frases libres, progresiones y cadencias. |
| `js/generador-melodia.js` | Métodos de `Generador`: melodía de Markov y contramelodía. |
| `js/generador-variacion.js` | Método de `Generador`: variaciones de un material. |
| `js/generador-arreglo.js` | Método de `Generador`: arreglo a las cinco voces y la batería. |
| `js/azar.js` | Azar con semilla: la misma semilla da siempre la misma secuencia. Lo usa `generador.js`. |
| `js/estilos.js` | Los estilos musicales (instrumentos, patrones, tempo y color). Solo datos. |
| `js/baterias.js` | Patrones de batería y su volumen por juego. Solo datos. |
| `js/progresiones.js` | Progresiones, cadencias, modos de color y rango de la melodía. Solo datos. |
| `js/patrones.js` | Patrones con que se tocan los acordes, el bajo y el arpegio: la API pública, que junta las piezas de abajo. Navegador y Node. |
| `js/patrones-ritmo.js` | El pulso que comparten los tres patrones. |
| `js/patrones-acordes.js` | El patrón de los acordes. |
| `js/patrones-bajo.js` | El patrón del bajo. |
| `js/patrones-arpegio.js` | El patrón del arpegio. |
| `js/voces.js` | Conducción de voces y eventos de un MIDI «tal cual». |
| `js/sf2.js` | Lector de SoundFont 2 y 3: la API pública, que junta las piezas de abajo. Navegador y Node. |
| `js/sf2-generadores.js` | Tabla de generadores y valores por omisión. |
| `js/sf2-bytes.js` | Ayudas de bajo nivel: bytes, nombres, rangos y acotar. |
| `js/sf2-moduladores.js` | Moduladores: fuentes, curvas y su aplicación. |
| `js/sf2-lectura.js` | Lectura del archivo: bloques, presets, instrumentos y muestras. |
| `js/sf2-regiones.js` | Qué zonas tocar para un banco, programa, nota y velocidad. |
| `js/sf2-muestras.js` | Datos de muestra, decodificación de SoundFont 3 y lista de presets. |
| `js/flac.js` | Codificador FLAC y escritor WAV: la API pública, que junta las piezas de abajo. Navegador y Node. |
| `js/flac-bits.js` | Escritor de bits y unión de partes de bytes. |
| `js/flac-hash.js` | CRC-8, CRC-16 y MD5. |
| `js/flac-rice.js` | Predictores fijos y código de Rice. |
| `js/flac-lpc.js` | Predicción lineal (LPC). |
| `js/flac-subtrama.js` | Escritura de una subtrama y utilidades de cabecera. |
| `js/flac-codificador.js` | El codificador FLAC: bloques, estéreo, cabeceras y STREAMINFO. |
| `js/flac-wav.js` | Escritor WAV PCM. |
| `js/dsp.js` | Procesamiento de señal de los instrumentos propios: la API pública, que junta las piezas de abajo. Navegador y Node. |
| `js/dsp-recetas.js` | Frecuencia de una nota y receta de cada programa GM. |
| `js/dsp-sintesis.js` | Filtros, ruido, síntesis aditiva y Karplus-Strong. |
| `js/dsp-instrumentos.js` | Recetas pre-renderizadas de cada instrumento y de la batería. |
| `js/dsp-impulso.js` | Respuesta al impulso de la reverberación. |
| `js/sintetizador.js` | Motor de Web Audio: el constructor (cadena de mezcla, reverberación, eco, nivelador y limitador) y la API; junta los módulos de abajo. Solo navegador. |
| `js/sintetizador-config.js` | Configuración de cada canal y ajustes del nivelador. |
| `js/sintetizador-canales.js` | Canales, volumen, tempo y el paso de cada evento a su voz. |
| `js/sintetizador-timbres.js` | Los timbres de los instrumentos sostenidos (cuerdas, pad, coro, órgano…) y la envolvente de cada uno. |
| `js/sintetizador-interno.js` | Instrumentos propios (percutidos en caché y sostenidos) y la batería. |
| `js/sintetizador-sf.js` | Tocar con una SoundFont: muestras, LFO, envolventes y precarga. |
| `js/visual-puro.js` | Lo que las visualizaciones calculan sin dibujar: la API pública, que junta las piezas de abajo. Navegador y Node. |
| `js/visual-puro-ajustes.js` | Ajustes de la MilkDrop: límites, validación, mezcla, importación y exportación, y cuáles van con cada estilo. |
| `js/visual-puro-particulas.js` | El sistema de partículas. |
| `js/visual-puro-notas.js` | Posición y color de cada nota en la lluvia de notas. |
| `js/visual-puro-forma3d.js` | Proyección 3D del Lissajous y el túnel de anillos. |
| `js/visual-puro-espectro.js` | Barras del espectro con picos que caen, y colores de la cascada. |
| `js/visualizador.js` | Las diez visualizaciones: la clase (estado, ajustes, bucle y elección de modo). Solo navegador. |
| `js/visual-analizador.js` | Dibujo del espectro clásico, el osciloscopio y la cascada. |
| `js/visual-notas.js` | Dibujo de la lluvia de notas y las partículas. |
| `js/visual-radial.js` | Dibujo del espectro circular y el caleidoscopio de ondas. |
| `js/visual-3d.js` | Dibujo del Lissajous 3D y el túnel de anillos. |
| `js/visual-milkdrop.js` | MilkDrop en canvas 2D (respaldo), paso entre ajustes y forma de la onda. |
| `js/visual-shaders.js` | Shaders de la MilkDrop en WebGL2 y el compilador de programas. |
| `js/visual-milkdrop-gl.js` | MilkDrop en WebGL2: programas, texturas y cada cuadro. |
| `js/panel-visual.js` | El panel de ajustes de la MilkDrop: crea el espacio que comparten los módulos de abajo. Solo navegador. |
| `js/panel-visual-controles.js` | Los controles del panel: deslizadores, forma de la onda, espejo y lista de ajustes. |
| `js/panel-visual-acciones.js` | Guardar, borrar, exportar e importar los ajustes propios. |
| `js/sesiones.js` | Favoritos, historial, listas de reproducción y exportación e importación de la biblioteca con su configuración: la API pública, que junta las piezas de abajo. Lógica pura. |
| `js/sesiones-saneado.js` | Saneado y comparación de lo que viene de fuera: ajustes, canciones, pistas e identificadores. |
| `js/sesiones-favoritos.js` | Favoritos: crear, validar, renombrar y quitar. |
| `js/sesiones-historial.js` | Historial por «corrida» (una semilla con su configuración). |
| `js/sesiones-listas.js` | Listas de reproducción: elementos, orden y paso al siguiente. |
| `js/sesiones-archivo.js` | Exportar e importar la sesión (JSON) y fusionarla con la actual. |
| `js/panel-sesiones.js` | El panel de sesiones y el reproductor de listas: crea el espacio que comparten los módulos de abajo y los ganchos con la aplicación. Solo navegador. |
| `js/panel-sesiones-ayudas.js` | Fechas, duraciones y piezas de la lista (botón, fila, celda). |
| `js/panel-sesiones-favoritos.js` | La lista de favoritos y el botón de guardar el que suena. |
| `js/panel-sesiones-historial.js` | El historial: cada corrida, volver a oírla o guardarla como favorita. |
| `js/panel-sesiones-listas.js` | Las listas de reproducción: elegir, crear, renombrar, borrar y editar. |
| `js/panel-sesiones-reproductor.js` | El reproductor de listas: arrancar, parar, siguiente y texto de estado. |
| `js/panel-sesiones-archivo.js` | Exportar e importar la sesión desde el panel. |
| `js/planificador.js` | Cuánto se programa por delante, los tramos de la exportación y los nombres de archivo. |
| `js/almacen.js` | Almacenamiento en el navegador: la API de siempre, que junta los dos módulos de abajo. Solo navegador. |
| `js/almacen-bd.js` | IndexedDB: los MIDI y la SoundFont del usuario. |
| `js/almacen-local.js` | localStorage: ajustes, ajustes de la MilkDrop, pistas, canciones apagadas y sesiones. |
| `js/exportar.js` | Grabación en vivo y exportación de N minutos: junta las acciones de los dos módulos de abajo. Solo navegador. |
| `js/exportar-grabacion.js` | Grabación en vivo a FLAC (AudioWorklet, o ScriptProcessor si no hay). |
| `js/exportar-archivo.js` | Exportación de N minutos a FLAC, WAV o MIDI. |
| `js/app.js` | Arranca la aplicación: expone `window.MusicaInfinita` (para las pruebas) y llama a `iniciarInterfaz` al cargar la página. Solo navegador. |
| `js/app-estado.js` | El estado de la aplicación, los ajustes guardados y el espacio compartido `AppMusica`, donde cada `app-*.js` deja sus funciones. |
| `js/app-biblioteca.js` | La biblioteca (ejemplos y MIDI propios), su guardado y la pista de melodía. |
| `js/app-lista.js` | La lista de canciones del panel. |
| `js/app-soundfont.js` | Cargar la SoundFont o volver a los instrumentos propios. |
| `js/app-info.js` | El título, el detalle y los acordes de lo que suena, y el cambio de visualización. |
| `js/app-sonido.js` | Generador, arranque del audio, planificación por bloques y paso entre secciones. |
| `js/app-ajustes.js` | Leer y aplicar la configuración: favoritos, sesiones e importación. |
| `js/app-pantalla.js` | Aviso, deslizadores, volumen, silencio, panel, descarga y pantalla completa. |
| `js/app-gestos.js` | El teclado, el arrastre de archivos, el panel que se esconde y las teclas multimedia. |
| `js/app-interfaz.js` | Engancha los controles; arranca la grabación y la exportación. |
| `js/dom.js` | Las opciones de los desplegables. |
| `docs/` | La [guía de MIDI](docs/GUIA-MIDI.md), la guía para [probarla y ajustar el sonido](docs/AJUSTAR-EL-SONIDO.md), las capturas y el GIF de este README. |
| `pruebas/` | Pruebas en Node (`*.test.js`) y en Chromium (`navegador.js`, `navegador-danado.js`). `ayudas/` arma una SoundFont mínima (con variante `.sf3`), trae un decodificador FLAC de prueba, las mutaciones con las que se dañan archivos a propósito, un AudioContext falso, un DOM falso (`dom-falso.js`, con el que se fija el cableado de la interfaz, el panel de la MilkDrop y la grabación sin navegador), y lo que comparten las pruebas para abrir Chromium (`navegador.js`) y para cargar módulos de navegador en Node (`modulos.js`). |
| `eslint.config.cjs` | La configuración de ESLint (errores reales, no estilo). |

Los módulos de lógica (`midi`, `teoria`, `analisis`, `ejemplos`, `generador`, `sf2`, `flac`, `dsp`, `visual-puro`, `planificador` y `sesiones`) son funciones puras. Corren igual en el navegador, cargados como `<script>`, y en Node, con `require`. El resto toca el navegador (audio, canvas, WebGL, almacenamiento).

## Pruebas

```
node --test 'pruebas/*.test.js'
node pruebas/navegador.js
node pruebas/navegador-danado.js
node pruebas/mezcla.js
NODE_PATH=... node pruebas/accesibilidad.js   # necesita playwright y axe-core
```

Para la cobertura y el lint, tal como los corre la CI:

```
node --test --experimental-test-coverage --test-coverage-include='js/**' \
  --test-coverage-lines=90 --test-coverage-branches=80 --test-coverage-functions=90 'pruebas/*.test.js'
npm install --no-save --no-package-lock eslint@10.15.0 @eslint/js@10.0.1 && npx eslint .
```

La primera tanda prueba el MIDI (ida y vuelta, tempos, running status), la teoría, el análisis de los ejemplos, el generador (determinismo, continuidad, fidelidad, escala, estilos, modos, cadencias, contramelodía y compás), el lector de SoundFont (zonas, moduladores y sus curvas, LFO, envolvente de modulación, muestras enlazadas y `.sf3`), el FLAC, las recetas del sintetizador (y la envolvente de una SoundFont, con un contexto de audio falso), la parte pura de las visualizaciones, el planificador, las sesiones (favoritos, historial, listas, exportar e importar, con topes y saneo) y el reproductor de listas (con un DOM falso), una guarda que obliga a subir la versión del compositor si una semilla fija cambia de sonido, y el rendimiento y la memoria en sesiones largas (una hora de música se genera de una vez, doce horas no acumulan memoria y el costo por cuadro no crece). Para el FLAC hay tres comprobaciones: la ida y vuelta exacta con un decodificador propio que verifica los CRC y el MD5, la lectura bit a bit con ffmpeg (si está instalado) y la afinación de las recetas. Los módulos de lógica quedan por encima del 90 % de líneas cubiertas.

`pruebas/robustez.test.js` daña archivos a propósito, con un generador pseudoaleatorio de semilla fija (así un fallo se repite): 6 000 variantes de MIDI (bits cambiados, cortes, bloques duplicados, tamaños gigantes, bytes al azar), 5 000 de SoundFont, 3 000 sesiones y 3 000 ajustes de la MilkDrop, más casos hostiles escritos a mano (un compás de 127/2^192, un MIDI de 100 000 notas, JSON anidado, claves como `__proto__`). Cada una tiene que terminar rápido y dar un archivo que se pueda usar de punta a punta (leer, analizar y componer) o un `Error` con una frase clara: nunca un cuelgue, un `RangeError` crudo ni un valor imposible. `pruebas/navegador-danado.js` hace lo mismo en Chromium con lo que guarda el navegador (ajustes, listas, sesiones, MIDI y SoundFont en IndexedDB corruptos o editados a mano) y con archivos rotos cargados desde la pantalla: la aplicación arranca, la música sigue, el aviso dice qué archivo no pudo leer y la consola queda limpia.

`pruebas/mezcla.js` exporta 30 s de cada estilo con dos semillas y mide, con la sonoridad de la norma BS.1770 (que se verifica contra el filtro `ebur128` de ffmpeg), que ningún estilo ni sección suene mucho más fuerte que otro (rango de 4,5 LU como máximo, entre −17 y −10 LUFS), que los picos queden por debajo de −1 dBFS y que no haya corriente continua. Tarda unos 2 minutos y medio. `pruebas/accesibilidad.js` pasa axe-core (WCAG 2.0, 2.1 y 2.2 AA y buenas prácticas) en la bienvenida, sonando y con el panel abierto; comprueba el teclado (foco en «Empezar», que el Tab no entre detrás de la bienvenida, que llegue a los controles); mide los destellos por segundo de las diez visualizaciones con pop y chiptune (tope de 3, con un estroboscopio real como control positivo); y comprueba «menos movimiento». `pruebas/contraste.test.js` calcula el contraste de los textos en el peor caso (fondo blanco o negro detrás), con los colores de `css/estilo.css`. La segunda abre la aplicación en Chromium: arranca y suena, cada una de las diez visualizaciones deja píxeles dibujados, el color y los ajustes siguen al estilo, el panel de ajustes de la MilkDrop (elegir, editar, guardar, exportar, importar con recorte y descartes, y borrar) funciona, un favorito repone sus ajustes y canciones y suena su misma primera sección, el historial marca los cambios en vivo, una lista avanza sola entre favoritos y MIDI y al terminar reanuda la música infinita, la sesión exportada vuelve entera al importarla (sin duplicar al repetirlo), una SoundFont con vibrato y envolvente de modulación suena, una `.sf3` con Ogg Vorbis hecho por ffmpeg se decodifica y suena, las voces y las notas de la visualización tienen tope, y un FLAC exportado se verifica. Necesita el paquete `playwright`; en las sesiones en la nube ya está instalado globalmente: `NODE_PATH=$(npm root -g) node pruebas/navegador.js`.

`.github/workflows/pruebas-musica-infinita.yml` corre las pruebas con cobertura, ESLint, las de Chromium (la normal y la de datos dañados), la de la mezcla y la de accesibilidad cuando cambia esta carpeta.

## Límites conocidos

- La detección de melodía es una heurística. Si elige mal (una melodía en una pista grave, o un arpegio continuo que toma por melodía), la pista se corrige a mano con el selector de la fila. Un MIDI con la melodía repartida entre instrumentos se arregla con «todas las pistas juntas». La tonalidad y los acordes también pueden salir errados en música muy cromática o modal. La [guía de MIDI](docs/GUIA-MIDI.md) explica cómo revisarlo y corregirlo.
- Las citas solo toman la melodía y la armonía de la canción, no su arreglo: el acompañamiento lo pone el estilo.
- Todo se probó con instrumentos propios y con SoundFont de prueba, no con una SoundFont comercial grande: el balance de volúmenes con GeneralUser GS o FluidR3_GM puede pedir ajustes.
- Un favorito reproduce la misma música mientras el compositor sea de la misma versión y las canciones sigan en la biblioteca. Si mueves los controles mientras suena, lo que oyes ya no sale de la semilla sola (la corrida del historial lo marca con «≈»). Al importar una sesión, la semilla escrita a mano que traiga entre sus ajustes no reinicia la música que está sonando: vale desde que empiezas de nuevo.
- Los moduladores de la SoundFont que dependen de controles MIDI se evalúan con el reposo: no hay en la pantalla una rueda de modulación ni un pedal que los mueva (ver arriba).
- La MilkDrop necesita WebGL2; sin WebGL2 se ve una versión más simple en canvas 2D.
- «Cargar carpeta» depende de `webkitdirectory`, que no está en todos los navegadores. Siempre se puede arrastrar la carpeta o elegir varios archivos.
