document.addEventListener('DOMContentLoaded', () => {
  const modalEl = document.getElementById('confirmDeleteModal');
  if (!modalEl) {
    return;
  }

  const titleEl = document.getElementById('confirmDeleteTitle');
  const messageEl = document.getElementById('confirmDeleteMessage');
  const confirmBtn = document.getElementById('confirmDeleteBtn');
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
});
