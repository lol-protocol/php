"""MultiLanguagePhoneDirectoryParser: detects the language of a directory and parses it (the detection and business words are generated from data/palabras.json)."""

import re
from datetime import datetime
from typing import List, Dict, Optional
from .entities import GeoLocation, PersonName
from .line_reading import BlockReader, LineFacts, SingleLineEntrySplitter
from .patterns import _L, alternation
from .phone_pattern import PhonePattern
from .street_rules import StreetRules


# Igual que LineSpaces.php: los separadores de Unicode valen un espacio y la marca BOM no es texto.
_UNICODE_SPACES = re.compile('[\x85\xa0\u1680\u2000-\u200a\u2028\u2029\u202f\u205f\u3000]')


def trim_line(line: str) -> str:
    return _UNICODE_SPACES.sub(' ', line.replace('\ufeff', '')).strip(' \t\n\r\0\x0b')


class MultiLanguagePhoneDirectoryParser:
    """Parse phone directories in multiple languages (same parsing as the PHP MultiLanguagePhoneDirectoryParser:
    one-line entries, blocks of lines, businesses and persons)."""

    STREET_MARKERS = StreetRules.MARKERS
    STREET_SUFFIXES = StreetRules.SUFFIXES

    # Only vocabulary distinctive enough to override English, the baseline language; words that are also
    # English ("plaza", "avenue", "via") would otherwise misdetect an English directory.
    # BEGIN generated: palabras/deteccion (de data/palabras.json: no se edita aquí, ver bin/generar-palabras.php)
    DETECTION_MARKERS = {
        'es': ['calle', 'avenida', 'pasaje', 'camino', 'ruta', 'carrera'],
        'fr': ['rue', 'allée', 'cours'],
        'pt': ['rua', 'avenida', 'praça', 'alameda', 'estrada', 'largo'],
        'de': [],  # no words of its own: detected by the street suffixes only
        'it': ['viale', 'corso', 'piazza', 'largo', 'strada'],
    }
    # END generated: palabras/deteccion

    # Words that name a kind of business, or a family firm ("Smith & Sons", "Hnos."), and that almost nobody
    # has for a surname. A word many people carry as a surname (Baker, Miller, Bank...) does not belong here.
    # BEGIN generated: palabras/empresas (de data/palabras.json: no se edita aquí, ver bin/generar-palabras.php)
    ENTITY_TYPE_MARKERS = {
        'es': ['spa', 'srl', 'sl', 'sa', 'ltda', 'inc', 'comercial', 'empresa', 'negocio', 'tienda', 'restaurante', 'hotel', 'banco', 'farmacia', 'hospital', 'hnos', 'hermanos', 'hijos', 'sucesores', 'taller', 'ferretería', 'clínica', 'panadería', 'carnicería', 'librería', 'zapatería'],
        'en': ['corp', 'inc', 'ltd', 'llc', 'company', 'store', 'shop', 'restaurant', 'hotel', 'bank', 'pharmacy', 'hospital', 'sons', 'bros', 'associates', 'enterprises', 'industries', 'services', 'plumbing', 'garage', 'bakery', 'hardware', 'clinic', 'pub', 'motel'],
        'fr': ['sarl', 'sas', 'eirl', 'eurl', 'magasin', 'restaurant', 'hôtel', 'banque', 'pharmacie', 'hôpital', 'frères', 'boulangerie', 'boucherie', 'garage', 'clinique', 'quincaillerie', 'cabinet'],
        'pt': ['ltda', 'lda', 'eireli', 'empresa', 'comercial', 'loja', 'padaria', 'restaurante', 'hotel', 'banco', 'farmácia', 'hospital', 'irmãos', 'filhos', 'oficina', 'clínica', 'mercearia', 'ferragens', 'sapataria'],
        'de': ['gmbh', 'ag', 'kg', 'ohg', 'apotheke', 'bäckerei', 'gasthaus', 'restaurant', 'hotel', 'bank', 'krankenhaus', 'gebrüder', 'söhne', 'werkstatt', 'metzgerei', 'tischlerei', 'klinik'],
        'it': ['srl', 'spa', 'snc', 'sas', 'negozio', 'panificio', 'trattoria', 'ristorante', 'albergo', 'hotel', 'banca', 'farmacia', 'ospedale', 'fratelli', 'figli', 'officina', 'macelleria', 'ferramenta', 'pasticceria', 'pizzeria', 'clinica'],
    }
    # END generated: palabras/empresas

    SEPARATOR_PATTERN = re.compile(r'^(?:[-=_*]\s*){2,}$')

    def __init__(self, country_code: str = 'US'):
        self.country_code = country_code.upper()
        self.entries = []
        self.errors = []
        self.detected_language = 'en'

    @staticmethod
    def _words_pattern(words: List[str], suffixes: List[str]) -> Optional['re.Pattern']:
        parts = []
        if words:
            parts.append(rf'\b(?:{alternation(words)})\b')
        parts.extend(re.escape(s) + r'\b' for s in suffixes)
        return re.compile('|'.join(parts), re.IGNORECASE) if parts else None

    # "Via Roma 10" opens the line and ends with the number, a shape English doesn't use ("12 Via Lane"),
    # so "via" counts as Italian only there.
    DETECTION_LINES = {
        'it': re.compile(r"^[ \t]*via\s+[^\W\d_](?:[^\W\d_]|['’.\-])*(?:\s+[^\W\d_](?:[^\W\d_]|['’.\-])*)*,?\s+\d{1,5}[a-z]?\b",
                         re.IGNORECASE | re.MULTILINE),
    }

    def detect_language(self, content: str) -> str:
        """Auto-detect language from whole-word street vocabulary; defaults to English."""
        scores = {'en': 0}
        for lang, words in self.DETECTION_MARKERS.items():
            pattern = self._words_pattern(words, StreetRules.SUFFIXES.get(lang, []))
            scores[lang] = len(pattern.findall(content)) if pattern else 0
            if lang in self.DETECTION_LINES:
                scores[lang] += len(self.DETECTION_LINES[lang].findall(content))

        best = max(scores, key=scores.get)
        return best if scores[best] > 0 else 'en'

    def parse_file(self, filepath: str, language: Optional[str] = None) -> List[Dict]:
        """Parse phone directory file (UTF-8, with or without the byte order mark of Windows editors)."""
        with open(filepath, 'r', encoding='utf-8-sig') as f:
            content = f.read()

        return self.parse_content(content, language)

    def parse_content(self, content: str, language: Optional[str] = None) -> List[Dict]:
        self.entries = []
        self.errors = []

        if language is None:
            language = self.detect_language(content)
        if language not in StreetRules.SUPPORTED_LANGUAGES:
            raise ValueError(f"Unsupported language: {language}. "
                             f"Supported languages: {', '.join(StreetRules.SUPPORTED_LANGUAGES)}")
        self.detected_language = language
        phone_regex = PhonePattern.regex_for(language)

        buffer: List[str] = []
        buffer_start = 0
        surname_count = PersonName.LANGUAGE_SURNAME_COUNT.get(language, 1)
        street_start = ((lambda before: StreetRules.street_word_offset(before, language))
                        if language in StreetRules.NUMBER_LAST_LANGUAGES else None)

        for line_number, line in enumerate(content.split('\n'), 1):
            trimmed = trim_line(line)

            if trimmed == '' or self.SEPARATOR_PATTERN.match(trimmed):
                self._process_buffer(buffer, buffer_start, language, phone_regex)
                buffer = []
                continue

            # Most historical directories print one full record per line: try that shape first. Only a street
            # word counts as a street there (the number-first fallback would turn "Apt 4 Building 7" into a record).
            single = SingleLineEntrySplitter.split(
                trimmed, lambda street: StreetRules.has_street_word(street, language),
                surname_count, language, street_start)
            if single is not None:
                self._process_buffer(buffer, buffer_start, language, phone_regex)
                buffer = []
                self._finalize_entry({'name': single['name'], 'phone': single['phone'], 'street': single['street'],
                                      'type': self._business_type_of_name(single['name'], language)},
                                     line_number, language)
                continue

            if not buffer:
                buffer_start = line_number
            buffer.append(trimmed)

        self._process_buffer(buffer, buffer_start, language, phone_regex)

        return self.entries

    def _process_buffer(self, lines: List[str], start_line: int, language: str, phone_regex):
        """The records of the lines read since the last blank line or one-line record, if there are any."""
        if not lines:
            return
        records = BlockReader.read(lines, lambda line: LineFacts.of(line, language, phone_regex))
        for record in records:
            # Only the name and the notes can say it is a business: "12 Bank Street" says where someone lives.
            business = self._business_type_of_name(record['name'], language) if record['name'] is not None else None
            for note in record['notes']:
                if business is None:
                    business = self._extract_business_type(note, language)
            self._finalize_entry({'name': record['name'], 'phone': record['phone'], 'street': record['street'],
                                  'type': business}, start_line + record['offset'], language)

    def _finalize_entry(self, data: Dict, start_line: int, language: str):
        # A name needs a letter (as in the PHP parser).
        if not data['name'] or not re.search(_L, data['name']) or not data['street']:
            self._reject(data, start_line, 'Missing name or street')
            return

        try:
            location = GeoLocation(self.country_code, data['street']).to_dict()
            if self._is_juridical(data, language):
                named = {'type': 'juridical', 'business_name': data['name'], 'business_type': data['type']}
            else:
                named = {'type': 'natural', 'person_name': PersonName(data['name'], language).to_dict()}
            self.entries.append({
                **named,
                'location': location,
                'phone': data['phone'],
                'record_date': datetime.now().isoformat(),
                'language': language,
            })
        except Exception as e:
            self._reject(data, start_line, str(e))

    def _reject(self, data: Dict, line: int, reason: str):
        self.errors.append({'line': line, 'reason': reason, 'data': data})

    _entity_patterns: Dict[str, Optional['re.Pattern']] = {}

    def _extract_business_type(self, line: str, language: str) -> Optional[str]:
        markers = self.ENTITY_TYPE_MARKERS.get(language, [])
        if not markers:
            return None
        if language not in self._entity_patterns:
            self._entity_patterns[language] = re.compile(rf'\b({alternation(markers)})\b', re.IGNORECASE)
        # "S.L." and "G.m.b.H." are written with their dots: read them as "SL" and "GmbH", the words of the lists.
        line = re.sub(r'\b(' + _L + r')\.(?=' + _L + r'\b)', r'\1', line)
        match = self._entity_patterns[language].search(line)
        return match.group(1).lower() if match else None

    def _business_type_of_name(self, name: str, language: str) -> Optional[str]:
        """The business word in a name, unless the name is a surname followed by a given name: "BANK, Henry" is a
        person whose surname happens to be a business word. Only the exact shape "<one word>, <given name>" is
        spared, with no business word in the given-name part: "BANK OF AMERICA, N.A." stays a business."""
        business = self._extract_business_type(name, language)
        if business is None:
            return None

        parts = [p.strip() for p in name.split(',')]
        is_surname_and_given_name = (
            len(parts) == 2
            and parts[0].lower() == business
            and re.fullmatch(rf"{_L}(?:{_L}|['. -])*", parts[1]) is not None
            and self._extract_business_type(parts[1], language) is None)
        return None if is_surname_and_given_name else business

    def _is_juridical(self, data: Dict, language: str) -> bool:
        if data.get('type'):
            return True
        return self._business_type_of_name(data.get('name') or '', language) is not None
