package chatlibros;

import java.io.IOException;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.ArrayList;
import java.util.List;
import java.util.concurrent.TimeUnit;

import static chatlibros.EjecutarPruebas.*;

/**
 * Parte de EjecutarPruebas: la terminal (Chat) y la carpeta de datos (Datos). Chat termina el proceso con System.exit,
 * así que se corre como lo correría una persona: en otro proceso de Java, con el mismo classpath, y se mira su código
 * de salida y lo que escribe por la salida normal y por la de errores.
 */
final class PruebasTerminal {
    private PruebasTerminal() {
    }

    /** Lo que dejó un proceso de Chat. */
    private record Salida(int codigo, String salida, String errores) {
    }

    private static Salida correrChat(String entrada, String... argumentos) throws IOException, InterruptedException {
        List<String> orden = new ArrayList<>(List.of(
                Path.of(System.getProperty("java.home"), "bin", "java").toString(),
                "-cp", System.getProperty("java.class.path"), "chatlibros.Chat"));
        orden.addAll(List.of(argumentos));
        ProcessBuilder constructor = new ProcessBuilder(orden).directory(raiz.toFile());
        Path salida = Files.createTempFile("chat-salida", ".txt");
        Path errores = Files.createTempFile("chat-errores", ".txt");
        try {
            Process proceso = constructor.redirectOutput(salida.toFile()).redirectError(errores.toFile()).start();
            proceso.getOutputStream().write(entrada.getBytes(StandardCharsets.UTF_8));
            proceso.getOutputStream().close();
            if (!proceso.waitFor(60, TimeUnit.SECONDS)) {
                proceso.destroyForcibly();
                return new Salida(-1, "", "no terminó en 60 s");
            }
            return new Salida(proceso.exitValue(), Files.readString(salida, StandardCharsets.UTF_8),
                    Files.readString(errores, StandardCharsets.UTF_8));
        } finally {
            Files.deleteIfExists(salida);
            Files.deleteIfExists(errores);
        }
    }

    static void datos() {
        String antes = System.getProperty("chatlibros.datos");
        try {
            System.clearProperty("chatlibros.datos");
            comprobar("Datos.carpeta es «datos/estaticos» desde la carpeta de trabajo", Datos.carpeta().equals(Path.of("datos/estaticos")));
            System.setProperty("chatlibros.datos", "/otra/carpeta");
            comprobar("-Dchatlibros.datos=ruta cambia la carpeta de datos", Datos.carpeta().equals(Path.of("/otra/carpeta")));
        } finally {
            if (antes == null) {
                System.clearProperty("chatlibros.datos");
            } else {
                System.setProperty("chatlibros.datos", antes);
            }
        }
    }

    static void chat() throws Exception {
        Salida ayuda = correrChat("", "--ayuda");
        comprobar("Chat --ayuda dice cómo se usa y termina bien",
                ayuda.codigo() == 0 && ayuda.salida().contains("Uso: java -cp") && !ayuda.errores().contains("Exception"), ayuda.toString());
        Salida dos = correrChat("", "a.txt", "b.txt");
        comprobar("Chat con dos libros se niega, por la salida de errores y con código 1",
                dos.codigo() == 1 && dos.errores().contains("Solo se acepta un libro (llegó también: b.txt)") && dos.salida().isEmpty(), dos.toString());
        Salida opcion = correrChat("", "--ia");
        comprobar("Chat con una opción que no conoce lo dice, con los acentos bien",
                opcion.codigo() == 1 && opcion.errores().contains("Opción desconocida: --ia"), opcion.toString());
        Salida epub = correrChat("", "libro.epub");
        Salida word = correrChat("", "libro.docx");
        comprobar("Chat con un .docx también", word.codigo() == 1 && word.errores().contains("php bin/chat.php"), word.toString());
        Salida pdf = correrChat("", "libro.pdf");
        comprobar("Chat con un .pdf también", pdf.codigo() == 1 && pdf.errores().contains("php bin/chat.php"), pdf.toString());
        comprobar("Chat con un .epub manda a php bin/chat.php",
                epub.codigo() == 1 && epub.errores().contains("php bin/chat.php"), epub.toString());
        Salida carpeta = correrChat("", "datos/estaticos/ejemplos");
        comprobar("Chat con una carpeta manda a php bin/chat.php",
                carpeta.codigo() == 1 && carpeta.errores().contains("php bin/chat.php"), carpeta.toString());
        Salida noExiste = correrChat("", "/no/existe.txt");
        comprobar("Chat con un libro que no existe lo dice",
                noExiste.codigo() == 1 && noExiste.errores().contains("No encuentro el libro: /no/existe.txt"), noExiste.toString());

        Path vacio = Files.createTempFile("chat-vacio", ".txt");
        try {
            Salida sinTexto = correrChat("", vacio.toString());
            comprobar("Chat con un archivo sin texto lo dice",
                    sinTexto.codigo() == 1 && sinTexto.errores().contains("no tiene texto que leer"), sinTexto.toString());
        } finally {
            Files.deleteIfExists(vacio);
        }

        Salida conversacion = correrChat("¿Quién escribió el libro?\nSALIR\n");
        comprobar("Chat sin argumento abre el cuento de muestra, responde y sale con «salir»",
                conversacion.codigo() == 0 && conversacion.salida().contains("«Las horas de Tomás», Elena Varela")
                        && conversacion.salida().contains("Escribe tu pregunta") && conversacion.salida().contains("lo escribió Elena Varela")
                        && !conversacion.errores().contains("Exception"), conversacion.toString());
        Salida enIngles = correrChat("salir\n", "datos/estaticos/ejemplos/muestra-en.txt");
        comprobar("Chat presenta el libro en su idioma, como PHP",
                enIngles.codigo() == 0 && !enIngles.salida().contains("pasajes") && !enIngles.salida().contains("Escribe tu pregunta")
                        && enIngles.salida().contains(Idioma.cargar("en").mensaje("cli.escribe")), enIngles.toString());
        Salida seguida = correrChat("¿Qué decía la carta?\n¿Quién escribió el libro?\n¿Por qué?\nsalir\n");
        comprobar("Chat completa «¿Por qué?» con la última pregunta sobre el contenido",
                seguida.codigo() == 0 && !seguida.salida().contains("No encuentro eso"), seguida.toString());
        Salida sinEntrada = correrChat("");
        comprobar("Chat termina bien cuando se acaba la entrada (Ctrl-D)",
                sinEntrada.codigo() == 0 && sinEntrada.salida().contains("Escribe tu pregunta"), sinEntrada.toString());
    }
}
