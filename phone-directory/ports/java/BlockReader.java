import java.util.*;
import java.util.function.Function;
import java.util.regex.*;

/**
 * Reads a block of lines (between two blank lines) into records, looking at each line once (LineFacts). Same
 * rules as the PHP BlockReader: words the scan cut with a hyphen are put back together; a block can hold several
 * records, a new one starting at a name when a street follows it right away; the street is the first one unless
 * it was weak and a strong one comes later; any other text after the name is a note.
 */
final class BlockReader {
    private BlockReader() {
    }

    /** One record of a block, with the offset of its first line in the block. */
    static final class Record {
        final int offset;
        String name;
        String phone;
        String street;
        final List<String> notes = new ArrayList<>();

        Record(int offset) {
            this.offset = offset;
        }
    }

    static List<Record> read(List<String> lines, Function<String, LineFacts> classify) {
        List<String> joined = new ArrayList<>();
        List<Integer> origin = new ArrayList<>();
        joinHyphenatedWords(lines, joined, origin);
        List<LineFacts> facts = new ArrayList<>();
        joined.forEach(l -> facts.add(classify.apply(l)));

        List<Record> records = new ArrayList<>();
        Record record = new Record(0);
        boolean strongStreet = false;

        for (int i = 0; i < facts.size(); i++) {
            LineFacts line = facts.get(i);
            boolean hasName = record.name != null;

            if (hasName && record.street != null && line.name(true) != null
                    && i + 1 < facts.size() && facts.get(i + 1).street(true) != null) {
                records.add(record);
                record = new Record(origin.get(i));
                strongStreet = false;
                hasName = false;
            }

            if (record.phone == null && line.phone() != null) {
                record.phone = line.phone();
            }

            String street = line.street(hasName);
            if (street != null && (record.street == null || (!strongStreet && line.strongStreet() != null))) {
                record.street = street;
                strongStreet = line.strongStreet() != null;
            }

            String name = line.name(hasName);
            if (!hasName && name != null) {
                record.name = name;
            } else if (hasName && line.phone() == null && street == null) {
                record.notes.add(line.line());
            }
        }

        records.add(record);
        return records;
    }

    private static final Pattern ENDS_WITH_LETTER_AND_HYPHEN = Pattern.compile("\\p{L}-$", Pattern.UNICODE_CHARACTER_CLASS);
    private static final Pattern STARTS_WITH_LETTER = Pattern.compile("^\\p{L}", Pattern.UNICODE_CHARACTER_CLASS);

    /** "WASHING- / TON, George" becomes "WASHINGTON, George" (a name cut at its own hyphen loses it). */
    private static void joinHyphenatedWords(List<String> lines, List<String> joined, List<Integer> origin) {
        for (int i = 0; i < lines.size(); i++) {
            String line = lines.get(i);
            int last = joined.size() - 1;
            if (last >= 0 && ENDS_WITH_LETTER_AND_HYPHEN.matcher(joined.get(last)).find()
                    && STARTS_WITH_LETTER.matcher(line).find()) {
                String previous = joined.get(last);
                joined.set(last, previous.substring(0, previous.length() - 1) + line);
                continue;
            }
            joined.add(line);
            origin.add(i);
        }
    }
}
