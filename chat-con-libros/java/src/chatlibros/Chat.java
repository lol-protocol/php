package chatlibros;

import java.io.BufferedReader;
import java.io.FileDescriptor;
import java.io.FileOutputStream;
import java.io.IOException;
import java.io.InputStreamReader;
import java.io.PrintStream;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.List;
import java.util.Locale;

/**
 * Chat en la terminal con un libro (equivale a bin/chat.php):
 *
 *   java -cp out chatlibros.Chat                 # usa datos/estaticos/ejemplos/muestra.txt
 *   java -cp out chatlibros.Chat ruta/libro.txt
 */
public final class Chat {
    private Chat() {
    }

    /** Escribe el mensaje por la salida de errores y termina con error: lo que repetía cada comprobación de main. */
    private static void fallar(String mensaje) {
        System.err.println(mensaje);
        System.exit(1);
    }

    public static void main(String[] args) throws IOException {
        System.setOut(new PrintStream(new FileOutputStream(FileDescriptor.out), true, StandardCharsets.UTF_8));
        // También los errores: System.err usa la codificación de la plataforma y sin esto salían «Opci?n».
        System.setErr(new PrintStream(new FileOutputStream(FileDescriptor.err), true, StandardCharsets.UTF_8));
        if (args.length > 0 && List.of("-h", "--help", "--ayuda").contains(args[0])) {
            System.out.println("Uso: java -cp <carpeta> chatlibros.Chat [libro.txt]");
            System.out.println("Sin argumento usa datos/estaticos/ejemplos/muestra.txt. El port a Java lee un .txt a la vez y sin IA:");
            System.out.println("para EPUB, Word, PDF, carpetas de libros, --ia o --estilo usa php bin/chat.php.");
            return;
        }
        if (args.length > 1) {
            fallar("Solo se acepta un libro (llegó también: " + args[1] + ").");
        }
        if (args.length == 1 && args[0].startsWith("-")) {
            fallar("Opción desconocida: " + args[0] + ". El port a Java solo acepta la ruta de un .txt (--ayuda).");
        }
        Path ruta = Path.of(args.length > 0 ? args[0] : "datos/estaticos/ejemplos/muestra.txt");
        if (Files.isDirectory(ruta) || ruta.toString().toLowerCase(Locale.ROOT).matches("(?s).*\\.(epub|docx|pdf)")) {
            fallar("El port a Java lee un .txt a la vez: para un EPUB, un Word, un PDF o una carpeta de libros usa php bin/chat.php.");
        }
        if (!Files.isRegularFile(ruta)) {
            fallar("No encuentro el libro: " + ruta);
        }
        Libro libro = null;
        try {
            libro = Libro.desdeArchivo(ruta);
        } catch (IOException e) {
            fallar("No se pudo leer el libro: " + e.getMessage());
        }
        if (libro.pasajes().isEmpty()) {
            fallar("El archivo no tiene texto que leer: " + ruta);
        }
        // Los sinónimos del idioma del libro (datos/estaticos/sinonimos/<código>.tsv) y los del libro (<libro>.sinonimos.tsv).
        Sinonimos sinonimos = Sinonimos.paraLibro(libro, ruta);
        Conversador conversador = new Conversador(libro, sinonimos);

        // Los textos de arranque van en el idioma del libro, como en PHP.
        System.out.println(libro.perfil().mensaje("cli.cabecera", "titulo", libro.titulo(), "autor", libro.autor(),
                "n", String.valueOf(libro.pasajes().size()), "idioma", libro.idioma()));
        System.out.println(libro.perfil().mensaje("cli.escribe"));

        // Se leen los bytes tal cual (Latin-1 no pierde ninguno) y aUtf8 decide: una terminal vieja puede escribir en Windows-1252.
        BufferedReader entrada = new BufferedReader(new InputStreamReader(System.in, StandardCharsets.ISO_8859_1));
        String anterior = ""; // la última pregunta con tema, para «¿Y la hermana?» (ver Dialogo.php)
        while (true) {
            System.out.print("\n> ");
            String linea = entrada.readLine();
            if (linea == null) {
                System.out.println();
                break;
            }
            String pregunta = Lineas.recortar(Normalizador.aUtf8(linea.getBytes(StandardCharsets.ISO_8859_1)));
            if (List.of("salir", "exit", "chao").contains(pregunta.toLowerCase(Locale.ROOT))) {
                break;
            }
            System.out.println(conversador.responder(pregunta, anterior));
            if (conversador.tieneTema(pregunta)) {
                anterior = pregunta;
            }
        }
    }
}
