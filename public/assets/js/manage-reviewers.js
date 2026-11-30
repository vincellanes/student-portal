// Teacher reviewer management (FR-07): validated multipart upload, metadata edit, new version.
import { api } from './lib/api.js';
import { showFieldErrors, toast } from './lib/ui.js';

const form = document.querySelector('[data-upload-form]');
if (form) {
  const fileInput = form.querySelector('input[type=file]');
  const btn = form.querySelector('[data-upload-btn]');
  const btnLabel = form.querySelector('[data-upload-label]');
  const replaces = form.querySelector('[data-replaces]');
  const note = form.querySelector('[data-replace-note]');
  const cancel = form.querySelector('[data-cancel-replace]');
  const max = Number(fileInput.dataset.maxBytes);

  const clientCheck = () => {
    const errors = {};
    if (form.title.value.trim().length < 3) errors.title = 'Title must be at least 3 characters.';
    const f = fileInput.files[0];
    if (!f) errors.file = 'Choose a PDF file to upload.';
    else if (!/\.pdf$/i.test(f.name)) errors.file = 'Only .pdf files are accepted.';
    else if (f.size > max) errors.file = `The file exceeds the maximum size of ${(max / 1048576).toFixed(1)} MB.`;
    return errors;
  };

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const errors = clientCheck();
    showFieldErrors(form, errors);
    if (Object.keys(errors).length) return;
    btn.disabled = true;
    btnLabel.textContent = 'Uploading…';
    try {
      await api('/api/teacher/reviewers', { method: 'POST', form: new FormData(form) });
      try { sessionStorage.setItem('dtech:flash', replaces.value ? 'New version uploaded; the old version was archived.' : 'Reviewer uploaded.'); } catch { /* ignore */ }
      window.location.reload();
    } catch (err) {
      showFieldErrors(form, err.fields || {});
      toast(err.message, 'error');
    } finally {
      btn.disabled = false;
      btnLabel.textContent = replaces.value ? 'Upload new version' : 'Upload';
    }
  });

  const setReplace = (data) => {
    replaces.value = data ? data.id : '';
    note.hidden = !data;
    cancel.hidden = !data;
    btnLabel.textContent = data ? 'Upload new version' : 'Upload';
    if (data) {
      form.closest('details')?.setAttribute('open', '');
      note.textContent = `Uploading a new version of “${data.title}”. The current version will be archived (learners' past completion history is kept, and the new version starts unchecked).`;
      form.title.value = data.title;
      form.subject_id.value = data.subject;
      form.quarter.value = data.quarter;
      form.scrollIntoView({ behavior: 'smooth', block: 'start' });
      fileInput.focus();
    }
  };
  cancel.addEventListener('click', () => setReplace(null));
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-new-version]');
    if (b) setReplace({ id: b.dataset.newVersion, title: b.dataset.title, subject: b.dataset.subject, quarter: b.dataset.quarter });
  });
}

// Edit dialog
const dlg = document.querySelector('[data-edit-dialog]');
if (dlg) {
  const ef = dlg.querySelector('[data-edit-form]');
  let current = null;
  let opener = null;
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-edit]');
    if (!b) return;
    opener = b;
    current = JSON.parse(b.dataset.edit);
    ef.title.value = current.title;
    ef.subject_id.value = String(current.subject_id);
    ef.quarter.value = String(current.quarter);
    showFieldErrors(ef, {});
    dlg.showModal();
    ef.title.focus();
  });
  const close = () => { dlg.close(); opener?.focus(); };
  dlg.querySelector('[data-edit-cancel]').addEventListener('click', close);
  ef.addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      await api(`/api/teacher/reviewers/${current.rev_id}`, { method: 'PATCH', body: { title: ef.title.value, subject_id: ef.subject_id.value, quarter: ef.quarter.value } });
      try { sessionStorage.setItem('dtech:flash', 'Reviewer details updated.'); } catch { /* ignore */ }
      window.location.reload();
    } catch (err) {
      showFieldErrors(ef, err.fields || {});
      toast(err.message, 'error');
    }
  });
}
