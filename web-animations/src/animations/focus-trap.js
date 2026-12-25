// Con un diálogo abierto, Tab y Mayús+Tab dan la vuelta dentro de él en vez de salir a la página de atrás.
function keepFocusInside(container, event) {
  const focusables = [...container.querySelectorAll('button, a[href], textarea, [tabindex]:not([tabindex="-1"])')];
  if (focusables.length === 0) return;
  const first = focusables[0];
  const last = focusables[focusables.length - 1];
  let target = null;
  if (!container.contains(document.activeElement)) target = first;
  else if (event.shiftKey && document.activeElement === first) target = last;
  else if (!event.shiftKey && document.activeElement === last) target = first;
  if (!target) return;
  event.preventDefault();
  target.focus();
}
