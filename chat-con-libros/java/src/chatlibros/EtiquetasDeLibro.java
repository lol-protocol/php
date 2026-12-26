package chatlibros;

import java.util.ArrayList;
import java.util.LinkedHashSet;
import java.util.List;
import java.util.Set;
import java.util.regex.Matcher;
import java.util.regex.Pattern;

/** Port de src/Libros/EtiquetasDeLibro.php: «Título:», «Autor:», «Idioma:» y «Capítulo N», con las palabras de todos los idiomas con perfil. */
final class EtiquetasDeLibro {
    private static final Pattern METADATO = Pattern.compile("^([^:：]{1,30}?)\\s*[:：]\\s*(.*)\\z", Pattern.UNICODE_CHARACTER_CLASS | Pattern.DOTALL);
    private static final Pattern CARACTER_DESPUES_DE_CAPITULO = Pattern.compile("^[\\s\\d:：]$", Pattern.UNICODE_CHARACTER_CLASS);
    private static final Pattern MINUSCULA = Pattern.compile("^\\p{Ll}");

    private static final Pattern NUMERO_Y_TITULO = Pattern.compile("^[^\\s]+ +[^\\s]*[.:,：，] ", Pattern.UNICODE_CHARACTER_CLASS);

    /** Los mismos topes que en PHP: letras del comienzo que se miran, y largos de un encabezado. */
    private static final int LETRAS_DE_ENCABEZADO = 60;
    private static final int LARGO_NORMAL = 120;
    private static final int LARGO_MAXIMO = 400;

    private EtiquetasDeLibro() {
    }

    /** Las etiquetas de todos los perfiles juntas. */
    private record Etiquetas(Set<String> titulo, Set<String> autor, Set<String> idioma, Set<String> capitulo, List<Pattern> regex) {
    }

    private static Etiquetas etiquetas;

    private static synchronized Etiquetas etiquetas() {
        if (etiquetas == null) {
            List<Pattern> regex = new ArrayList<>();
            for (Idioma i : Idioma.todos()) {
                if (i.capituloRegex() != null) {
                    regex.add(Pattern.compile(i.capituloRegex()));
                }
            }
            etiquetas = new Etiquetas(plegadas("titulo"), plegadas("autor"), plegadas("idioma"), plegadas("capitulo"), regex);
        }
        return etiquetas;
    }

    /** Las palabras que cada idioma usa para una etiqueta («título», «title»…), plegadas y sin repetir. */
    private static Set<String> plegadas(String clave) {
        Set<String> palabras = new LinkedHashSet<>();
        for (Idioma i : Idioma.todos()) {
            i.etiquetas(clave).forEach(e -> palabras.add(Plegado.plegar(e)));
        }
        return palabras;
    }

    /** «Título: X» → {"titulo", "X"}; null si la línea no es un metadato. */
    static String[] metadato(String linea) {
        Matcher m = METADATO.matcher(linea);
        if (!m.find()) {
            return null;
        }
        Etiquetas et = etiquetas();
        String etiqueta = Plegado.plegar(m.group(1));
        String clave = et.titulo().contains(etiqueta) ? "titulo"
                : et.autor().contains(etiqueta) ? "autor"
                : et.idioma().contains(etiqueta) ? "idioma" : null;
        return clave == null ? null : new String[] {clave, Lineas.recortar(m.group(2))};
    }

    /** Si la línea abre un capítulo; $enParrafo dice si viene pegada debajo de otra (ver EtiquetasDeLibro::abreCapitulo). */
    static boolean abreCapitulo(String linea, boolean enParrafo) {
        int largo = linea.codePointCount(0, linea.length());
        if (largo > LARGO_MAXIMO || (largo > LARGO_NORMAL && !NUMERO_Y_TITULO.matcher(linea).find())
                || (enParrafo && MINUSCULA.matcher(linea).find())) {
            return false;
        }
        Etiquetas et = etiquetas();
        String plano = Plegado.plegar(linea.substring(0, linea.offsetByCodePoints(0, Math.min(largo, LETRAS_DE_ENCABEZADO))));
        for (String palabra : et.capitulo()) {
            if (plano.startsWith(palabra)) {
                int desde = palabra.length();
                String siguiente = desde >= plano.length() ? "" : new String(Character.toChars(plano.codePointAt(desde)));
                if (siguiente.isEmpty() || CARACTER_DESPUES_DE_CAPITULO.matcher(siguiente).find()) {
                    return true;
                }
            }
        }
        for (Pattern regex : et.regex()) {
            if (regex.matcher(linea).find()) {
                return true;
            }
        }
        return false;
    }
}
