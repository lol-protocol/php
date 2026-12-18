"""Regex pieces shared by the line readers: letters, combining marks and words (Python has no \\p{L})."""


# Letter and combining-mark classes: Python's re has no \p{L} or \p{M}.
_L = r"[^\W\d_]"
_M = "[̀-ͯ]"
_WORD = rf"{_L}(?:{_L}|{_M}|['’.\-])*"
# Not preceded / not followed by a letter or a digit.
_NOT_ALNUM_BEFORE = r"(?<![^\W_])"
_NOT_ALNUM_AFTER = r"(?![^\W_])"
