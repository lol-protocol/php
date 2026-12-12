// The margins, in mm, a format is printed with: its own row of book_margins.csv when it has one, else general ones.

// Left is the inner margin and right the outer one, as the database import stores them.
const recommendedMargins = (format, bookMargins) => {
    const book = bookMargins?.get(format.format_name);
    if (book) {
        return {top: book.top_mm, bottom: book.bottom_mm, left: book.inner_mm, right: book.outer_mm};
    }

    const margins = {top: 20, bottom: 20, left: 20, right: 20};

    // Adjust for different formats. No shipped catalog has the category 'Business' today; the
    // branch stays for catalogs that do (a test covers it).
    if (format.category === 'Business') {
        margins.top = 25;
        margins.bottom = 25;
    } else if (format.category === 'Legal') {
        margins.left = 25;
        margins.right = 25;
    }

    return margins;
};
