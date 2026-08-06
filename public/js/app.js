(function () {
  function onReady(fn) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', fn);
    } else {
      fn();
    }
  }

  function syncExportSelection() {
    const checks = Array.from(document.querySelectorAll('.export-check'));
    if (!checks.length) {
      return;
    }

    const selected = checks.filter((c) => c.checked);
    const countEl = document.getElementById('exportSelectedCount');
    const btnSelected = document.getElementById('btnExportSelected');
    const selectAll = document.getElementById('selectAllExport');

    if (countEl) {
      const n = selected.length;
      countEl.textContent = n + (n === 1 ? ' seleccionado' : ' seleccionados');
    }

    if (btnSelected) {
      btnSelected.disabled = selected.length === 0;
      const n = selected.length;
      btnSelected.textContent =
        n === 0 ? 'Exportar seleccionados' : 'Exportar seleccionados (' + n + ')';
    }

    if (selectAll) {
      selectAll.checked = selected.length > 0 && selected.length === checks.length;
      selectAll.indeterminate = selected.length > 0 && selected.length < checks.length;
    }
  }

  function initExportSelection() {
    // Delegación: funciona aunque los nodos se rendericen después.
    document.addEventListener('change', (event) => {
      const target = event.target;
      if (!(target instanceof HTMLInputElement)) {
        return;
      }

      if (target.id === 'selectAllExport') {
        document.querySelectorAll('.export-check').forEach((c) => {
          c.checked = target.checked;
        });
        syncExportSelection();
        return;
      }

      if (target.classList.contains('export-check')) {
        syncExportSelection();
      }
    });

    document.addEventListener('click', (event) => {
      const btn = event.target.closest('#btnExportSelected');
      if (!btn) {
        return;
      }

      event.preventDefault();
      if (btn.disabled) {
        return;
      }

      const ids = Array.from(document.querySelectorAll('.export-check:checked')).map((c) => c.value);
      if (!ids.length) {
        return;
      }

      const base = btn.getAttribute('data-export-url') || '';
      if (!base) {
        return;
      }

      const sep = base.includes('?') ? '&' : '?';
      window.location.href = base + sep + 'ids=' + encodeURIComponent(ids.join(','));
    });

    syncExportSelection();
  }

  function initConfirmDelete() {
    const modalEl = document.getElementById('confirmDeleteModal');
    const confirmBtn = document.getElementById('confirmDeleteBtn');
    const titleEl = document.getElementById('confirmDeleteTitle');
    const messageEl = document.getElementById('confirmDeleteMessage');
    if (!modalEl || !confirmBtn || !titleEl || !messageEl) {
      return;
    }

    let formToSubmit = null;

    modalEl.addEventListener('show.bs.modal', (event) => {
      const trigger = event.relatedTarget;
      if (!trigger) {
        return;
      }

      const formId = trigger.getAttribute('data-delete-form');
      formToSubmit = formId ? document.getElementById(formId) : null;

      titleEl.textContent = trigger.getAttribute('data-delete-title') || 'Confirmar eliminación';
      messageEl.textContent =
        trigger.getAttribute('data-delete-message') ||
        '¿Seguro que deseas eliminar este registro? Esta acción no se puede deshacer.';
    });

    confirmBtn.addEventListener('click', () => {
      if (formToSubmit) {
        formToSubmit.submit();
      }
    });

    modalEl.addEventListener('hidden.bs.modal', () => {
      formToSubmit = null;
    });
  }

  function initEtiquetaSwitches() {
    document.addEventListener('change', async (event) => {
      const target = event.target;
      if (!(target instanceof HTMLInputElement) || !target.classList.contains('etiqueta-switch')) {
        return;
      }

      const tipo = target.getAttribute('data-tipo') || '';
      const id = target.getAttribute('data-id') || '';
      const valor = target.checked ? '1' : '0';
      const previous = !target.checked;

      target.disabled = true;

      try {
        const body = new URLSearchParams({ tipo, id, valor });
        const response = await fetch('/etiqueta/toggle', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
            Accept: 'application/json',
          },
          body: body.toString(),
        });
        const data = await response.json();
        if (!response.ok || !data.ok) {
          throw new Error(data.error || 'No se pudo actualizar.');
        }
        const wrap = target.closest('[title]');
        if (wrap) {
          wrap.setAttribute('title', target.checked ? 'Etiqueta impresa' : 'Etiqueta pendiente');
        }
        const row = target.closest('tr');
        if (row) {
          row.classList.toggle('etiqueta-row-ok', target.checked);
          row.classList.toggle('etiqueta-row-pendiente', !target.checked);
          const badge = row.querySelector('.etiqueta-estado-badge');
          if (badge) {
            badge.textContent = target.checked ? 'Impresa' : 'Pendiente';
            badge.classList.toggle('text-bg-success', target.checked);
            badge.classList.toggle('text-bg-warning', !target.checked);
          }
        }
      } catch (error) {
        target.checked = previous;
        window.alert(error instanceof Error ? error.message : 'No se pudo actualizar la etiqueta.');
      } finally {
        target.disabled = false;
      }
    });
  }

  onReady(() => {
    initExportSelection();
    initConfirmDelete();
    initEtiquetaSwitches();
  });
})();
