import java.util.*;
import java.util.regex.*;

/**
 * Phone formats, as in the PHP PhonePattern: digit groups, the named exchange of early directories
 * ("BUtterfield 8-4521") and, per language, the formats of that language's countries.
 */
final class PhonePattern {
    private PhonePattern() {
    }

    private static final String BASE =
        "\\b[A-Za-z]{3,}[ .-]\\d[ -]\\d{4}\\b|\\b\\d{3}(?:[-.\\s]|\\s[-.]\\s)?\\d{3}(?:[-.\\s]|\\s[-.]\\s)?\\d{4}\\b"
        + "|(?<![\\d+])\\(\\d{3}\\)\\s?\\d{3}[-.\\s]?\\d{4}\\b|\\b\\d{10}\\b";

    // The looser formats are kept per language because they would read a house number as part of a phone
    // in another language's directory.
    private static final Map<String, List<String>> LANGUAGE_FORMATS = Map.of(
        // The second one is a named exchange ("Passy 12-34"), only as the whole line or field.
        "fr", List.of("(?:\\+33[ .]?[1-9]|0[1-9])(?:[ .]?\\d{2}){4}",
                      "^(?!(?i:rue|avenue|allée|place|boulevard|cours|square|quai|villa|cité|résidence|appt|appartement|bât|bâtiment|lot|porte|escalier)\\b)[A-ZÀ-ÖØ-Þ][^\\W\\d_]{2,}(?:[ -][A-ZÀ-ÖØ-Þ][^\\W\\d_]{2,})?[ ]\\d{2}-\\d{2}$"),
        "de", List.of("(?:\\+49[ ]?[1-9]\\d{1,3}|\\(0\\d{2,4}\\)|0\\d{2,4})[ /-]?(?:\\d{3,8}|\\d{2}(?:[ ]\\d{2}){2,3})(?:-\\d{1,4})?"),
        "it", List.of("(?:\\+39[ ]?)?0\\d{1,3}[ /-]?\\d{4,8}"),
        "pt", List.of("(?:\\+351[ ]?)?(?:[2-9]\\d[ ]\\d{3}[ ]\\d{4}|[2-9]\\d[ ]\\d{3}[ ]\\d{2}[ ]\\d{2}|[2-9]\\d{2}[ ]\\d{3}[ ]\\d{3})"),
        "es", List.of("(?:\\+34[ ]?)?[6-9]\\d[ ]\\d{3}(?:[ ]\\d{2}){2}",
                      "(?:\\(\\d{1,3}\\)[ ]?|\\d{1,3}[ -])\\d{3}[ -]\\d{3,4}")
    );
    // Not preceded by a digit or a "+", not followed by a separator and a digit.
    private static final String BEFORE = "(?<![\\d+])";
    private static final String AFTER = "(?![ ./-]?\\d)";
    private static final Map<String, Pattern> CACHE = new HashMap<>();

    /** The base formats plus those of {@code language}'s countries (English and unknown languages: the base). */
    static synchronized Pattern regexFor(String language) {
        String key = language != null && LANGUAGE_FORMATS.containsKey(language) ? language : "";
        return CACHE.computeIfAbsent(key, k -> {
            StringBuilder regex = new StringBuilder(BASE);
            for (String format : LANGUAGE_FORMATS.getOrDefault(k, List.of())) {
                regex.append('|').append(BEFORE).append("(?:").append(format).append(')').append(AFTER);
            }
            return Pattern.compile(regex.toString(), Pattern.UNICODE_CHARACTER_CLASS);
        });
    }

    /** The phone in {@code line}, also when the scan misread a digit as a letter ("555-l23-4567"); null if none. */
    static String find(String line, Pattern regex) {
        Matcher match = regex.matcher(line);
        if (match.find()) {
            return match.group();
        }
        String repaired = repairOcrDigits(line);
        if (repaired.equals(line)) {
            return null;
        }
        match = regex.matcher(repaired);
        return match.find() ? match.group() : null;
    }

    // The last six are Cyrillic, look-alikes of 0, 1, 3 and 6; READ_AS has the digit of each letter.
    private static final String MISREAD = "OolIОоІЗзб";
    private static final String READ_AS = "0011001336";
    private static final Pattern OCR_CHEAP_TEST = Pattern.compile("\\d[ .\\-]?[" + MISREAD + "]|[" + MISREAD + "][ .\\-]?\\d", Pattern.UNICODE_CHARACTER_CLASS);
    private static final Pattern OCR_RUN =
        Pattern.compile("(?<![\\p{L}\\d])[\\d" + MISREAD + "](?:[ .\\-]?[\\d" + MISREAD + "])+(?![\\p{L}\\d])", Pattern.UNICODE_CHARACTER_CLASS);

    /**
     * "l" or "I" for 1 and "O" or "o" for 0 inside what looks like a phone number ("555-l23-4567" gives
     * "555-123-4567"), only in a run with at least 6 real digits and at most 2 such letters, so words ("Oil")
     * and exchange names ("BUtterfield 8-4521") are left alone.
     */
    static String repairOcrDigits(String line) {
        if (!OCR_CHEAP_TEST.matcher(line).find()) {
            return line;
        }
        return OCR_RUN.matcher(line).replaceAll(m -> {
            String run = m.group();
            long digits = run.chars().filter(c -> c >= '0' && c <= '9').count();
            long letters = run.chars().filter(c -> MISREAD.indexOf(c) >= 0).count();
            if (letters == 0 || letters > 2 || digits < 6) {
                return Matcher.quoteReplacement(run);
            }
            for (int i = 0; i < MISREAD.length(); i++) {
                run = run.replace(MISREAD.charAt(i), READ_AS.charAt(i));
            }
            return Matcher.quoteReplacement(run);
        });
    }

    private static final String NAME_TRIM = " \t.,:;-–—";

    /**
     * What a line says besides its phone, when that could be a name: "SMITH, John ........ 555-123-4567" gives
     * "SMITH, John". Null when nothing is left or what is left has a digit ("555-123-4567 ext. 12").
     */
    static String nameBesidePhone(String line, String phone) {
        int offset = line.indexOf(phone);
        if (offset < 0) {
            return null;
        }
        String rest = SingleLineEntrySplitter.trimChars(
            line.substring(0, offset) + " " + line.substring(offset + phone.length()), NAME_TRIM);
        return LETTER.matcher(rest).find() && !DIGIT.matcher(rest).find() ? rest : null;
    }

    static final Pattern LETTER = Pattern.compile("\\p{L}", Pattern.UNICODE_CHARACTER_CLASS);
    static final Pattern DIGIT = Pattern.compile("[0-9]"); // solo ASCII, como PhonePattern.php

    /** True when {@code text}, trimmed, is nothing but a single phone match (so it is not also a street). */
    static boolean isOnlyAPhone(String text, String language) {
        String trimmed = text.trim();
        if (trimmed.isEmpty()) {
            return false;
        }
        Matcher m = regexFor(language).matcher(trimmed);
        return m.find() && m.group().equals(trimmed);
    }
}
