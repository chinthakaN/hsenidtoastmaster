// Mobile menu, confirm prompts, dynamic rows in admin editors.
document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.querySelector('.nav-toggle');
  const nav = document.getElementById('site-nav');
  if (toggle && nav) {
    toggle.addEventListener('click', () => {
      const open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (ev) => {
      if (!confirm(el.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });

  // <button data-add-row="tbody-id"> clones the <template id="tbody-id-tpl"> into the tbody.
  document.querySelectorAll('[data-add-row]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = btn.getAttribute('data-add-row');
      const body = document.getElementById(id);
      const tpl = document.getElementById(id + '-tpl');
      if (!body || !tpl) return;
      const idx = 'n' + Date.now() + Math.floor(Math.random() * 1000);
      const html = tpl.innerHTML.replaceAll('__IDX__', idx);
      body.insertAdjacentHTML('beforeend', html);
    });
  });

  document.addEventListener('click', (ev) => {
    const b = ev.target.closest('[data-remove-row]');
    if (b) { ev.preventDefault(); b.closest('tr, .row').remove(); }
  });

  // Member/guest picker: choosing "Guest…" reveals the guest name box.
  document.addEventListener('change', (ev) => {
    const s = ev.target.closest('select[data-guest]');
    if (!s) return;
    const box = document.getElementById(s.getAttribute('data-guest'));
    if (box) box.hidden = s.value !== 'guest';
  });
});
