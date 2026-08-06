document.addEventListener('DOMContentLoaded', () => {
  // Página de selección
  const selectAll = document.getElementById('selectAll');
  const checks = Array.from(document.querySelectorAll('.equipo-check'));
  const countEl = document.getElementById('selectedCount');
  const btnImprimir = document.getElementById('btnImprimir');
  const form = document.getElementById('formEtiquetas');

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

  if (form) {
    form.addEventListener('submit', (event) => {
      const selectedIds = checks.filter((c) => c.checked).map((c) => c.value);
      if (!selectedIds.length) {
        event.preventDefault();
        return;
      }

      // Convertir ids[] a ?ids=1,2,3 para URL limpia de impresión
      event.preventDefault();
      const url = '/etiquetas/imprimir?ids=' + encodeURIComponent(selectedIds.join(','));
      window.open(url, '_blank');
    });
  }

  // Página de impresión: generar códigos de barras
  if (typeof JsBarcode !== 'undefined') {
    document.querySelectorAll('.label-barcode').forEach((svg) => {
      const codigo = svg.getAttribute('data-codigo');
      if (!codigo) {
        return;
      }
      try {
        JsBarcode(svg, codigo, {
          format: 'CODE128',
          displayValue: false,
          margin: 0,
          height: 42,
          width: 1.6,
        });
      } catch (e) {
        svg.style.display = 'none';
      }
    });
  }
});
