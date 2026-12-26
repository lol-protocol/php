"""Regex pieces shared by the line readers: letters, combining marks and words (Python has no \\p{L})."""

import re
import sys
import unicodedata
from typing import List

# Letter and combining-mark classes: Python's re has no \p{L} or \p{M}. \w also takes superscripts, fractions and roman
# numerals (categories No and Nl), which PHP's \p{L} does not: they are left out by name.
_OTHER_NUMBERS = ''.join(chr(c) for c in range(sys.maxunicode + 1) if unicodedata.category(chr(c)) in ('No', 'Nl'))
_L = rf"[^\W\d_{_OTHER_NUMBERS}]"
_M = "[̀-ͯ]"
_WORD = rf"{_L}(?:{_L}|{_M}|['’.\-])*"
# Not preceded / not followed by a letter or a digit.
_NOT_ALNUM_BEFORE = rf"(?<!{_L})(?<!\d)"
_NOT_ALNUM_AFTER = rf"(?!{_L}|\d)"


def alternation(words: List[str]) -> str:
    """"calle|c/|avenida": any of the words, as they are written. Same as the PHP RegexAlternation::of()."""
    return '|'.join(re.escape(word) for word in words)


def whole_words(words: List[str]) -> str:
    """Any of the words, whole. Not \\b: "c/" ends in a slash, and \\b only sees a word edge after a letter or digit."""
    return f'{_NOT_ALNUM_BEFORE}(?:{alternation(words)}){_NOT_ALNUM_AFTER}'
