import java.util.*;
import java.util.function.Function;
import java.util.function.Predicate;
import java.util.regex.*;

/**
 * Splits a single "NAME ... STREET ... PHONE" line, the layout most historical directories use: by delimited
 * fields (commas, dot leaders, tabs, runs of spaces or dashes) or, with none, at the first digit once the phone
 * is out. Same strategies as the PHP SingleLineEntrySplitter.
 */
final class SingleLineEntrySplitter {
    private SingleLineEntrySplitter() {
    }

    /** name, street and phone (null) of one record. */
    record Split(String name, String street, String phone) {
    }

    private static final String LEADER_CHARS = " \t\n\r\0\u000b.,-–—";
    private static final String TRIM_CHARS = " \n\r\t\u000b\0";
    // At least 2 dots for a dot leader (so "Mrs. John" and "St. Louis" do not split) and at least 2 spaces or dashes.
    private static final Pattern FIELD_DELIMITER = Pattern.compile("\\s*[,|;]\\s*|(?:\\.\\s?){2,}|\\t+|[ ]{2,}|[-–—]{2,}", Pattern.UNICODE_CHARACTER_CLASS);
    private static final Pattern STARTS_WITH_DIGIT = Pattern.compile("^\\d", Pattern.UNICODE_CHARACTER_CLASS);
    private static final Pattern FROM_FIRST_DIGIT = Pattern.compile("\\d.*", Pattern.DOTALL | Pattern.UNICODE_CHARACTER_CLASS);

    static String trimChars(String text, String chars) {
        int start = 0;
        int end = text.length();
        while (start < end && chars.indexOf(text.charAt(start)) >= 0) {
            start++;
        }
        while (end > start && chars.indexOf(text.charAt(end - 1)) >= 0) {
            end--;
        }
        return text.substring(start, end);
    }

    static Split split(String line, Predicate<String> looksLikeStreet, int surnameWordCount,
                       String language, Function<String, Integer> streetStart) {
        // A line that is all address ("R. do Ouro, 12") is not a whole record, though its comma makes it look like one.
        if (language != null && StreetFallback.wholeAddress(line, language) != null) {
            return null;
        }
        // A phone the scan misread ("555-l23-4567") would otherwise pass for a street starting with a digit.
        line = PhonePattern.repairOcrDigits(line);
        List<String> fields = new ArrayList<>();
        for (String field : FIELD_DELIMITER.split(line)) {
            if (!field.isEmpty()) {
                fields.add(trimChars(field, TRIM_CHARS));
            }
        }

        if (fields.size() >= 2) {
            Split result = splitByFields(fields, looksLikeStreet, language);
            if (result != null) {
                return result;
            }
        }

        Split result = splitByDigitBoundary(line, looksLikeStreet, language, streetStart);
        return result == null ? null
            : new Split(assumeSurnameFirst(result.name(), surnameWordCount), result.street(), result.phone());
    }

    /** "SMITH John" -> "SMITH, John"; leaves an already-comma'd or too-short name alone. */
    private static String assumeSurnameFirst(String name, int surnameWordCount) {
        if (name.contains(",")) {
            return name;
        }
        String[] words = name.trim().split("\\s+");
        if (words.length <= surnameWordCount) {
            return name;
        }
        return String.join(" ", Arrays.copyOfRange(words, 0, surnameWordCount)) + ", "
            + String.join(" ", Arrays.copyOfRange(words, surnameWordCount, words.length));
    }

    private static Split splitByFields(List<String> fields, Predicate<String> looksLikeStreet, String language) {
        String phone = null;
        for (String field : fields) {
            if (PhonePattern.isOnlyAPhone(field, language)) {
                phone = field;
                break;
            }
        }

        int streetIndex = firstField(fields, phone, looksLikeStreet);
        // No field alone reads as a street by its marker word: the first that at least starts with a digit.
        if (streetIndex < 0) {
            streetIndex = firstField(fields, phone, field -> STARTS_WITH_DIGIT.matcher(field).find());
        }

        // A street field is only meaningful with a name field before it in the same record.
        if (streetIndex <= 0) {
            return null;
        }

        List<String> nameFields = new ArrayList<>();
        for (int i = 0; i < streetIndex; i++) {
            if (!fields.get(i).equals(phone)) {
                nameFields.add(fields.get(i));
            }
        }
        String name = String.join(", ", nameFields);
        String street = withDwelling(fields, streetIndex, phone, language);

        // A name with no letters is a house number cut off by its comma ("12, rue de la Paix"), not a name.
        if (!PhonePattern.LETTER.matcher(name).find()
            || Pattern.compile("(?i)\\d+\\s*(?:bis|ter|quater)?", Pattern.UNICODE_CHARACTER_CLASS).matcher(name).matches() || street.isEmpty()) {
            return null;
        }

        // A phone at the end of the street field ("Calle Mayor 12 91 234 56 78", after "GARCÍA LÓPEZ, Juan").
        if (phone == null) {
            Matcher m = PhonePattern.regexFor(language).matcher(street);
            if (m.find() && m.end() == street.length() && !street.substring(0, m.start()).trim().isEmpty()) {
                phone = m.group();
                street = street.substring(0, m.start()).trim();
            }
        }

        // Where the house number comes last, a lone word before the street word ("Juan Calle Mayor 12", after
        // "GARCÍA LÓPEZ,") is the rest of the name.
        if (language != null && StreetRules.NUMBER_LAST_LANGUAGES.contains(language)) {
            Matcher parts = Pattern.compile("^(\\p{L}+)\\s+(\\S.*)$", Pattern.DOTALL | Pattern.UNICODE_CHARACTER_CLASS).matcher(street);
            if (parts.find() && !looksLikeStreet.test(parts.group(1)) && StreetRules.hasStreetWord(parts.group(2), language)) {
                name += ", " + parts.group(1);
                street = parts.group(2);
            }
        }

        // Where the house number comes first, a "street" field that opens with words before its number
        // ("John 12 Oak Street 555-123-4567", after "SMITH,") holds the rest of the name too.
        if (language == null || !StreetRules.NUMBER_LAST_LANGUAGES.contains(language)) {
            Matcher before = Pattern.compile("^([^\\d]*\\p{L}[^\\d]*)\\d", Pattern.UNICODE_CHARACTER_CLASS).matcher(street);
            if (before.find() && !looksLikeStreet.test(before.group(1)) && StreetFallback.wholeAddress(street, "en") == null) {
                return null;
            }
        }
        return new Split(name, street, phone);
    }

    /** The street with the English dwelling its own comma or semicolon cut off ("12 Oak St; Apt 3"). */
    private static String withDwelling(List<String> fields, int streetIndex, String phone, String language) {
        String street = fields.get(streetIndex);
        String next = streetIndex + 1 < fields.size() ? fields.get(streetIndex + 1) : null;
        if (next == null || next.equals(phone) || language != null && !language.equals("en")
            || PhonePattern.regexFor(language).matcher(street).find()) {
            return street;
        }
        String joined = street + ", " + next;
        return StreetFallback.dwelling(next) != null || StreetFallback.wholeAddress(joined, "en") != null ? joined : street;
    }

    /** The position of the first field, other than the phone, that meets the condition; -1 if none does. */
    private static int firstField(List<String> fields, String phone, Predicate<String> condition) {
        for (int i = 0; i < fields.size(); i++) {
            if (!fields.get(i).equals(phone) && condition.test(fields.get(i))) {
                return i;
            }
        }
        return -1;
    }

    private static Split splitByDigitBoundary(String line, Predicate<String> looksLikeStreet, String language,
                                              Function<String, Integer> streetStart) {
        String rest = line;
        String phone = null;

        Matcher match = PhonePattern.regexFor(language).matcher(line);
        if (match.find()) {
            phone = match.group();
            // A line that opens with the phone ("555-123-4567 ext. 12") is the end of a record, not a whole one.
            if (!PhonePattern.LETTER.matcher(line.substring(0, match.start())).find()) {
                return null;
            }
            rest = line.substring(0, match.start()) + line.substring(match.end());
        }

        Matcher tail = FROM_FIRST_DIGIT.matcher(rest);
        if (!tail.find()) {
            return null;
        }

        String name = trimChars(rest.substring(0, tail.start()), LEADER_CHARS);
        String street = trimChars(tail.group(), LEADER_CHARS);

        Integer cut = streetStart != null && !name.isEmpty() ? streetStart.apply(name) : null;
        if (cut != null && cut > 0 && cut < name.length()) {
            street = name.substring(cut) + " " + street;
            name = trimChars(name.substring(0, cut), LEADER_CHARS);
        }

        if (name.isEmpty() || street.isEmpty()) {
            return null;
        }

        // With no phone and no recognized street word, a bare "word + number" is too ambiguous to split out.
        if (phone == null && !looksLikeStreet.test(street)) {
            return null;
        }
        return new Split(name, street, phone);
    }
}
