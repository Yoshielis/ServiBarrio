(() => {
  const selector = 'form.formulario, form.formulario-inline, form.form-disclosure-target';

  function triggerLabel(form) {
    const explicit = form.dataset.formDisclosureLabel;
    if (explicit) return explicit;

    const submit = form.querySelector('button[type="submit"], button:not([type]), input[type="submit"]');
    const submitText = submit
      ? (submit.textContent || submit.value || '').trim()
      : '';
    if (submitText) return `Abrir: ${submitText}`;

    const heading = form.parentElement?.querySelector('h2, h3');
    if (heading?.textContent?.trim()) return `Abrir ${heading.textContent.trim()}`;
    return 'Abrir formulario';
  }

  document.querySelectorAll(selector).forEach((form) => {
    if (form.dataset.formDisclosure === 'off') return;
    if (form.closest('details')) return;
    if (form.closest('[hidden]')) return;

    const details = document.createElement('details');
    details.className = 'form-disclosure';
    if (form.id) details.dataset.formDisclosureFor = form.id;

    const summary = document.createElement('summary');
    summary.className = 'btn mini form-disclosure-summary';
    summary.textContent = triggerLabel(form);

    form.parentNode.insertBefore(details, form);
    details.appendChild(summary);
    details.appendChild(form);
  });
})();
