package chatlibros;

import java.util.ArrayList;
import java.util.Comparator;
import java.util.List;
import java.util.Map;

/**
 * Port de src/Texto/Raiz.php: raíz muy simple de una palabra, con las reglas del perfil del idioma. Quita el plural y,
 * después, una terminación de la lista si queda una raíz de raiz-minima letras o más. No es un lematizador.
 */
final class Raiz {
    private final List<String[]> plural;
    private final List<String[]> sufijos;
    private final int raizMinima;
    private final boolean dobleConsonante;

    private Raiz(List<String[]> plural, List<String[]> sufijos, int raizMinima, boolean dobleConsonante) {
        this.plural = plural;
        this.sufijos = sufijos;
        this.raizMinima = raizMinima;
        this.dobleConsonante = dobleConsonante;
    }

    static Raiz desdePerfil(Map<String, String> datos, int raizMinima, boolean dobleConsonante) {
        List<String[]> plural = new ArrayList<>();
        for (String par : Idioma.lista(datos.getOrDefault("plural", ""))) {
            int dos = par.indexOf(':');
            plural.add(new String[] {par.substring(0, dos), par.substring(dos + 1)});
        }
        List<String[]> sufijos = new ArrayList<>();
        for (String s : Idioma.lista(datos.getOrDefault("sufijos", ""))) {
            int flecha = s.indexOf('>');
            sufijos.add(flecha >= 0 ? new String[] {s.substring(0, flecha), s.substring(flecha + 1)} : new String[] {s, ""});
        }
        // De la terminación más larga a la más corta (estable: a igual largo, el orden del archivo).
        sufijos.sort(Comparator.comparingInt((String[] a) -> -a[0].codePointCount(0, a[0].length())));
        return new Raiz(plural, sufijos, raizMinima, dobleConsonante);
    }

    /** Raíz muy simple: el plural y una terminación de la lista, si queda una raíz de raiz-minima letras o más. */
    public String de(String palabra) {
        String p = palabra;
        for (String[] par : plural) {
            if (Idioma.largo(p) > Integer.parseInt(par[1]) && p.endsWith(par[0])) {
                p = p.substring(0, p.length() - par[0].length());
                break;
            }
        }
        for (String[] par : sufijos) {
            if (p.endsWith(par[0]) && Idioma.largo(p) - Idioma.largo(par[0]) >= raizMinima) {
                String raiz = p.substring(0, p.length() - par[0].length()) + par[1];
                return dobleConsonante ? sinConsonanteDoble(raiz) : raiz;
            }
        }
        return p;
    }

    /** «stopp» → «stop», pero «ball» y «pass» se quedan como están (ll, ss y zz son normales). */
    private static String sinConsonanteDoble(String raiz) {
        int n = raiz.length();
        if (n >= 2 && raiz.charAt(n - 1) == raiz.charAt(n - 2) && "bcdfghjkmnpqrtvwxy".indexOf(raiz.charAt(n - 1)) >= 0) {
            return raiz.substring(0, n - 1);
        }
        return raiz;
    }
}
