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

    /** Un carácter de varios bytes en UTF-8 válido (con cada byte como un carácter de Latin-1). */
    private static final String UTF8 = "[\\xC2-\\xDF][\\x80-\\xBF]|\\xE0[\\xA0-\\xBF][\\x80-\\xBF]|[\\xE1-\\xEC\\xEE\\xEF][\\x80-\\xBF]{2}|\\xED[\\x80-\\x9F][\\x80-\\xBF]|\\xF0[\\x90-\\xBF][\\x80-\\xBF]{2}|[\\xF1-\\xF3][\\x80-\\xBF]{3}|\\xF4[\\x80-\\x8F][\\x80-\\xBF]{2}";
    private static final Pattern UTF8_O_DANIO = Pattern.compile("(?:" + UTF8 + ")|((?:(?!" + UTF8 + ")[\\x80-\\xFF])+)");
    private static final int SANOS_POR_DANIO = 10;

    private Codificacion() {
    }

    /** Qué formato que no es texto dicen los primeros bytes de un archivo; null si ninguno conocido (ver Codificacion.php). */
    static String formatoAjeno(byte[] inicio) {
        String s = new String(inicio, StandardCharsets.ISO_8859_1);
        return s.startsWith("%PDF-") ? "un PDF"
                : s.startsWith("PK\u0003\u0004") ? "un zip (un Word, o un EPUB sin su extensión)"
                : s.startsWith("\u00D0\u00CF\u0011\u00E0") ? "un documento antiguo de Office"
                : s.startsWith("{\\rtf") ? "un RTF" : null;
    }

    /** El texto de unos bytes que no son UTF-8, UTF-8 con algo dañado, o en la codificación que diga detectar(). */
    static String leer(byte[] bytes) {
        String reparado = repararUtf8(bytes);
        if (reparado != null) {
            return reparado;
        }
        Charset charset = detectar(bytes);
        String texto = new String(bytes, charset);
        // La raya japonesa es U+2015 en PHP y en Shift_JIS; en EUC-JP, Java la lee como U+2014.
        return charset.name().equals("EUC-JP") ? texto.replace('\u2014', '\u2015') : texto;
    }

    /** Un texto en UTF-8 con unos pocos bytes dañados, con «\uFFFD» en su lugar; null si no parece UTF-8. */
    private static String repararUtf8(byte[] bytes) {
        Matcher m = UTF8_O_DANIO.matcher(new String(bytes, StandardCharsets.ISO_8859_1));
        StringBuilder reparado = new StringBuilder();
        long sanos = 0;
        long danios = 0;
        while (m.find()) {
            boolean danio = m.group(1) != null;
            m.appendReplacement(reparado, danio ? "\u00EF\u00BF\u00BD" : "$0");
            sanos += danio ? 0 : 1;
            danios += danio ? 1 : 0;
        }
        m.appendTail(reparado);
        return sanos >= danios * SANOS_POR_DANIO ? new String(reparado.toString().getBytes(StandardCharsets.ISO_8859_1), StandardCharsets.UTF_8) : null;
    }

    /** UTF_16LE o UTF_16BE si el texto está en UTF-16 sin su marca inicial; null si no (ver Codificacion::utf16SinMarca). */
    static Charset utf16SinMarca(byte[] bytes) {
        int largo = Math.min(bytes.length, 4000);
        int[] nulos = new int[2];
        for (int i = 0; i < largo; i++) {
            nulos[i % 2] += bytes[i] == 0 ? 1 : 0;
        }
        int mas = Math.max(nulos[0], nulos[1]);
        if (mas == 0 || mas * 40 < largo || Math.min(nulos[0], nulos[1]) * 10 > mas) {
            return null;
        }
        return nulos[1] > nulos[0] ? StandardCharsets.UTF_16LE : StandardCharsets.UTF_16BE;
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
