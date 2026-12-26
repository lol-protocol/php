"""PhonePattern: finds the phone number of a line, with the OCR digit repairs."""

import re
from typing import Dict, Optional
from .patterns import _L, _NOT_ALNUM_AFTER, _NOT_ALNUM_BEFORE


class PhonePattern:
    """Phone formats, as in the PHP PhonePattern: digit groups, the named exchange of early directories
    ("BUtterfield 8-4521") and, per language, the formats of that language's countries."""

    # Digit groups may be joined by a spaced hyphen ("555 - 123 - 4567"), and the area code may be in parentheses.
    REGEX = (r'\b[A-Za-z]{3,}[ .-]\d[ -]\d{4}\b'
             r'|\b\d{3}(?:[-.\s]|\s[-.]\s)?\d{3}(?:[-.\s]|\s[-.]\s)?\d{4}\b'
             r'|(?<![\d+])\(\d{3}\)\s?\d{3}[-.\s]?\d{4}\b'
             r'|\b\d{10}\b')

    # The looser formats are kept per language because they would read a house number as part of a phone
    # in another language's directory.
    LANGUAGE_FORMATS = {
        # The second one is a named exchange ("Passy 12-34"), only as the whole line or field.
        'fr': [r'(?:\+33[ .]?[1-9]|0[1-9])(?:[ .]?\d{2}){4}',
               r'^(?!(?i:rue|avenue|allée|place|boulevard|cours|square|quai|villa|cité|résidence|appt|appartement|bât|bâtiment|lot|porte|escalier)\b)[A-ZÀ-ÖØ-Þ][^\W\d_]{2,}(?:[ -][A-ZÀ-ÖØ-Þ][^\W\d_]{2,})?[ ]\d{2}-\d{2}$'],
        'de': [r'(?:\+49[ ]?[1-9]\d{1,3}|\(0\d{2,4}\)|0\d{2,4})[ /-]?(?:\d{3,8}|\d{2}(?:[ ]\d{2}){2,3})(?:-\d{1,4})?'],
        'it': [r'(?:\+39[ ]?)?0\d{1,3}[ /-]?\d{4,8}'],
        'pt': [r'(?:\+351[ ]?)?(?:[2-9]\d[ ]\d{3}[ ]\d{4}|[2-9]\d[ ]\d{3}[ ]\d{2}[ ]\d{2}|[2-9]\d{2}[ ]\d{3}[ ]\d{3})'],
        'es': [r'(?:\+34[ ]?)?[6-9]\d[ ]\d{3}(?:[ ]\d{2}){2}',
               r'(?:\(\d{1,3}\)[ ]?|\d{1,3}[ -])\d{3}[ -]\d{3,4}'],
    }
    # Not preceded by a digit or a "+", not followed by a separator and a digit.
    _BEFORE = r'(?<![\d+])'
    _AFTER = r'(?![ ./-]?\d)'
    _cache: Dict[str, 're.Pattern'] = {}

    @classmethod
    def regex_for(cls, language: Optional[str] = None) -> 're.Pattern':
        """The base formats plus those of `language`'s countries (English and unknown languages: the base)."""
        key = language if language in cls.LANGUAGE_FORMATS else ''
        if key not in cls._cache:
            parts = [cls.REGEX] + [cls._BEFORE + '(?:' + f + ')' + cls._AFTER for f in cls.LANGUAGE_FORMATS.get(key, [])]
            cls._cache[key] = re.compile('|'.join(parts))
        return cls._cache[key]

    @classmethod
    def find(cls, line: str, regex: 're.Pattern') -> Optional[str]:
        """The phone in `line`, also when the scan misread a digit as a letter ("555-l23-4567"); None if none."""
        match = regex.search(line)
        if match:
            return match.group()
        repaired = cls.repair_ocr_digits(line)
        match = regex.search(repaired) if repaired != line else None
        return match.group() if match else None

    # The last six are Cyrillic, look-alikes of 0, 1, 3 and 6.
    _MISREAD = str.maketrans('OolIОоІЗзб', '0011001336')
    _OCR_CHEAP_TEST = re.compile(r'\d[ .\-]?[OolIОоІЗзб]|[OolIОоІЗзб][ .\-]?\d')
    _OCR_RUN = re.compile(_NOT_ALNUM_BEFORE + r'[\dOolIОоІЗзб](?:[ .\-]?[\dOolIОоІЗзб])+' + _NOT_ALNUM_AFTER)

    @classmethod
    def repair_ocr_digits(cls, line: str) -> str:
        """"l" or "I" for 1 and "O" or "o" for 0 inside what looks like a phone number ("555-l23-4567" gives
        "555-123-4567"), only in a run with at least 6 real digits and at most 2 such letters, so words ("Oil")
        and exchange names ("BUtterfield 8-4521") are left alone."""
        if not cls._OCR_CHEAP_TEST.search(line):
            return line

        def fix(m):
            digits = len(re.findall(r'[0-9]', m.group()))
            letters = len(re.findall(r'[OolIОоІЗзб]', m.group()))
            return m.group().translate(cls._MISREAD) if 0 < letters <= 2 and digits >= 6 else m.group()
        return cls._OCR_RUN.sub(fix, line)

    @staticmethod
    def name_beside_phone(line: str, phone: str) -> Optional[str]:
        """What a line says besides its phone, when that could be a name: "SMITH, John ........ 555-123-4567"
        gives "SMITH, John". None when nothing is left or what is left has a digit ("555-123-4567 ext. 12")."""
        offset = line.find(phone)
        if offset < 0:
            return None
        rest = (line[:offset] + ' ' + line[offset + len(phone):]).strip(' \t.,:;-–—')
        return rest if re.search(_L, rest) and not re.search(r'[0-9]', rest) else None

    @classmethod
    def is_only_a_phone(cls, text: str, language: Optional[str] = None) -> bool:
        """True when `text`, trimmed, is nothing but a single phone match (so it is not also a street)."""
        trimmed = text.strip()
        match = cls.regex_for(language).search(trimmed) if trimmed else None
        return bool(match) and match.group() == trimmed
