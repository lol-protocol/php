"""LineFacts, BlockReader and SingleLineEntrySplitter: from lines of text to records."""

import re
from typing import List, Dict, Optional
from dataclasses import dataclass
from .patterns import _L
from .phone_pattern import PhonePattern
from .street_rules import StreetFallback, StreetRules


@dataclass(frozen=True)
class LineFacts:
    """What one line of a block says, worked out once: its phone, its street (with or without the record's
    name already read) and, for a phone line, the name beside the phone."""

    line: str
    phone: Optional[str]
    strong_street: Optional[str]
    after_name_street: Optional[str]
    name_beside_phone: Optional[str]

    @classmethod
    def of(cls, line: str, language: str, phone_regex: 're.Pattern') -> 'LineFacts':
        phone = PhonePattern.find(line, phone_regex)
        return cls(
            line, phone,
            StreetRules.strong(line, language),
            StreetRules.after_name(line, language),
            None if phone is None else PhonePattern.name_beside_phone(PhonePattern.repair_ocr_digits(line), phone))

    def street(self, after_name: bool) -> Optional[str]:
        """The street this line gives, depending on whether the record's name has been read."""
        if self.strong_street is not None:
            return self.strong_street
        return self.after_name_street if after_name else None

    def name(self, after_name: bool) -> Optional[str]:
        """The name this line can give: a line of text, or what a phone line has beside its phone."""
        if self.street(after_name) is not None:
            return None
        return self.line if self.phone is None else self.name_beside_phone


class BlockReader:
    """Reads a block of lines (between two blank lines) into records, looking at each line once (LineFacts).
    Same rules as the PHP BlockReader: words the scan cut with a hyphen are put back together; a block can hold
    several records, a new one starting at a name when a street follows it right away; the street is the first
    one unless it was weak and a strong one comes later; any other text after the name is a note."""

    @classmethod
    def read(cls, lines: List[str], classify) -> List[Dict]:
        lines, origin = cls._join_hyphenated_words(lines)
        facts = [classify(line) for line in lines]

        records: List[Dict] = []
        record = cls._empty_record(0)
        strong_street = False

        for i, line in enumerate(facts):
            has_name = record['name'] is not None

            if (has_name and record['street'] is not None and line.name(True) is not None
                    and i + 1 < len(facts) and facts[i + 1].street(True) is not None):
                records.append(record)
                record = cls._empty_record(origin[i])
                strong_street = False
                has_name = False

            if record['phone'] is None and line.phone is not None:
                record['phone'] = line.phone

            street = line.street(has_name)
            if street is not None and (record['street'] is None or (not strong_street and line.strong_street is not None)):
                record['street'] = street
                strong_street = line.strong_street is not None

            name = line.name(has_name)
            if not has_name and name is not None:
                record['name'] = name
            elif has_name and line.phone is None and street is None:
                record['notes'].append(line.line)

        records.append(record)
        return records

    @staticmethod
    def _empty_record(offset: int) -> Dict:
        return {'offset': offset, 'name': None, 'phone': None, 'street': None, 'notes': []}

    @staticmethod
    def _join_hyphenated_words(lines: List[str]):
        """"WASHING- / TON, George" becomes "WASHINGTON, George" (a name cut at its own hyphen loses it)."""
        joined: List[str] = []
        origin: List[int] = []
        for i, line in enumerate(lines):
            if joined and re.search(rf'{_L}-$', joined[-1]) and re.match(_L, line):
                joined[-1] = joined[-1][:-1] + line
                continue
            joined.append(line)
            origin.append(i)
        return joined, origin


class SingleLineEntrySplitter:
    """Splits a single "NAME ... STREET ... PHONE" line, the layout most historical directories use: by
    delimited fields (commas, dot leaders, tabs, runs of spaces or dashes) or, with none, at the first digit
    once the phone is out. Same strategies as the PHP SingleLineEntrySplitter."""

    LEADER_CHARS = " \t\n\r\0\x0b.,-–—"
    # At least 2 dots for a dot leader (so "Mrs. John" and "St. Louis" do not split) and at least 2 spaces or dashes.
    FIELD_DELIMITER = re.compile(r'\s*[,|;]\s*|(?:\.\s?){2,}|\t+|[ ]{2,}|[-–—]{2,}')

    @classmethod
    def split(cls, line: str, looks_like_street, surname_word_count: int = 1,
              language: Optional[str] = None, street_start=None) -> Optional[Dict]:
        # A line that is all address ("R. do Ouro, 12") is not a whole record, though its comma makes it look like one.
        if StreetFallback.whole_address(line, language or '') is not None:
            return None
        # A phone the scan misread ("555-l23-4567") would otherwise pass for a street starting with a digit.
        line = PhonePattern.repair_ocr_digits(line)
        fields = [f.strip(' \n\r\t\x0b\0') for f in cls.FIELD_DELIMITER.split(line) if f]

        if len(fields) >= 2:
            result = cls._split_by_fields(fields, looks_like_street, language)
            if result is not None:
                return result

        result = cls._split_by_digit_boundary(line, looks_like_street, language, street_start)
        if result is not None:
            result['name'] = cls._assume_surname_first(result['name'], surname_word_count)
        return result

    @staticmethod
    def _assume_surname_first(name: str, surname_word_count: int) -> str:
        """"SMITH John" -> "SMITH, John"; leaves an already-comma'd or too-short name alone."""
        if ',' in name:
            return name
        words = name.split()
        if len(words) <= surname_word_count:
            return name
        return f"{' '.join(words[:surname_word_count])}, {' '.join(words[surname_word_count:])}"

    @classmethod
    def _split_by_fields(cls, fields: List[str], looks_like_street, language: Optional[str]) -> Optional[Dict]:
        phone = next((f for f in fields if PhonePattern.is_only_a_phone(f, language)), None)

        street_index = next((i for i, f in enumerate(fields) if f != phone and looks_like_street(f)), None)
        # No field alone reads as a street by its marker word: the first that at least starts with a digit.
        if street_index is None:
            street_index = next((i for i, f in enumerate(fields) if f != phone and re.match(r'\d', f)), None)

        # A street field is only meaningful with a name field before it in the same record.
        if street_index is None or street_index == 0:
            return None

        name = ', '.join(f for i, f in enumerate(fields) if i < street_index and f != phone)
        street = cls._with_dwelling(fields, street_index, phone, language)

        # A name with no letters is a house number cut off by its comma ("12, rue de la Paix"), not a name.
        if not re.search(_L, name) or re.fullmatch(r'\d+\s*(?:bis|ter|quater)?', name, re.I) or street == '':
            return None

        # A phone at the end of the street field ("Calle Mayor 12 91 234 56 78", after "GARCÍA LÓPEZ, Juan").
        if phone is None:
            m = PhonePattern.regex_for(language).search(street)
            if m and m.end() == len(street) and street[:m.start()].strip() != '':
                phone = m.group()
                street = street[:m.start()].strip()

        # Where the house number comes last, a lone word before the street word ("Juan Calle Mayor 12", after
        # "GARCÍA LÓPEZ,") is the rest of the name.
        if language in StreetRules.NUMBER_LAST_LANGUAGES:
            parts = re.match(r'(' + _L + r'+)\s+(\S.*)$', street, re.S)
            if parts and not looks_like_street(parts.group(1)) and StreetRules.has_street_word(parts.group(2), language):
                name += ', ' + parts.group(1)
                street = parts.group(2)

        # Where the house number comes first, a "street" field that opens with words before its number
        # ("John 12 Oak Street 555-123-4567", after "SMITH,") holds the rest of the name too.
        if language not in StreetRules.NUMBER_LAST_LANGUAGES:
            before = re.match(r'([^\d]*' + _L + r'[^\d]*)\d', street)
            if (before and not looks_like_street(before.group(1))
                    and StreetFallback.whole_address(street, 'en') is None):
                return None
        return {'name': name, 'street': street, 'phone': phone}

    @staticmethod
    def _with_dwelling(fields: List[str], street_index: int, phone: Optional[str], language: Optional[str]) -> str:
        """The street with the English dwelling its own comma or semicolon cut off ("12 Oak St; Apt 3")."""
        street = fields[street_index]
        following = fields[street_index + 1] if street_index + 1 < len(fields) else None
        if (following is None or following == phone or language not in (None, 'en')
                or PhonePattern.regex_for(language).search(street)):
            return street
        joined = f'{street}, {following}'
        is_dwelling = StreetFallback.dwelling(following) is not None
        return joined if is_dwelling or StreetFallback.whole_address(joined, 'en') is not None else street

    @classmethod
    def _split_by_digit_boundary(cls, line: str, looks_like_street, language: Optional[str], street_start) -> Optional[Dict]:
        rest = line
        phone = None

        match = PhonePattern.regex_for(language).search(line)
        if match:
            phone = match.group()
            # A line that opens with the phone ("555-123-4567 ext. 12") is the end of a record, not a whole one.
            if not re.search(_L, line[:match.start()]):
                return None
            rest = line[:match.start()] + line[match.end():]

        tail = re.search(r'\d.*', rest, re.DOTALL)
        if not tail:
            return None

        name = rest[:tail.start()].strip(cls.LEADER_CHARS)
        street = tail.group().strip(cls.LEADER_CHARS)

        cut = street_start(name) if street_start is not None and name != '' else None
        if cut is not None and 0 < cut < len(name):
            street = name[cut:] + ' ' + street
            name = name[:cut].strip(cls.LEADER_CHARS)

        if name == '' or street == '':
            return None

        # With no phone and no recognized street word, a bare "word + number" is too ambiguous to split out.
        if phone is None and not looks_like_street(street):
            return None
        return {'name': name, 'street': street, 'phone': phone}
