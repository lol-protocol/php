import java.util.*;
import java.util.regex.*;

/**
 * What counts as a street, per language (same rules as the PHP StreetRules): strong (a street word, or a house
 * number first and only words after it) or weak (the house number last, or a dwelling line, which only count
 * once the record's name is read).
 */
final class StreetRules {
    private StreetRules() {
    }

    // BEGIN generated: palabras/calles (de data/palabras.json: no se edita aquí, ver bin/generar-palabras.php)
    static final List<String> SUPPORTED_LANGUAGES = List.of("es", "en", "fr", "pt", "de", "it");
    // Languages that write the house number after the street ("Calle Mayor 12", "Via Roma 10").
    static final Set<String> NUMBER_LAST_LANGUAGES = Set.of("es", "pt", "it", "de");

    private static final Map<String, List<String>> MARKERS = Map.of(
        "es", List.of("calle", "c/", "avenida", "av", "avda", "plaza", "pza", "pasaje", "camino", "ruta", "carrera"),
        "en", List.of("street", "st", "avenue", "ave", "road", "rd", "drive", "dr", "lane", "ln", "boulevard", "blvd", "circle", "cir"),
        "fr", List.of("rue", "avenue", "allée", "place", "boulevard", "bd", "cours", "square"),
        "pt", List.of("rua", "avenida", "av", "praça", "alameda", "estrada", "largo"),
        "de", List.of("ring", "hof"),
        "it", List.of("via", "viale", "corso", "piazza", "largo", "strada")
    );
    // German compounds glue the street type onto the name ("Hauptstraße"), so these match as word endings.
    static final Map<String, List<String>> SUFFIXES = Map.of(
        "de", List.of("straße", "strasse", "allee", "weg", "platz", "str")
    );
    // Street words that are also the usual abbreviation opening a name ("Dr." doctor, "St." saint): they only
    // make a street when the line has a digit or they are not its first word.
    private static final Map<String, List<String>> NAME_ABBREVIATIONS = Map.of(
        "en", List.of("dr", "st")
    );
    // END generated: palabras/calles

    private static final int FLAGS = Pattern.CASE_INSENSITIVE | Pattern.UNICODE_CASE;
    private static final String BEFORE = "(?<![\\p{L}\\d])";
    private static final String AFTER = "(?![\\p{L}\\d])";
    private static final Map<String, Pattern> PATTERNS = new HashMap<>();
    private static final Map<String, Optional<Pattern>> ABBREVIATIONS = new HashMap<>();

    private static String alternation(List<String> words) {
        List<String> quoted = new ArrayList<>();
        words.forEach(w -> quoted.add(Pattern.quote(w)));
        return String.join("|", quoted);
    }

    /** The street words of {@code language} as a regex; the NAME_ABBREVIATIONS are not in it. */
    static synchronized Pattern pattern(String language) {
        Pattern cached = PATTERNS.get(language);
        if (cached == null) {
            if (!MARKERS.containsKey(language)) {
                throw new IllegalArgumentException("Unsupported language for street pattern: " + language
                    + ". Supported languages: " + String.join(", ", SUPPORTED_LANGUAGES));
            }
            List<String> abbreviations = NAME_ABBREVIATIONS.getOrDefault(language, List.of());
            List<String> markers = new ArrayList<>();
            MARKERS.get(language).forEach(m -> {
                if (!abbreviations.contains(m)) {
                    markers.add(m);
                }
            });
            // Not \b: "c/" ends in a slash, and \b only sees a word edge after a letter or digit.
            StringBuilder body = new StringBuilder(BEFORE + "(?:" + alternation(markers) + ")" + AFTER);
            List<String> suffixes = SUFFIXES.getOrDefault(language, List.of());
            if (!suffixes.isEmpty()) {
                body.append("|(?:").append(alternation(suffixes)).append(")\\b");
            }
            cached = Pattern.compile(body.toString(), FLAGS | Pattern.UNICODE_CHARACTER_CLASS);
            PATTERNS.put(language, cached);
        }
        return cached;
    }

    private static synchronized Pattern abbreviationPattern(String language) {
        return ABBREVIATIONS.computeIfAbsent(language, l -> {
            List<String> words = NAME_ABBREVIATIONS.getOrDefault(l, List.of());
            return words.isEmpty()
                ? Optional.<Pattern>empty()
                : Optional.of(Pattern.compile(BEFORE + "(?:" + alternation(words) + ")" + AFTER, FLAGS));
        }).orElse(null);
    }

    /** Whether the line has a street word (a strong street). */
    static boolean hasStreetWord(String line, String language) {
        if (pattern(language).matcher(line).find()) {
            return true;
        }
        Pattern abbreviation = abbreviationPattern(language);
        if (abbreviation == null) {
            return false;
        }
        Matcher m = abbreviation.matcher(line);
        List<Integer> starts = new ArrayList<>();
        while (m.find()) {
            starts.add(m.start());
        }
        if (starts.isEmpty()) {
            return false;
        }
        if (PhonePattern.DIGIT.matcher(line).find()) {
            return true;
        }
        for (int start : starts) {
            String before = line.substring(0, start);
            // Not first, and not inside a bracket either: "John (Dr.)" is a title after a name, not a street.
            if (!before.trim().isEmpty() && !before.endsWith("(") && !before.endsWith("[")) {
                return true;
            }
        }
        return false;
    }

    /** The line, when it is a street with a street word or a house number first; null otherwise. */
    static String strong(String line, String language) {
        if (hasStreetWord(line, language)) {
            return line;
        }
        if (PhonePattern.isOnlyAPhone(line, language)) {
            return null;
        }
        return StreetFallback.numberFirst(line);
    }

    /**
     * An address that only counts once the record's name is read: a street with no street word in a language
     * that writes the house number last ("Los Aromos 123"); a dwelling line in English.
     */
    static String afterName(String line, String language) {
        if ("en".equals(language)) {
            return StreetFallback.dwelling(line);
        }
        return NUMBER_LAST_LANGUAGES.contains(language) ? StreetFallback.numberLast(line) : null;
    }

    private static final Pattern WORD_TAIL = Pattern.compile("[\\p{L}\\p{M}'’.\\-]*$");
    private static final Pattern NON_SPACE = Pattern.compile("\\S+");

    /**
     * Where the street starts in the text before a number-last house number ("GARCÍA Juan Calle Mayor" gives
     * the offset of "Calle"): the first street word after the first two words, which belong to the name. A
     * street word that is a suffix ("Hauptstraße") starts the street at the start of its word. Null if none.
     */
    static Integer streetWordOffset(String text, String language) {
        Matcher m = pattern(language).matcher(text);
        while (m.find()) {
            Matcher tail = WORD_TAIL.matcher(text.substring(0, m.start()));
            int offset = m.start() - (tail.find() ? tail.group().length() : 0);
            int words = 0;
            Matcher w = NON_SPACE.matcher(text.substring(0, offset));
            while (w.find()) {
                words++;
            }
            if (words >= 2) {
                return offset;
            }
        }
        return null;
    }
}


/**
 * What one line of a block says, worked out once: its phone, its street (with or without the record's name
 * already read) and, for a phone line, the name beside the phone.
 */
record LineFacts(String line, String phone, String strongStreet, String afterNameStreet, String nameBesidePhone) {

    static LineFacts of(String line, String language, Pattern phoneRegex) {
        String phone = PhonePattern.find(line, phoneRegex);
        return new LineFacts(
            line, phone,
            StreetRules.strong(line, language),
            StreetRules.afterName(line, language),
            phone == null ? null : PhonePattern.nameBesidePhone(PhonePattern.repairOcrDigits(line), phone));
    }

    /** The street this line gives, depending on whether the record's name has been read. */
    String street(boolean afterName) {
        return strongStreet != null ? strongStreet : (afterName ? afterNameStreet : null);
    }

    /** The name this line can give: a line of text, or what a phone line has beside its phone. */
    String name(boolean afterName) {
        if (street(afterName) != null) {
            return null;
        }
        return phone == null ? line : nameBesidePhone;
    }
}
