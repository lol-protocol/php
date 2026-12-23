import java.util.regex.Pattern;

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
