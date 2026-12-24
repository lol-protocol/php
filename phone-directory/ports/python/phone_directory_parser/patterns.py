"""Regex pieces shared by the line readers: letters, combining marks and words (Python has no \\p{L})."""

import re
from typing import List

# Letter and combining-mark classes: Python's re has no \p{L} or \p{M}.
_L = r"[^\W\d_]"
_M = "[̀-ͯ]"
_WORD = rf"{_L}(?:{_L}|{_M}|['’.\-])*"
# Not preceded / not followed by a letter or a digit.
_NOT_ALNUM_BEFORE = r"(?<![^\W_])"
_NOT_ALNUM_AFTER = r"(?![^\W_])"


def alternation(words: List[str]) -> str:
    """"calle|c/|avenida": any of the words, as they are written. Same as the PHP RegexAlternation::of()."""
    return '|'.join(re.escape(word) for word in words)


def whole_words(words: List[str]) -> str:
    """Any of the words, whole. Not \\b: "c/" ends in a slash, and \\b only sees a word edge after a letter or digit."""
    return f'{_NOT_ALNUM_BEFORE}(?:{alternation(words)}){_NOT_ALNUM_AFTER}'
