// Panel revisions (final defense, 9 Dec 2026)
(() => {
  // 1. Names: block numbers, symbols and repeated/leading spaces while typing (server validates too).
  document.querySelectorAll('[data-person-name]').forEach(el => el.addEventListener('input', () => {
    const clean = el.value.replace(/[^\p{L} ]/gu, '').replace(/ {2,}/g, ' ').replace(/^ /, '');
    if (clean !== el.value) {
      const pos = el.selectionStart - (el.value.length - clean.length);
      el.value = clean;
      try { el.setSelectionRange(pos, pos); } catch { /* not a text input */ }
    }
  }));
  document.querySelectorAll('form').forEach(form => form.addEventListener('submit', () => {
    form.querySelectorAll('[data-person-name]').forEach(el => { el.value = el.value.trim(); });
  }));

  // 7. Highlight fields the server rejected, mark required labels, jump to the first problem.
  document.querySelectorAll('input[required], select[required], textarea[required]').forEach(el => {
    const label = el.closest('label');
    if (label && !label.querySelector('.jm-required-mark') && el.type !== 'radio' && el.type !== 'checkbox') {
      const mark = document.createElement('span');
      mark.className = 'jm-required-mark';
      mark.setAttribute('aria-hidden', 'true');
      const first = label.firstChild;
      if (first && first.nodeType === Node.TEXT_NODE && first.textContent.trim()) {
        // Keep the label text and its * together, so grid labels do not put the * on a row of its own.
        const text = document.createElement('span');
        text.className = 'jm-label-text';
        label.insertBefore(text, first);
        text.appendChild(document.createTextNode(first.textContent.trim()));
        label.removeChild(first);
        text.appendChild(mark);
      } else {
        label.insertBefore(mark, first ? first.nextSibling : null);
      }
    }
  });
  // Errors the server returned after a failed post (see Views/Shared/_FormErrors.cshtml).
  const serverErrors = document.getElementById('jm-field-errors');
  if (serverErrors) {
    let map = {};
    try { map = JSON.parse(serverErrors.textContent); } catch { /* ignore */ }
    const form = serverErrors.closest('form') || document;
    Object.entries(map).forEach(([name, messages]) => {
      if (!name) return;
      const fields = form.querySelectorAll(`[name="${CSS.escape(name)}"]`);
      const group = name === 'RequiredSkillIds' ? form.querySelector('[data-required-skills]') : null;
      const target = group || (fields.length > 1 ? fields[0].closest('fieldset, .criteria-options') : fields[0]);
      if (!target) return;
      target.classList.add(group || fields.length > 1 ? 'jm-invalid-block' : 'jm-invalid');
      const note = document.createElement('span');
      note.className = 'jm-field-error';
      note.textContent = messages.join(' ');
      if (group) group.prepend(note);
      else (target.closest('label') || target).after(note);
    });
  }
  const first = document.querySelector('.input-validation-error, .jm-invalid, .jm-invalid-block');
  if (first) {
    first.scrollIntoView({ behavior: 'smooth', block: 'center' });
    if (typeof first.focus === 'function') first.focus({ preventScroll: true });
  }
  // Browser-side check before submit: highlight every empty required field instead of only the first.
  document.querySelectorAll('form[data-highlight-required]').forEach(form => form.addEventListener('submit', event => {
    let bad = null;
    form.querySelectorAll('input[required], select[required], textarea[required]').forEach(el => {
      const ok = el.type === 'checkbox' || el.type === 'radio' ? true : el.checkValidity();
      el.classList.toggle('jm-invalid', !ok);
      if (!ok && !bad) bad = el;
      if (ok) el.addEventListener('input', () => el.classList.remove('jm-invalid'), { once: true });
    });
    const skills = form.querySelector('[data-required-skills]');
    if (skills) {
      const hasRequired = [...skills.querySelectorAll('input[type=checkbox][data-required-skill]')].some(c => c.checked);
      skills.classList.toggle('jm-invalid-block', !hasRequired);
      let note = skills.querySelector('.jm-field-error[data-skill-note]');
      if (!hasRequired && !note) {
        note = document.createElement('span');
        note.className = 'jm-field-error'; note.dataset.skillNote = '1';
        note.textContent = 'Select at least one required skill.';
        skills.prepend(note);
      } else if (hasRequired && note) note.remove();
      if (!hasRequired && !bad) bad = skills;
    }
    if (bad) {
      event.preventDefault();
      bad.scrollIntoView({ behavior: 'smooth', block: 'center' });
      if (typeof bad.focus === 'function') bad.focus({ preventScroll: true });
    }
  }, true));
})();
