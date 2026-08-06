document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('formEtiquetas');
  if (!form) {
    return;
  }

  const selectAll = document.getElementById('selectAll');
  const checks = Array.from(document.querySelectorAll('.label-check, .equipo-check'));
  const countEl = document.getElementById('selectedCount');
  const btnImprimir = document.getElementById('btnImprimir');
  const printUrl = form.getAttribute('data-print-url') || form.getAttribute('action') || '/etiquetas/imprimir';

  function updateSelection() {
    if (!countEl || !btnImprimir) {
      return;
    }
    const selected = checks.filter((c) => c.checked).length;
    countEl.textContent = selected + (selected === 1 ? ' seleccionado' : ' seleccionados');
    btnImprimir.disabled = selected === 0;
    if (selectAll) {
      selectAll.checked = selected > 0 && selected === checks.length;
      selectAll.indeterminate = selected > 0 && selected < checks.length;
    }
  }

  if (selectAll) {
    selectAll.addEventListener('change', () => {
      checks.forEach((c) => {
        c.checked = selectAll.checked;
      });
      updateSelection();
    });
  }

  checks.forEach((c) => c.addEventListener('change', updateSelection));
  updateSelection();

  form.addEventListener('submit', (event) => {
    const selectedIds = checks.filter((c) => c.checked).map((c) => c.value);
    if (!selectedIds.length) {
      event.preventDefault();
      return;
    }

    event.preventDefault();
    const url = printUrl + (printUrl.includes('?') ? '&' : '?') + 'ids=' + encodeURIComponent(selectedIds.join(','));
    window.open(url, '_blank');
  });
});
