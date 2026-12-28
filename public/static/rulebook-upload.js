import {withBook} from './books/pdf-loader.js';

for (const form of document.querySelectorAll('[data-rulebook-upload]')) {
  const input = form.elements.namedItem('pdf');
  const zone = form.querySelector('[data-rulebook-drop]');
  const status = form.querySelector('[data-rulebook-file-status]');
  const dialog = form.closest('dialog');
  const target = dialog || zone;
  const roles = [...form.querySelectorAll('[name="access_role[]"]')];

  function validateRoles() {
    roles[0].setCustomValidity(roles.some(role => role.checked) ? '' : 'Choose at least one access role.');
  }

  function showFile(files, dropped = false) {
    panel.hidden = true;
    let message = '';
    if (files.length !== 1 || !/\.pdf$/i.test(files[0].name)) {
      message = 'Choose one PDF file.';
    } else if (files[0].size > 500 * 1024 * 1024) {
      message = 'Choose a PDF of 500 MB or smaller.';
    } else if (dropped) {
      try {
        input.files = files;
      } catch {
        message = 'Use the file browser to select your PDF.';
      }
    }
    if (message) input.value = '';
    status.textContent = message || `Selected: ${files[0].name}`;
  }

  for (const role of roles) role.addEventListener('change', validateRoles);
  validateRoles();
  input.addEventListener('change', () => {
    if (input.files.length) showFile(input.files);
    else status.textContent = '';
  });
  target.addEventListener('dragover', event => {
    if (!event.dataTransfer.types.includes('Files')) return;
    event.preventDefault();
    event.dataTransfer.dropEffect = 'copy';
    zone.classList.add('is-dragging');
  });
  target.addEventListener('dragleave', event => {
    if (!target.contains(event.relatedTarget)) zone.classList.remove('is-dragging');
  });
  target.addEventListener('drop', event => {
    zone.classList.remove('is-dragging');
    if (!event.dataTransfer.types.includes('Files')) return;
    event.preventDefault();
    if (active) return;
    showFile(event.dataTransfer.files, true);
  });
  const panel = form.querySelector('[data-transfer]');
  const bar = panel.querySelector('progress');
  const amount = panel.querySelector('[data-amount]');
  const percent = panel.querySelector('[data-percent]');
  const message = panel.querySelector('[data-transfer-status]');
  const submit = form.querySelector('[type=submit]');
  const cancel = form.querySelector('[data-rulebook-cancel]');
  const stop = form.querySelector('[data-stop-upload]');
  let active = null;

  cancel?.addEventListener('click', () => dialog.close());
  dialog?.addEventListener('cancel', event => {
    if (active) event.preventDefault();
  });
  stop.addEventListener('click', () => active?.abort());

  function report(text, warning = false) {
    panel.toggleAttribute('data-warning', warning);
    message.textContent = text;
  }

  function busy(uploading) {
    for (const field of form.querySelectorAll('input, select')) field.disabled = uploading;
    submit.disabled = submit.hidden = uploading;
    if (cancel) cancel.hidden = uploading;
    stop.hidden = !uploading;
  }

  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (active) return;
    const data = new FormData(form);
    const file = input.files[0];
    const size = file.size;
    const unit = size >= 1048576 ? 1048576 : 1024;
    const units = unit === 1048576 ? 'MB' : 'KB';
    const xhr = new XMLHttpRequest();
    xhr.open('POST', form.action);
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.responseType = 'json';
    active = xhr;
    busy(true);
    panel.hidden = false;
    let lastChange;
    let lastBytes = 0;
    let sent = false;

    function draw(fraction) {
      bar.value = fraction * 100;
      percent.textContent = Math.floor(bar.value) + '%';
      amount.textContent = (size * fraction / unit).toFixed(1) + ' of ' + (size / unit).toFixed(1) + ' ' + units;
    }
    draw(0);
    report('Checking PDF…');
    stop.hidden = true;
    panel.scrollIntoView({block: 'nearest'});
    try {
      await withBook(await file.arrayBuffer(), book => book.getPage(1));
    } catch (error) {
      active = null;
      busy(false);
      report(error.name === 'PasswordException' ? 'Choose a PDF without password protection.'
        : 'Could not open the PDF. Check the file and try again.', true);
      return;
    }
    stop.hidden = false;
    report('Uploading PDF…');
    lastChange = Date.now();
    xhr.upload.onprogress = event => {
      if (event.loaded <= lastBytes) return;
      lastBytes = event.loaded;
      lastChange = Date.now();
      // Multipart bytes include the form fields. Scale the fraction to the PDF size.
      if (event.lengthComputable) draw(event.loaded / event.total);
      report('Uploading PDF…');
    };
    xhr.upload.onload = () => {
      sent = true;
      lastChange = Date.now();
      draw(1);
      stop.textContent = 'Stop waiting';
      report('PDF sent. Waiting for the server to confirm it was saved…');
    };
    const timer = setInterval(() => {
      const seconds = Math.floor((Date.now() - lastChange) / 1000);
      if (seconds < 15) return;
      report(sent
        ? 'Waiting for server confirmation for ' + seconds + ' seconds. Check the library before retrying.'
        : 'No upload progress for ' + seconds + ' seconds. The transfer may have stalled.', true);
    }, 1000);

    function failed(reason) {
      clearInterval(timer);
      active = null;
      busy(false);
      stop.textContent = 'Cancel upload';
      report(reason, true);
    }
    xhr.onabort = () => failed(sent
      ? 'Stopped waiting. The PDF may still be saved. Check the library before retrying.'
      : 'Upload canceled. You can retry with the selected PDF.');
    xhr.onerror = () => failed('Connection lost. Check the library before retrying.');
    xhr.onload = () => {
      clearInterval(timer);
      if (xhr.status === 200 && xhr.response?.location) {
        report('PDF saved. Opening rulebooks…');
        location.assign(xhr.response.location);
        return;
      }
      if (xhr.status === 413) return failed('The server rejected the upload size. Check the file size and server limits.');
      if (xhr.status === 200 || xhr.status === 401) return failed('Upload unconfirmed. Check your sign-in and library before retrying.');
      failed(xhr.response?.detail || 'Upload failed (HTTP ' + xhr.status + '). Check the library before retrying.');
    };
    xhr.send(data);
  });
}
