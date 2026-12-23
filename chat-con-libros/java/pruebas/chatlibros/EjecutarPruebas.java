package chatlibros;

import java.io.FileDescriptor;
import java.io.FileOutputStream;
import java.io.IOException;
import java.io.PrintStream;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.nio.charset.Charset;
import java.util.Locale;

/**
 * Pruebas del port a Java, sin dependencias. Se corren desde la carpeta del proyecto
 * (chat-con-libros/) y comprueban lo mismo que pruebas/ejecutar.php:
 *
 *   javac -encoding UTF-8 -d /tmp/out $(find java -name '*.java')
 *   java -cp /tmp/out chatlibros.EjecutarPruebas
 */
public final class EjecutarPruebas {
    static int total = 0;
    static int fallos = 0;

    static byte[] unir(byte[] a, byte[] b) {
        byte[] r = new byte[a.length + b.length];
        System.arraycopy(a, 0, r, 0, a.length);
        System.arraycopy(b, 0, r, a.length, b.length);
        return r;
    }

    private EjecutarPruebas() {
    }

    static void comprobar(String nombre, boolean ok, String detalle) {
        total++;
        if (ok) {
            System.out.println("  ok    " + nombre);
            return;
        }
        fallos++;
        System.out.println("  FALLA " + nombre + (detalle.isEmpty() ? "" : " — " + detalle));
    }

    static void comprobar(String nombre, boolean ok) {
        comprobar(nombre, ok, "");
    }

    static List<String> codigos(List<Idioma> idiomas) {
        return idiomas.stream().map(Idioma::codigo).toList();
    }

    static List<String> terminos(String codigo, String texto) {
        return Idioma.cargar(codigo).terminos(texto);
    }

    /** El conversador de un libro de la carpeta del proyecto, con sus sinónimos. */
    static Conversador conversadorDe(String ruta) throws IOException {
        Libro l = Libro.desdeArchivo(raiz.resolve(ruta));
        return new Conversador(l, Sinonimos.paraLibro(l, raiz.resolve(ruta)));
    }

    /** Qué número de pasaje del libro es una cita; -1 si no es ninguno. */
    static int numeroDePasaje(Conversador conversador, Conversador.Cita cita) {
        return conversador.libro().pasajes().stream().map(Pasaje::texto).toList().indexOf(cita.texto());
    }

    /** Si entre las citas de una pregunta está alguno de los pasajes aceptables («3,4»: sus números en el libro). */
    static boolean aciertaPasaje(Conversador conversador, String pregunta, String aceptables) {
        return conversador.pasajesPara(pregunta, Conversador.MAX_CITAS).stream()
                .anyMatch(cita -> List.of(aceptables.split(",")).contains(String.valueOf(numeroDePasaje(conversador, cita))));
    }

    /** Aciertos y total de pruebas/datos/evaluacion.tsv: el primer o segundo resultado es un pasaje aceptable. */
    static int[] evaluar(Path raiz, Indice indice, Sinonimos sinonimos) throws IOException {
        int aciertos = 0;
        int filas = 0;
        for (String[] campos : Lineas.filasDelArchivo(raiz.resolve("pruebas/datos/evaluacion.tsv"))) {
            List<String> terminos = Normalizador.terminos(campos[0]);
            if (sinonimos != null) {
                terminos = sinonimos.expandir(terminos);
            }
            List<String> aceptables = List.of(campos[1].split(","));
            filas++;
            for (Indice.Resultado r : indice.buscar(terminos, Conversador.MAX_CITAS)) {
                if (r.puntaje() >= Conversador.UMBRAL && aceptables.contains(String.valueOf(r.pasaje()))) {
                    aciertos++;
                    break;
                }
            }
        }
        return new int[] {aciertos, filas};
    }

    static Path raiz;
    static Libro libro;
    static Sinonimos sinonimos;
    static Conversador conversador;
    static Indice indiceLibro;
    static Map<String, Libro> muestras;
    static Map<String, Conversador> conversadores;

    /** Una sección de pruebas: si lanza una excepción cuenta como una FALLA en vez de tumbar todo el recorrido. */
    @FunctionalInterface
    private interface Seccion {
        void correr() throws Exception;
    }

    private static void seccion(String titulo, Seccion cuerpo) {
        System.out.println(titulo);
        try {
            cuerpo.correr();
        } catch (Throwable e) {
            comprobar(titulo + ": la sección terminó con una excepción", false, e.toString());
        }
    }

    public static void main(String[] args) throws IOException {
        // La salida va en UTF-8 aunque la configuración regional de la JVM no lo sea.
        System.setOut(new PrintStream(new FileOutputStream(FileDescriptor.out), true, StandardCharsets.UTF_8));
        raiz = Path.of(".");
        libro = Libro.desdeArchivo(raiz.resolve("datos/estaticos/ejemplos/muestra.txt"));
        sinonimos = Sinonimos.desdeArchivos(raiz.resolve("datos/estaticos/sinonimos/es.tsv"));
        conversador = new Conversador(libro, sinonimos);

        seccion("Normalizador", PruebasNucleo::normaliza);
        seccion("Libro", PruebasNucleo::libro);
        seccion("Sinonimos", PruebasNucleo::sinonimos);
        seccion("Indice", PruebasNucleo::indice);
        seccion("Conversador", PruebasNucleo::conversador);
        seccion("Vectores (pruebas/datos/vectores.tsv)", PruebasBusqueda::vectores);
        seccion("Codificación del archivo", PruebasBusqueda::codificacion);
        seccion("Evaluación de la búsqueda (pruebas/datos/evaluacion.tsv)", PruebasBusqueda::evaluacion);
        seccion("Idiomas (perfiles, plegado, detección: datos/estaticos/idiomas/*.tsv)", PruebasIdiomas::idiomas);
        seccion("Libro en cada idioma", PruebasIdiomas::libroPorIdioma);
        seccion("Preguntas y respuestas en cada idioma", PruebasIdiomas::respuestasPorIdioma);
        seccion("Evaluación en cada idioma (pruebas/datos/evaluacion-idiomas.tsv)", PruebasIdiomas::evaluacionPorIdioma);
        seccion("Vectores entre idiomas (pruebas/datos/vectores-idiomas.tsv y vectores-libros.tsv)", PruebasIdiomas::vectoresEntreIdiomas);
        seccion("Preguntas en otro idioma (datos/estaticos/equivalencias.tsv)", PruebasIdiomas::preguntasEnOtroIdioma);
        seccion("Módulos (Raiz, Cjk, Intenciones, DetectorDeIdioma, TextoPlano, BuscadorDePasajes, RespuestasDeReglas)", PruebasModulos::modulos);
        seccion("Libro largo (pruebas/datos/vectores-largo.tsv)", PruebasLargo::vectoresLargo);
        seccion("Reordenamiento por proximidad (libro largo)", PruebasLargo::proximidad);
        seccion("Terminal (Chat en otro proceso) y carpeta de datos", PruebasTerminal::datos);
        seccion("Terminal: argumentos, errores y conversación", PruebasTerminal::chat);
        System.out.println("\n" + total + " pruebas, " + fallos + " fallos");
        System.exit(fallos == 0 ? 0 : 1);
    }
}
