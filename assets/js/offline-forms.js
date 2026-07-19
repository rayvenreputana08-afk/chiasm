(function () {
  const STORAGE_PREFIX = 'chiasm_draft_';

  function getStorageKey(form) {
    return form.getAttribute('data-draft-key') || STORAGE_PREFIX + (form.getAttribute('id') || form.action || 'form');
  }

  function showDraftNotice(form, message) {
    const existing = form.parentElement.querySelector('.offline-draft-status');
    if (existing) {
      existing.remove();
    }

    const status = document.createElement('div');
    status.className = 'offline-draft-status alert alert-info py-2 px-3 small';
    status.innerHTML = '<i class="bi bi-cloud-slash me-2"></i>' + message;
    form.parentElement.insertBefore(status, form);
  }

  function collectFormData(form) {
    const payload = {};
    const formData = new FormData(form);
    formData.forEach((value, key) => {
      payload[key] = value;
    });
    return payload;
  }

  function restoreFormData(form) {
    const key = getStorageKey(form);
    const saved = localStorage.getItem(key);
    if (!saved) {
      return;
    }

    try {
      const data = JSON.parse(saved);
      Object.entries(data).forEach(([name, value]) => {
        const elements = form.elements[name];
        if (!elements) {
          return;
        }

        if (elements.length) {
          Array.from(elements).forEach((field) => {
            if (field.type === 'checkbox' || field.type === 'radio') {
              field.checked = String(value) === '1' || String(value) === 'on' || field.value === String(value);
            } else if (field.type === 'select-multiple') {
              const selected = Array.isArray(value) ? value : [String(value)];
              Array.from(field.options).forEach((option) => {
                option.selected = selected.includes(option.value);
              });
            } else {
              field.value = value;
            }
          });
        } else if (elements.type === 'checkbox' || elements.type === 'radio') {
          elements.checked = String(value) === '1' || String(value) === 'on' || elements.value === String(value);
        } else {
          elements.value = value;
        }
      });
    } catch (error) {
      console.warn('Unable to restore form draft', error);
    }
  }

  function saveDraft(form) {
    if (!form) {
      return;
    }

    const key = getStorageKey(form);
    localStorage.setItem(key, JSON.stringify(collectFormData(form)));
  }

  function attachForm(form) {
    restoreFormData(form);

    form.addEventListener('input', function () {
      saveDraft(form);
    });

    form.addEventListener('change', function () {
      saveDraft(form);
    });

    form.addEventListener('submit', function (event) {
      if (!navigator.onLine) {
        event.preventDefault();
        saveDraft(form);
        showDraftNotice(form, 'Offline mode: your entry was saved locally and will sync when you are back online.');
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-offline-form="true"]').forEach(attachForm);
  });
})();
