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
    const params = new URLSearchParams();
    params.set('ids', selectedIds.join(','));

    const tamanoEl = document.getElementById('labelTamano');
    if (tamanoEl instanceof HTMLSelectElement && tamanoEl.value) {
      params.set('tamano', tamanoEl.value);
    }

    const sep = printUrl.includes('?') ? '&' : '?';
    window.open(printUrl + sep + params.toString(), '_blank');
  });
});
