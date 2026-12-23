package chatlibros;

import java.io.IOException;
import java.nio.file.NoSuchFileException;
import java.nio.file.Path;
import java.util.List;

/**
 * Port de src/Libros/Libro.php: un libro en texto plano, dividido en pasajes con su capítulo y con el idioma en que está
 * escrito (el que dice «Idioma: fr», o el que se detecta por el texto). Entiende «Título:», «Autor:» y «Capítulo»
 * en el idioma de cualquier perfil.
 */
public record Libro(String titulo, String autor, List<Pasaje> pasajes, String idioma) {
    public Libro {
        pasajes = List.copyOf(pasajes);
    }

    /** El perfil del idioma del libro. */
    public Idioma perfil() {
        return Idioma.cargar(idioma);
    }

    public static Libro desdeTexto(String texto) {
        return TextoPlano.leer(texto);
    }

    public static Libro desdeArchivo(Path ruta) throws IOException {
        String texto = Normalizador.leer(ruta);
        if (texto == null) {
            throw new NoSuchFileException(ruta.toString());
        }
        return desdeTexto(texto);
    }
}
