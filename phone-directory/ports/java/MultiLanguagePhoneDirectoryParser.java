import java.time.LocalDateTime;
import java.util.*;
import java.util.function.Function;
import java.util.regex.*;

/**
 * Multi-language phone directory parser (same parsing as the PHP MultiLanguagePhoneDirectoryParser: one-line
 * entries, blocks of lines, businesses and persons).
 */
class MultiLanguagePhoneDirectoryParser {

    // Only vocabulary distinctive enough to override English, the baseline language; words that are also
    // English ("plaza", "avenue", "via") would otherwise misdetect an English directory.
    // BEGIN generated: palabras/deteccion (de data/palabras.json: no se edita aquí, ver bin/generar-palabras.php)
    private static final Map<String, List<String>> DETECTION_MARKERS = Map.of(
        "es", List.of("calle", "avenida", "pasaje", "camino", "ruta", "carrera"),
        "fr", List.of("rue", "allée", "cours"),
        "pt", List.of("rua", "avenida", "praça", "alameda", "estrada", "largo"),
        "de", List.of(), // no words of its own: detected by the street suffixes only
        "it", List.of("viale", "corso", "piazza", "largo", "strada")
    );
    // END generated: palabras/deteccion

    // Fixed order so ties resolve the same way on every run (Map.of has no defined iteration order).
    private static final List<String> DETECTION_ORDER = List.of("es", "fr", "pt", "de", "it");

    // Words that name a kind of business, or a family firm ("Smith & Sons", "Hnos."), and that almost nobody has
    // for a surname. A word many people carry as a surname (Baker, Miller, Bank...) does not belong here.
    // BEGIN generated: palabras/empresas (de data/palabras.json: no se edita aquí, ver bin/generar-palabras.php)
    private static final Map<String, List<String>> ENTITY_TYPE_MARKERS = Map.of(
        "es", List.of("spa", "srl", "sl", "sa", "ltda", "inc", "comercial", "empresa", "negocio", "tienda", "restaurante", "hotel", "banco", "farmacia", "hospital", "hnos", "hermanos", "hijos", "sucesores", "taller", "ferretería", "clínica", "panadería", "carnicería", "librería", "zapatería"),
        "en", List.of("corp", "inc", "ltd", "llc", "company", "store", "shop", "restaurant", "hotel", "bank", "pharmacy", "hospital", "sons", "bros", "associates", "enterprises", "industries", "services", "plumbing", "garage", "bakery", "hardware", "clinic", "pub", "motel"),
        "fr", List.of("sarl", "sas", "eirl", "eurl", "magasin", "restaurant", "hôtel", "banque", "pharmacie", "hôpital", "frères", "boulangerie", "boucherie", "garage", "clinique", "quincaillerie", "cabinet"),
        "pt", List.of("ltda", "lda", "eireli", "empresa", "comercial", "loja", "padaria", "restaurante", "hotel", "banco", "farmácia", "hospital", "irmãos", "filhos", "oficina", "clínica", "mercearia", "ferragens", "sapataria"),
        "de", List.of("gmbh", "ag", "kg", "ohg", "apotheke", "bäckerei", "gasthaus", "restaurant", "hotel", "bank", "krankenhaus", "gebrüder", "söhne", "werkstatt", "metzgerei", "tischlerei", "klinik"),
        "it", List.of("srl", "spa", "snc", "sas", "negozio", "panificio", "trattoria", "ristorante", "albergo", "hotel", "banca", "farmacia", "ospedale", "fratelli", "figli", "officina", "macelleria", "ferramenta", "pasticceria", "pizzeria", "clinica")
    );
    // END generated: palabras/empresas

    private static final Pattern SEPARATOR = Pattern.compile("^(?:[-=_*]\\s*){2,}$", Pattern.UNICODE_CHARACTER_CLASS);
    private static final Pattern GIVEN_NAME = Pattern.compile("^\\p{L}[\\p{L}'. -]*$", Pattern.UNICODE_CHARACTER_CLASS);
    private static final Map<String, Pattern> ENTITY_PATTERNS = new HashMap<>();

    private final String countryCode;
    private final List<Map<String, Object>> entries;
    private final List<Map<String, Object>> errors;
    private String detectedLanguage;

    public MultiLanguagePhoneDirectoryParser() {
        this("US");
    }

    public MultiLanguagePhoneDirectoryParser(String countryCode) {
        this.countryCode = countryCode.toUpperCase();
        this.entries = new ArrayList<>();
        this.errors = new ArrayList<>();
        this.detectedLanguage = "en";
    }

    /** Whole-word matcher for $words plus word-ending $suffixes; null when both are empty. */
    private static Pattern wordsPattern(List<String> words, List<String> suffixes) {
        List<String> parts = new ArrayList<>();
        if (!words.isEmpty()) {
            parts.add("\\b(?:" + StreetRules.alternation(words) + ")\\b");
        }
        suffixes.forEach(s -> parts.add(Pattern.quote(s) + "\\b"));
        return parts.isEmpty()
            ? null
            : Pattern.compile(String.join("|", parts),
                Pattern.CASE_INSENSITIVE | Pattern.UNICODE_CASE | Pattern.UNICODE_CHARACTER_CLASS);
    }

    // "Via Roma 10" opens the line and ends with the number, a shape English doesn't use ("12 Via Lane"),
    // so "via" counts as Italian only there.
    private static final Map<String, Pattern> DETECTION_LINES = Map.of(
        "it", Pattern.compile(
            "^[ \\t]*via\\s+\\p{L}[\\p{L}\\p{M}'’.\\-]*(?:\\s+\\p{L}[\\p{L}\\p{M}'’.\\-]*)*,?\\s+\\d{1,5}[a-z]?\\b",
            Pattern.CASE_INSENSITIVE | Pattern.UNICODE_CASE | Pattern.MULTILINE
         | Pattern.UNICODE_CHARACTER_CLASS)
    );

    public String detectLanguage(String content) {
        String best = "en";
        int bestScore = 0;

        for (String lang : DETECTION_ORDER) {
            Pattern p = wordsPattern(DETECTION_MARKERS.get(lang), StreetRules.SUFFIXES.getOrDefault(lang, List.of()));
            if (p == null) {
                continue;
            }
            int score = (int) p.matcher(content).results().count();
            if (DETECTION_LINES.containsKey(lang)) {
                score += (int) DETECTION_LINES.get(lang).matcher(content).results().count();
            }
            if (score > bestScore) {
                best = lang;
                bestScore = score;
            }
        }

        return best;
    }

    // Igual que LineSpaces.php: los separadores de Unicode valen un espacio y la marca BOM no es texto.
    private static final Pattern UNICODE_SPACES = Pattern.compile("[\\x85\\p{Z}]", Pattern.UNICODE_CHARACTER_CLASS);
    private static final Pattern LINE_EDGES = Pattern.compile("^[ \\t\\n\\r\\x00\\x0B]+|[ \\t\\n\\r\\x00\\x0B]+$", Pattern.UNICODE_CHARACTER_CLASS);

    static String trimLine(String line) {
        String plain = UNICODE_SPACES.matcher(line.replace("\uFEFF", "")).replaceAll(" ");
        return LINE_EDGES.matcher(plain).replaceAll("");
    }

    public List<Map<String, Object>> parseContent(String content, String language) {
        if (language == null) {
            language = detectLanguage(content);
        }
        if (!StreetRules.SUPPORTED_LANGUAGES.contains(language)) {
            throw new IllegalArgumentException("Unsupported language: " + language + ". Supported languages: "
                + String.join(", ", StreetRules.SUPPORTED_LANGUAGES));
        }
        detectedLanguage = language;
        entries.clear();
        errors.clear();
        Pattern phoneRegex = PhonePattern.regexFor(language);

        String[] lines = content.split("\n", -1);
        List<String> buffer = new ArrayList<>();
        int bufferStart = 0;
        final String lang = language;
        int surnameCount = PersonName.surnameCount(lang);
        Function<String, Integer> streetStart = StreetRules.NUMBER_LAST_LANGUAGES.contains(lang)
            ? before -> StreetRules.streetWordOffset(before, lang) : null;

        // Line numbers are 1-based positions in the original content, so errors point at the real line.
        for (int i = 0; i < lines.length; i++) {
            String line = trimLine(lines[i]);

            if (line.isEmpty() || SEPARATOR.matcher(line).matches()) {
                processBuffer(buffer, bufferStart, lang, phoneRegex);
                continue;
            }

            // Most historical directories print one full record per line: try that shape first. Only a street
            // word counts as a street there (the number-first fallback would turn "Apt 4 Building 7" into a record).
            SingleLineEntrySplitter.Split single = SingleLineEntrySplitter.split(
                line, street -> StreetRules.hasStreetWord(street, lang), surnameCount, lang, streetStart);
            if (single != null) {
                processBuffer(buffer, bufferStart, lang, phoneRegex);
                finalizeEntry(single.name(), single.phone(), single.street(),
                    businessTypeOfName(single.name(), lang), i + 1, lang);
                continue;
            }

            if (buffer.isEmpty()) {
                bufferStart = i + 1;
            }
            buffer.add(line);
        }

        processBuffer(buffer, bufferStart, lang, phoneRegex);

        return entries;
    }

    /** The records of the lines read since the last blank line or one-line record, if there are any; empties the buffer. */
    private void processBuffer(List<String> lines, int startLine, String language, Pattern phoneRegex) {
        if (lines.isEmpty()) {
            return;
        }
        for (BlockReader.Record record : BlockReader.read(lines, l -> LineFacts.of(l, language, phoneRegex))) {
            // Only the name and the notes can say it is a business: "12 Bank Street" says where someone lives.
            String business = record.name != null ? businessTypeOfName(record.name, language) : null;
            for (String note : record.notes) {
                if (business == null) {
                    business = extractBusinessType(note, language);
                }
            }
            finalizeEntry(record.name, record.phone, record.street, business, startLine + record.offset, language);
        }
        lines.clear();
    }

    private void finalizeEntry(String name, String phone, String street, String type, int startLine, String language) {
        // A name needs a letter (as in the PHP parser).
        if (name == null || name.isEmpty() || !PhonePattern.LETTER.matcher(name).find() || street == null || street.isEmpty()) {
            reject(name, phone, street, startLine, "Missing name or street");
            return;
        }

        try {
            Map<String, Object> entry = new HashMap<>();
            Map<String, Object> location = new GeoLocation(countryCode, street).toMap();
            boolean juridical = (type != null && !type.isEmpty()) || businessTypeOfName(name, language) != null;
            if (juridical) {
                entry.put("type", "juridical");
                entry.put("business_name", name);
                entry.put("business_type", type);
            } else {
                entry.put("type", "natural");
                entry.put("person_name", new PersonName(name, language).toMap());
            }
            entry.put("location", location);
            entry.put("phone", phone);
            entry.put("record_date", LocalDateTime.now().toString());
            entry.put("language", language);
            entries.add(entry);
        } catch (Exception e) {
            reject(name, phone, street, startLine, e.getMessage());
        }
    }

    private void reject(String name, String phone, String street, int line, String reason) {
        Map<String, Object> data = new HashMap<>();
        data.put("name", name);
        data.put("phone", phone);
        data.put("street", street);
        Map<String, Object> error = new HashMap<>();
        error.put("line", line);
        error.put("reason", reason);
        error.put("data", data);
        errors.add(error);
    }

    private static final Pattern DOTTED_INITIAL = Pattern.compile("\\b(\\p{L})\\.(?=\\p{L}\\b)", Pattern.UNICODE_CHARACTER_CLASS);

    private static synchronized String extractBusinessType(String line, String language) {
        List<String> markers = ENTITY_TYPE_MARKERS.getOrDefault(language, List.of());
        if (markers.isEmpty()) {
            return null;
        }
        Pattern pattern = ENTITY_PATTERNS.computeIfAbsent(language, l -> Pattern.compile("\\b(" + StreetRules.alternation(markers) + ")\\b",
            Pattern.CASE_INSENSITIVE | Pattern.UNICODE_CASE | Pattern.UNICODE_CHARACTER_CLASS));
        // "S.L." and "G.m.b.H." are written with their dots: read them as "SL" and "GmbH", the words of the lists.
        line = DOTTED_INITIAL.matcher(line).replaceAll("$1");
        Matcher match = pattern.matcher(line);
        return match.find() ? match.group(1).toLowerCase(Locale.ROOT) : null;
    }

    /**
     * The business word in a name, unless the name is a surname followed by a given name: "BANK, Henry" is a
     * person whose surname happens to be a business word. Only the exact shape "&lt;one word&gt;, &lt;given name&gt;"
     * is spared, with no business word in the given-name part: "BANK OF AMERICA, N.A." stays a business.
     */
    private static String businessTypeOfName(String name, String language) {
        String type = extractBusinessType(name, language);
        if (type == null) {
            return null;
        }
        String[] parts = name.split(",", -1);
        boolean surnameAndGivenName = parts.length == 2
            && parts[0].trim().toLowerCase(Locale.ROOT).equals(type)
            && GIVEN_NAME.matcher(parts[1].trim()).matches()
            && extractBusinessType(parts[1].trim(), language) == null;
        return surnameAndGivenName ? null : type;
    }

    public List<Map<String, Object>> getEntries() {
        return new ArrayList<>(entries);
    }

    public List<Map<String, Object>> getErrors() {
        return new ArrayList<>(errors);
    }

    public String getDetectedLanguage() {
        return detectedLanguage;
    }
}
