"""StreetFallback and StreetRules: street words by language (the word lists are generated from data/palabras.json)."""

import re
from typing import Dict, Optional
from .patterns import _L, _M, _NOT_ALNUM_AFTER, _NOT_ALNUM_BEFORE, _WORD
from .phone_pattern import PhonePattern


class StreetFallback:
    """A street with no street-type word ("9 Wexford Close", "8 Clos Saint-Éloi"): the whole line is a house
    number followed only by words. Same three shapes as the PHP StreetFallback."""

    _NUMBER_FIRST = re.compile(rf"\d{{1,5}}[a-z]?\s+{_WORD}(?:\s+{_WORD})*", re.IGNORECASE)
    _NUMBER_LAST = re.compile(rf"{_WORD}(?:\s+{_WORD})*\s+\d{{1,5}}[a-z]?", re.IGNORECASE)
    _DWELLING = re.compile(r"(?:apt|apartment|unit|flat|suite|ste|bldg|building)\.?\s*#?\d{1,5}[a-z]?"
                           rf"(?:\s+(?:{_L}|\d|#)(?:{_L}|{_M}|\d|['’.\-#])*)*", re.IGNORECASE)

    @classmethod
    def number_first(cls, line: str) -> Optional[str]:
        trimmed = line.strip()
        return trimmed if cls._NUMBER_FIRST.fullmatch(trimmed) else None

    @classmethod
    def number_last(cls, line: str) -> Optional[str]:
        """"Los Aromos 123", "Travessa do Carmo 5": only words, then the house number. Also the shape of
        "Restaurante Siglo 21", so callers only ask once the record's name has been read."""
        trimmed = line.strip()
        return trimmed if cls._NUMBER_LAST.fullmatch(trimmed) else None

    @classmethod
    def dwelling(cls, line: str) -> Optional[str]:
        """"Apt 4 Building 7", "Unit 3", "Flat 2B Rose Court": an English address that opens with the dwelling."""
        trimmed = line.strip()
        return trimmed if cls._DWELLING.fullmatch(trimmed) else None


class StreetRules:
    """What counts as a street, per language (same rules as the PHP StreetRules): strong (a street word, or a
    house number first and only words after it) or weak (the house number last, or a dwelling line, which
    only count once the record's name is read)."""

    # BEGIN generated: palabras/calles (de data/palabras.json: no se edita aquí, ver bin/generar-palabras.php)
    SUPPORTED_LANGUAGES = ['es', 'en', 'fr', 'pt', 'de', 'it']
    # Languages whose addresses put the house number after the street name ("Calle Mayor 12", "Via Roma 10").
    NUMBER_LAST_LANGUAGES = ('es', 'pt', 'it', 'de')

    MARKERS = {
        'es': ['calle', 'c/', 'avenida', 'av', 'avda', 'plaza', 'pza', 'pasaje', 'camino', 'ruta', 'carrera'],
        'en': ['street', 'st', 'avenue', 'ave', 'road', 'rd', 'drive', 'dr', 'lane', 'ln', 'boulevard', 'blvd', 'circle', 'cir'],
        'fr': ['rue', 'avenue', 'allée', 'place', 'boulevard', 'bd', 'cours', 'square'],
        'pt': ['rua', 'avenida', 'av', 'praça', 'alameda', 'estrada', 'largo'],
        'de': ['ring', 'hof'],
        'it': ['via', 'viale', 'corso', 'piazza', 'largo', 'strada'],
    }
    # German compounds glue the street type onto the name ("Hauptstraße"), so these match as word endings.
    SUFFIXES = {
        'de': ['straße', 'strasse', 'allee', 'weg', 'platz', 'str'],
    }
    # Street words that are also the usual abbreviation opening a name ("Dr." doctor, "St." saint): they only
    # make a street when the line has a digit or they are not its first word.
    NAME_ABBREVIATIONS = {
        'en': ['dr', 'st'],
    }
    # END generated: palabras/calles

    _patterns: Dict[str, 're.Pattern'] = {}
    _abbreviations: Dict[str, Optional['re.Pattern']] = {}

    @classmethod
    def pattern(cls, language: str) -> 're.Pattern':
        """The street words of `language` as a regex; the NAME_ABBREVIATIONS are not in it."""
        if language not in cls._patterns:
            if language not in cls.MARKERS:
                raise ValueError(f"Unsupported language for street pattern: {language}. "
                                 f"Supported languages: {', '.join(cls.SUPPORTED_LANGUAGES)}")
            markers = [m for m in cls.MARKERS[language] if m not in cls.NAME_ABBREVIATIONS.get(language, [])]
            # Not \b: "c/" ends in a slash, and \b only sees a word edge after a letter or digit.
            body = _NOT_ALNUM_BEFORE + '(?:' + '|'.join(re.escape(m) for m in markers) + ')' + _NOT_ALNUM_AFTER
            suffixes = [re.escape(s) for s in cls.SUFFIXES.get(language, [])]
            if suffixes:
                body += '|(?:' + '|'.join(suffixes) + r')\b'
            cls._patterns[language] = re.compile(body, re.IGNORECASE)
        return cls._patterns[language]

    @classmethod
    def _abbreviation_pattern(cls, language: str) -> Optional['re.Pattern']:
        if language not in cls._abbreviations:
            words = cls.NAME_ABBREVIATIONS.get(language, [])
            cls._abbreviations[language] = re.compile(
                _NOT_ALNUM_BEFORE + '(?:' + '|'.join(re.escape(w) for w in words) + ')' + _NOT_ALNUM_AFTER,
                re.IGNORECASE) if words else None
        return cls._abbreviations[language]

    @classmethod
    def has_street_word(cls, line: str, language: str) -> bool:
        """Whether the line has a street word (a strong street)."""
        if cls.pattern(language).search(line):
            return True
        abbreviation = cls._abbreviation_pattern(language)
        matches = list(abbreviation.finditer(line)) if abbreviation else []
        if not matches:
            return False
        if re.search(r'\d', line):
            return True
        # Not first, and not inside a bracket either: "John (Dr.)" is a title after a name, not a street.
        return any(line[:m.start()].strip() != '' and not re.search(r'[(\[]$', line[:m.start()]) for m in matches)

    @classmethod
    def strong(cls, line: str, language: str) -> Optional[str]:
        """The line, when it is a street with a street word or a house number first; None otherwise."""
        if cls.has_street_word(line, language):
            return line
        if PhonePattern.is_only_a_phone(line, language):
            return None
        return StreetFallback.number_first(line)

    @classmethod
    def after_name(cls, line: str, language: str) -> Optional[str]:
        """An address that only counts once the record's name is read: a street with no street word in a
        language that writes the house number last ("Los Aromos 123"); a dwelling line in English."""
        if language == 'en':
            return StreetFallback.dwelling(line)
        return StreetFallback.number_last(line) if language in cls.NUMBER_LAST_LANGUAGES else None

    @classmethod
    def street_word_offset(cls, text: str, language: str) -> Optional[int]:
        """Where the street starts in the text before a number-last house number ("GARCÍA Juan Calle Mayor"
        gives the offset of "Calle"): the first street word after the first two words, which belong to the
        name. A street word that is a suffix ("Hauptstraße") starts the street at the start of its word."""
        for match in cls.pattern(language).finditer(text):
            before = text[:match.start()]
            word_start = re.search(rf"(?:{_L}|{_M}|['’.\-])*$", before)
            offset = match.start() - len(word_start.group())
            if len(re.findall(r'\S+', text[:offset])) >= 2:
                return offset
        return None
