/* Enhancements for the home page; native forms and links remain usable without JS. */
(() => {
  'use strict';
  document.querySelectorAll('[data-slider]').forEach(slider => {
    const track = slider.querySelector('.stay-slider-track');
    const prev = slider.querySelector('[data-slide="-1"]');
    const next = slider.querySelector('[data-slide="1"]');
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const sync = () => {
      const max = track.scrollWidth - track.clientWidth;
      prev.disabled = track.scrollLeft <= 2;
      next.disabled = track.scrollLeft >= max - 2;
      slider.classList.toggle('no-overflow', max <= 2);
    };
    [prev, next].forEach(button => button.addEventListener('click', () => {
      const item = track.firstElementChild;
      if (!item) return;
      const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
      track.scrollBy({left: Number(button.dataset.slide) * (item.getBoundingClientRect().width + gap), behavior: motion.matches ? 'auto' : 'smooth'});
    }));
    track.addEventListener('scroll', sync, {passive: true});
    if ('ResizeObserver' in window) new ResizeObserver(sync).observe(track);
    else window.addEventListener('resize', sync);
    let down = null, dragged = false;
    track.addEventListener('pointerdown', event => {
      if (event.pointerType !== 'mouse' || event.button !== 0 || event.target.closest('button,input,textarea')) return;
      down = {x: event.clientX, left: track.scrollLeft, id: event.pointerId};
      dragged = false;
    });
    track.addEventListener('pointermove', event => {
      if (!down || down.id !== event.pointerId) return;
      const dx = event.clientX - down.x;
      if (Math.abs(dx) > 7 && !dragged) { dragged = true; track.setPointerCapture(event.pointerId); track.classList.add('is-dragging'); }
      if (dragged) { event.preventDefault(); track.scrollLeft = down.left - dx; }
    });
    const release = () => { down = null; track.classList.remove('is-dragging'); };
    window.addEventListener('pointerup', release);
    track.addEventListener('pointercancel', release);
    track.addEventListener('dragstart', event => event.preventDefault());
    track.addEventListener('click', event => { if (dragged) { event.preventDefault(); event.stopPropagation(); dragged = false; } }, true);
    track.addEventListener('wheel', event => {
      if (Math.abs(event.deltaX) > 0 || !event.shiftKey) return;
      event.preventDefault(); track.scrollLeft += event.deltaY;
    }, {passive: false});
    sync();
  });
  document.querySelectorAll('[data-guests]').forEach(picker => {
    const adults = picker.querySelector('[name="nguoi_lon"]');
    const kids = picker.querySelector('[name="tre_em"]');
    const summary = picker.querySelector('[data-guest-summary]');
    const done = picker.querySelector('[data-guest-done]');
    const valid = () => {
      const a = Number(adults.value), k = Number(kids.value);
      kids.setCustomValidity(a + k > 12 ? 'Tổng số khách tối đa 12 người.' : '');
      summary.textContent = `${a} người lớn · ${k} trẻ em · 1 phòng`;
      picker.querySelectorAll('[data-step]').forEach(btn => {
        const input = btn.parentElement.querySelector('input');
        const n = Number(input.value), delta = Number(btn.dataset.step);
        btn.disabled = delta < 0 ? n <= Number(input.min) : n >= Number(input.max) || a + k >= 12;
      });
      return adults.checkValidity() && kids.checkValidity();
    };
    picker.querySelectorAll('[data-step]').forEach(btn => btn.addEventListener('click', () => {
      const input = btn.parentElement.querySelector('input');
      if (Number(btn.dataset.step) > 0) input.stepUp(); else input.stepDown();
      valid();
    }));
    [adults, kids].forEach(input => input.addEventListener('input', valid));
    done.addEventListener('click', () => { if (valid()) picker.open = false; else picker.querySelector('input:invalid')?.reportValidity(); });
    document.addEventListener('pointerdown', event => { if (picker.open && !picker.contains(event.target) && valid()) picker.open = false; });
    picker.addEventListener('keydown', event => { if (event.key === 'Escape' && valid()) { picker.open = false; picker.querySelector('summary').focus(); } });
    [adults, kids].forEach(input => input.addEventListener('invalid', () => { picker.open = true; }));
    valid();
  });
  async function copy(value) {
    if (navigator.clipboard && window.isSecureContext) { try { await navigator.clipboard.writeText(value); return true; } catch {} }
    const field = document.createElement('textarea'); field.value = value; field.setAttribute('readonly', ''); field.style.position = 'fixed'; field.style.opacity = '0'; document.body.appendChild(field); field.select();
    let ok = false; try { ok = document.execCommand('copy'); } catch {} field.remove(); return ok;
  }
  document.querySelectorAll('[data-copy]').forEach(button => button.addEventListener('click', async () => {
    const original = button.textContent; const ok = await copy(button.dataset.copy); button.textContent = ok ? 'Đã sao chép' : 'Hãy sao chép thủ công'; button.disabled = true;
    window.setTimeout(() => { button.textContent = original; button.disabled = false; }, 1800);
  }));
  document.querySelectorAll('[data-rating]').forEach(section => {
    const inputs = [...section.querySelectorAll('input[name="so_sao"]')];
    const sync = () => {
      const chosen = inputs.find(input => input.checked);
      inputs.forEach(input => input.closest('label').classList.toggle('filled', !!chosen && Number(input.value) <= Number(chosen.value)));
      if (chosen) section.querySelector('[data-rating-status]').textContent = `${chosen.value} sao – ${chosen.dataset.ratingLabel}`;
    };
    inputs.forEach(input => input.addEventListener('change', sync)); sync();
  });
  document.querySelectorAll('.stay-qr-image img').forEach(img => {
    const failed = () => { const note = img.parentElement.querySelector('[data-qr-failed]'); if (note) { img.hidden = true; note.hidden = false; } };
    img.addEventListener('error', failed); if (img.complete && img.naturalWidth === 0) failed();
  });
})();
