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

// Drag-and-drop reordering: <ul data-sortable="form-id"> with draggable <li data-id>.
// Rewrites the form's ids[] inputs and reveals its "Save order" button.
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-sortable]').forEach((list) => {
    const form = document.getElementById(list.getAttribute('data-sortable'));
    let dragged = null;
    list.addEventListener('dragstart', (ev) => {
      dragged = ev.target.closest('li[data-id]');
      if (!dragged) return;
      dragged.classList.add('dragging');
      ev.dataTransfer.effectAllowed = 'move';
      ev.dataTransfer.setData('text/plain', dragged.dataset.id);
    });
    list.addEventListener('dragover', (ev) => {
      if (!dragged) return;
      ev.preventDefault();
      const over = ev.target.closest('li[data-id]');
      if (!over || over === dragged) return;
      const r = over.getBoundingClientRect();
      list.insertBefore(dragged, ev.clientY > r.top + r.height / 2 ? over.nextSibling : over);
    });
    list.addEventListener('dragend', () => {
      if (!dragged) return;
      dragged.classList.remove('dragging');
      dragged = null;
      if (!form) return;
      form.querySelectorAll('input[name="ids[]"]').forEach((i) => i.remove());
      const btn = form.querySelector('button');
      list.querySelectorAll('li[data-id]').forEach((li) => {
        const i = document.createElement('input');
        i.type = 'hidden'; i.name = 'ids[]'; i.value = li.dataset.id;
        form.insertBefore(i, btn);
      });
      form.hidden = false;
      // Up/down would reload the page and lose the unsaved drag order.
      list.querySelectorAll('button[name="dir"]').forEach((b) => { b.disabled = true; b.title = 'Save the order first'; });
    });
  });
});

// Home page slider: cross-fade, 6 s auto-advance, pause on hover/focus/hidden tab or the
// Pause button, arrows, dots, ←/→ keys, touch swipe. No auto-advance with reduced motion.
// Images after the first carry data-src and load when their slide (or the one before it) shows.
document.addEventListener('DOMContentLoaded', () => {
  const DELAY = 6000;
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.querySelectorAll('[data-slider]').forEach((root) => {
    const slides = [...root.querySelectorAll('.slide')];
    const dots = [...root.querySelectorAll('.slider-dot')];
    const track = root.querySelector('.slider-track');
    const pauseBtn = root.querySelector('.slider-pause');
    if (slides.length < 2) return;
    root.style.setProperty('--slide-ms', DELAY + 'ms');
    let cur = 0;
    let timer = null;
    const why = new Set(); // pause reasons: hover, focus, hidden, user

    const load = (i) => {
      const img = slides[i % slides.length].querySelector('img[data-src]');
      if (img) { img.src = img.dataset.src; img.removeAttribute('data-src'); }
    };
    const restartProgress = () => {
      const bar = dots[cur] && dots[cur].querySelector('span');
      if (!bar) return;
      bar.style.animation = 'none';
      void bar.offsetWidth; // restart the CSS animation
      bar.style.animation = '';
    };
    const playing = () => !reduce && why.size === 0;
    const schedule = () => {
      clearTimeout(timer);
      timer = playing() ? setTimeout(() => go(cur + 1), DELAY) : null;
      root.classList.toggle('is-paused', !playing());
      if (track) track.setAttribute('aria-live', playing() ? 'off' : 'polite');
    };
    const hold = (reason, on) => {
      const had = why.size;
      on ? why.add(reason) : why.delete(reason);
      if (had && !why.size) restartProgress();
      schedule();
    };
    const go = (i) => {
      const next = (i + slides.length) % slides.length;
      if (next !== cur) {
        load(next);
        const old = slides[cur];
        if (old.contains(document.activeElement)) root.focus({ preventScroll: true }); // keep keyboard users in the slider
        old.classList.remove('is-active');
        old.setAttribute('aria-hidden', 'true');
        old.inert = true;
        dots[cur] && dots[cur].removeAttribute('aria-current');
        cur = next;
        slides[cur].classList.add('is-active');
        slides[cur].removeAttribute('aria-hidden');
        slides[cur].inert = false;
        dots[cur] && dots[cur].setAttribute('aria-current', 'true');
      }
      load(cur + 1); // warm up the next image
      restartProgress();
      schedule();
    };

    root.querySelector('.slider-prev')?.addEventListener('click', () => go(cur - 1));
    root.querySelector('.slider-next')?.addEventListener('click', () => go(cur + 1));
    dots.forEach((d, i) => d.addEventListener('click', () => go(i)));
    if (pauseBtn) {
      if (reduce) pauseBtn.hidden = true;
      pauseBtn.addEventListener('click', () => {
        const stop = !why.has('user');
        hold('user', stop);
        pauseBtn.setAttribute('aria-label', stop ? 'Play slideshow' : 'Pause slideshow');
        pauseBtn.classList.toggle('is-stopped', stop);
      });
    }
    // Hover pause for real mice only: a touch tap fires a compatibility mouseenter with no mouseleave.
    root.addEventListener('pointerenter', (ev) => { if (ev.pointerType === 'mouse') hold('hover', true); });
    root.addEventListener('pointerleave', (ev) => { if (ev.pointerType === 'mouse') hold('hover', false); });
    root.addEventListener('focusin', () => hold('focus', true));
    root.addEventListener('focusout', (ev) => { if (!root.contains(ev.relatedTarget)) hold('focus', false); });
    document.addEventListener('visibilitychange', () => hold('hidden', document.hidden));
    root.addEventListener('keydown', (ev) => {
      if (ev.key === 'ArrowLeft') { ev.preventDefault(); go(cur - 1); }
      if (ev.key === 'ArrowRight') { ev.preventDefault(); go(cur + 1); }
    });
    let x0 = null, y0 = null;
    root.addEventListener('touchstart', (ev) => { x0 = ev.touches[0].clientX; y0 = ev.touches[0].clientY; }, { passive: true });
    root.addEventListener('touchend', (ev) => {
      if (x0 === null) return;
      const dx = ev.changedTouches[0].clientX - x0;
      const dy = ev.changedTouches[0].clientY - y0;
      x0 = null;
      if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) go(cur + (dx < 0 ? 1 : -1));
    }, { passive: true });

    if (!reduce) root.classList.add('is-playing');
    go(0);
  });
});
