package chatlibros;

import java.nio.charset.Charset;
import java.nio.charset.StandardCharsets;
import java.util.List;
import java.util.regex.Matcher;
import java.util.regex.Pattern;

/**
 * Port de src/Texto/Codificacion.php: adivina en qué codificación está un texto que no es UTF-8. Las de los .txt viejos en
 * ruso, chino y japonés, por las letras que más se repiten en cada uno, o Windows-1252 para los demás idiomas.
 */
final class Codificacion {
    private static final String RUSO = "оеаинтсрвлкм";
    private static final String CHINO = "的一不了是人我有他在這这個个們们來来說说上大中到之也而其子道時时可得以为為你都对對生过過能没沒好天行见見无無何者如此日";
    private static final String JAPONES = "のにはをたがでてとしれさいるなかられもっう";

    /** @param esperado qué parte, en %, de los caracteres que no son ASCII suelen ser corrientes */
    private record Candidata(Charset charset, String corrientes, int esperado) {
    }

    private static final List<Candidata> CANDIDATAS = List.of(
            new Candidata(Charset.forName("windows-1251"), RUSO, 65),
            new Candidata(Charset.forName("KOI8-R"), RUSO, 65),
            new Candidata(Charset.forName("IBM866"), RUSO, 65),
            new Candidata(Charset.forName("GB18030"), CHINO, 25),
            new Candidata(Charset.forName("x-windows-950"), CHINO, 25),
            new Candidata(Charset.forName("windows-31j"), JAPONES, 40),
            new Candidata(Charset.forName("EUC-JP"), JAPONES, 40));

    private static final int MUESTRA = 200000;
    private static final double MINIMO = 0.5;
    private static final Pattern CORRIDA = Pattern.compile("[\\x80-\\xFF]{3,}");

    private Codificacion() {
    }

    /** El texto de unos bytes que no son UTF-8, en la codificación que diga detectar(). */
    static String leer(byte[] bytes) {
        Charset charset = detectar(bytes);
        String texto = new String(bytes, charset);
        // La raya japonesa es U+2015 en PHP y en Shift_JIS; en EUC-JP, Java la lee como U+2014.
        return charset.name().equals("EUC-JP") ? texto.replace('\u2014', '\u2015') : texto;
    }

    static Charset detectar(byte[] bytes) {
        int largo = Math.min(bytes.length, MUESTRA);
        String muestra = new String(bytes, 0, largo, StandardCharsets.ISO_8859_1);
        long altos = muestra.chars().filter(c -> c > 0x7F).count();
        long seguidos = 0;
        for (Matcher m = CORRIDA.matcher(muestra); m.find();) {
            seguidos += m.end() - m.start();
        }
        Charset elegida = Charset.forName("windows-1252");
        if (seguidos * 2 <= altos) {
            return elegida;
        }
        double mejor = MINIMO;
        for (Candidata c : CANDIDATAS) {
            String texto = new String(bytes, 0, largo, c.charset());
            long total = texto.codePoints().filter(p -> p > 0x7F).count();
            long corrientes = texto.codePoints().filter(p -> p > 0x7F && c.corrientes().indexOf(p) >= 0).count();
            double puntaje = total == 0 ? 0.0 : corrientes * 100 / (double) (total * c.esperado());
            if (puntaje > mejor) {
                elegida = c.charset();
                mejor = puntaje;
            }
        }
        return elegida;
    }
}
