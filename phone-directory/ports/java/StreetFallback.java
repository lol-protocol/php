import java.util.regex.*;

/**
 * A street with no street-type word ("9 Wexford Close", "8 Clos Saint-Éloi"): the whole line is a house number
 * followed only by words. Same three shapes as the PHP StreetFallback.
 */
final class StreetFallback {
    private StreetFallback() {
    }

    private static final String WORD = "\\p{L}[\\p{L}\\p{M}'’.\\-]*";
    private static final int FLAGS = Pattern.CASE_INSENSITIVE | Pattern.UNICODE_CASE;
    private static final Pattern NUMBER_FIRST = Pattern.compile("\\d{1,5}[a-z]?\\s+" + WORD + "(?:\\s+" + WORD + ")*", FLAGS);
    private static final Pattern NUMBER_LAST = Pattern.compile(WORD + "(?:\\s+" + WORD + ")*\\s+\\d{1,5}[a-z]?", FLAGS);
    private static final Pattern DWELLING = Pattern.compile(
        "(?:apt|apartment|unit|flat|suite|ste|bldg|building)\\.?\\s*#?\\d{1,5}[a-z]?"
            + "(?:\\s+[\\p{L}\\d#][\\p{L}\\p{M}\\d'’.\\-#]*)*", FLAGS);

    static String numberFirst(String line) {
        String trimmed = line.trim();
        return NUMBER_FIRST.matcher(trimmed).matches() ? trimmed : null;
    }

    /** "Los Aromos 123", "Travessa do Carmo 5": only words, then the house number. */
    static String numberLast(String line) {
        String trimmed = line.trim();
        return NUMBER_LAST.matcher(trimmed).matches() ? trimmed : null;
    }

    /** "Apt 4 Building 7", "Unit 3", "Flat 2B Rose Court": an English address that opens with the dwelling. */
    static String dwelling(String line) {
        String trimmed = line.trim();
        return DWELLING.matcher(trimmed).matches() ? trimmed : null;
    }
}
