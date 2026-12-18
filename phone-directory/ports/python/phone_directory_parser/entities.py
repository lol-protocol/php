"""The people and places of an entry: PersonName and GeoLocation."""

import re
from typing import List, Dict, Optional
from dataclasses import dataclass


@dataclass
class PersonName:
    """Parse and decompose personal names into components (same rules as the PHP PersonName)."""

    PARTICLES = ['de', 'del', 'della', 'di', 'da', 'das', 'do', 'dos', 'du',
                 'van', 'von', 'der', 'den', 'le', 'la', 'los', 'las']

    # Single-letter connectors collide with middle initials ("John E Smith"), so they only count when the language uses them.
    LANGUAGE_CONNECTORS = {'es': ['y'], 'pt': ['e'], 'it': ['e']}

    LANGUAGE_SURNAME_COUNT = {'es': 2, 'pt': 2}

    full_name: str
    language: Optional[str] = None
    first_names: List[str] = None
    last_names: List[str] = None

    def __post_init__(self):
        if not self.full_name or not self.full_name.strip():
            raise ValueError("Full name cannot be empty")

        self._parse_name()

    def _is_particle(self, word: str) -> bool:
        lower = word.lower()
        return lower in self.PARTICLES or lower in self.LANGUAGE_CONNECTORS.get(self.language, [])

    def _normalize_case(self, word: str, is_leading: bool = False) -> str:
        if not is_leading and self._is_particle(word):
            return word.lower()
        return word.lower().title()

    def _parse_name(self):
        """Parse "LAST, First" or "First Last" into first and last names."""
        full_name = self.full_name.strip()

        if ',' in full_name:
            last_part, first_part = full_name.split(',', 1)
            self.last_names = [self._normalize_case(w) for w in last_part.split()]
            self.first_names = [self._normalize_case(w, i == 0) for i, w in enumerate(first_part.split())]
            return

        parts = [self._normalize_case(w, i == 0) for i, w in enumerate(full_name.split())]

        # Walk backwards taking one surname per iteration, pulling in any particles that precede it
        # ("de la Cruz", "van der Rohe"); the first token always stays a given name.
        surname_count = self.LANGUAGE_SURNAME_COUNT.get(self.language, 1)
        last_names = []
        taken = 0
        while taken < surname_count and len(parts) > 1:
            group = [parts.pop()]
            while len(parts) > 1 and self._is_particle(parts[-1]):
                group.insert(0, parts.pop())
            last_names = group + last_names
            taken += 1

        self.first_names = parts
        self.last_names = last_names

    @property
    def primary_last_name(self) -> str:
        return self.last_names[0] if self.last_names else ""

    def formatted(self) -> str:
        """Return formatted name as LASTNAME, Firstname Middle."""
        if not self.last_names:
            return ' '.join(self.first_names)

        last_str = ' '.join(self.last_names)
        first_str = ' '.join(self.first_names)
        return f"{last_str}, {first_str}"

    def to_dict(self) -> Dict:
        return {
            'full_name': self.full_name,
            'first_names': self.first_names,
            'last_names': self.last_names,
            'primary_last_name': self.primary_last_name,
            'formatted': self.formatted()
        }


@dataclass
class GeoLocation:
    """Geographic location with country, zone, city, street."""

    country_code: str
    street: str
    zone: Optional[str] = None
    city: Optional[str] = None

    def __post_init__(self):
        if not re.fullmatch(r'[A-Za-z]{2}', self.country_code):
            raise ValueError("Country code must be 2 letters (ISO 3166-1)")
        self.country_code = self.country_code.upper()

    def full_address(self) -> str:
        """Return full formatted address."""
        parts = [self.street]
        if self.city:
            parts.append(self.city)
        if self.zone:
            parts.append(self.zone)
        parts.append(self.country_code)
        return ', '.join(parts)

    def to_dict(self) -> Dict:
        return {
            'country_code': self.country_code,
            'zone': self.zone,
            'city': self.city,
            'street': self.street,
            'full_address': self.full_address()
        }
