import java.util.regex.*;

/**
 * A street with no street-type word ("9 Wexford Close", "8 Clos Saint-Éloi"): the whole line is a house number
 * followed only by words. Same three shapes as the PHP StreetFallback.
 */
final class StreetFallback {
    private StreetFallback() {
    }

    private static final String WORD = "\\p{L}[\\p{L}\\p{M}'’.\\-]*";
    private static final int FLAGS =
        Pattern.CASE_INSENSITIVE | Pattern.UNICODE_CASE | Pattern.UNICODE_CHARACTER_CLASS;
    private static final Pattern NUMBER_FIRST = Pattern.compile("\\d{1,5}[a-z]?\\s+" + WORD + "(?:\\s+" + WORD + ")*", FLAGS);
    private static final Pattern NUMBER_LAST = Pattern.compile(WORD + "(?:\\s+" + WORD + ")*\\s+\\d{1,5}[a-z]?", FLAGS);
    private static final Pattern DWELLING = Pattern.compile(
        "(?:apt|apartment|unit|flat|suite|ste|bldg|building)\\.?\\s*#?\\d{1,5}[a-z]?"
            + "(?:\\s+[\\p{L}\\d#][\\p{L}\\p{M}\\d'’.\\-#]*)*", FLAGS);

    // Rural mail ("RR 2", "R.F.D. 3, Box 14", "General Delivery") and "R." (rua) with a house number: as in PHP.
    private static final Pattern RURAL = Pattern.compile(
        "(?:r\\.?\\s?r\\.?|r\\.?\\s?f\\.?\\s?d\\.?|rural\\s+route)\\s*#?\\d{1,3}(?:,?\\s+box\\s+\\d{1,5}[a-z]?)?"
            + "|general\\s+delivery", FLAGS);
    private static final Pattern RUA = Pattern.compile(
        "r\\.\\s+" + WORD + "(?:\\s+" + WORD + ")*,?\\s+\\d{1,5}[a-z]?(?:\\s*(?:,|[-–]\\s).*)?", FLAGS);

    /** A whole line that is an address in {@code language} by its own shape, though it has no street word. */
    static String wholeAddress(String line, String language) {
        return switch (language) {
            case "en" -> matching(RURAL, line);
            case "pt" -> matching(RUA, line);
            default -> null;
        };
    }

    static String numberFirst(String line) {
        return matching(NUMBER_FIRST, line);
    }

    /** "Los Aromos 123", "Travessa do Carmo 5": only words, then the house number. */
    static String numberLast(String line) {
        return matching(NUMBER_LAST, line);
    }

    /** "Apt 4 Building 7", "Unit 3", "Flat 2B Rose Court": an English address that opens with the dwelling. */
    static String dwelling(String line) {
        return matching(DWELLING, line);
    }

    private static String matching(Pattern shape, String line) {
        String trimmed = line.trim();
        return shape.matcher(trimmed).matches() ? trimmed : null;
    }
}
