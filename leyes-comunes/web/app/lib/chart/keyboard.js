// One tab stop for the whole chart; arrows move between bars (roving tabindex).
export function bindArrowKeys(cols, columns, hideTip) {
  cols.addEventListener("keydown", (event) => {
    const current = columns.indexOf(document.activeElement);
    if (current < 0) return;
    let next = current;
    if (event.key === "ArrowRight") next = Math.min(columns.length - 1, current + 1);
    else if (event.key === "ArrowLeft") next = Math.max(0, current - 1);
    else if (event.key === "Home") next = 0;
    else if (event.key === "End") next = columns.length - 1;
    else if (event.key === "Escape") return hideTip();
    else return;
    event.preventDefault();
    columns[current].tabIndex = -1;
    columns[next].tabIndex = 0;
    columns[next].focus();
    columns[next].scrollIntoView({ block: "nearest", inline: "nearest" });
  });
}
