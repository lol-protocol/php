package chatlibros;

import java.io.IOException;
import java.io.InputStream;
import java.nio.file.Files;
import java.nio.file.NoSuchFileException;
import java.nio.file.Path;
import java.util.ArrayList;
import java.util.List;
import java.util.Locale;
import java.util.Map;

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

    /** Port de Libro::armar: un libro con su idioma y, donde falte algo, el valor genérico de ese idioma. */
    static Libro armar(String titulo, String autor, List<Pasaje> pasajes, String codigoDeclarado) {
        Idioma idioma = idiomaDe(pasajes, codigoDeclarado);
        List<Pasaje> conCapitulo = new ArrayList<>(pasajes);
        conCapitulo.replaceAll(p -> p.capitulo().isEmpty() ? new Pasaje(idioma.mensaje("sin-capitulo"), p.texto()) : p);
        return new Libro(
                titulo.isEmpty() ? idioma.mensaje("sin-titulo") : titulo,
                autor.isEmpty() ? idioma.mensaje("sin-autor") : autor,
                conCapitulo,
                idioma.codigo());
    }

    /** El idioma que declara un libro («es», «en-GB»), si hay un perfil de él; si no, el que se detecta por sus primeros pasajes. */
    static Idioma idiomaDe(List<Pasaje> pasajes, String codigoDeclarado) {
        Idioma declarado = Idioma.porCodigo(codigoDeclarado.replaceFirst("[-_].*$", "").toLowerCase(Locale.ROOT));
        return declarado != null ? declarado
                : DetectorDeIdioma.detectar(String.join(" ", pasajes.stream().limit(60).map(Pasaje::texto).toList()));
    }

    /** El nombre de un capítulo; si ya salió, con su número de vez (ver Libro::numerarRepetido). */
    static String numerarRepetido(String capitulo, Map<String, Integer> vistos) {
        int veces = vistos.merge(capitulo, 1, Integer::sum);
        return veces > 1 ? capitulo + " · " + veces : capitulo;
    }

    public static Libro desdeTexto(String texto) {
        return TextoPlano.leer(texto);
    }

    /** @throws IOException si no se puede leer, o si es de un formato que no es texto (un PDF, un Word…) */
    public static Libro desdeArchivo(Path ruta) throws IOException {
        if (Files.isRegularFile(ruta)) {
            try (InputStream archivo = Files.newInputStream(ruta)) {
                String formato = Codificacion.formatoAjeno(archivo.readNBytes(8));
                if (formato != null) {
                    throw new IOException(ruta.getFileName() + " no es un libro en texto: es " + formato + ". Guárdalo como texto (.txt).");
                }
            }
        }
        String texto = Normalizador.leer(ruta);
        if (texto == null) {
            throw new NoSuchFileException(ruta.toString());
        }
        return desdeTexto(texto);
    }
}
