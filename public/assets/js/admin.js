/**
 * NURA STUDIO — admin interface behaviour.
 *
 * Vanilla JS. Progressive enhancement: every destructive or async action has a
 * no-JS fallback (plain form post) so the dashboard stays usable without JS.
 */
(() => {
  'use strict';

  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
  const csrf = () => $('meta[name="csrf-token"]')?.getAttribute('content') || '';

  /* ------------------------------------------------------------ sidebar */
  const sidebar = $('#sidebar');
  const openSidebar = () => {
    sidebar?.classList.add('is-open');
    $$('[data-sidebar-close]').forEach((el) => el.removeAttribute('hidden'));
  };
  const closeSidebar = () => {
    sidebar?.classList.remove('is-open');
    $$('.sidebar-backdrop').forEach((el) => el.setAttribute('hidden', ''));
  };
  $$('[data-sidebar-open]').forEach((b) => b.addEventListener('click', openSidebar));
  $$('[data-sidebar-close]').forEach((b) => b.addEventListener('click', closeSidebar));

  /* ----------------------------------------------------------- user menu */
  $$('[data-menu]').forEach((menu) => {
    const toggle = $('[data-menu-toggle]', menu);
    const panel = $('[data-menu-panel]', menu);
    if (!toggle || !panel) return;
    toggle.addEventListener('click', (e) => {
      e.stopPropagation();
      const isHidden = panel.hasAttribute('hidden');
      $$('[data-menu-panel]').forEach((p) => p.setAttribute('hidden', ''));
      if (isHidden) panel.removeAttribute('hidden');
    });
  });
  document.addEventListener('click', (e) => {
    if (!e.target.closest('[data-menu]')) {
      $$('[data-menu-panel]').forEach((p) => p.setAttribute('hidden', ''));
    }
  });

  /* --------------------------------------------------------------- alerts */
  $$('[data-dismiss]').forEach((alert) => {
    $('button', alert)?.addEventListener('click', () => alert.remove());
  });

  /* ---------------------------------------------------------------- toasts */
  const toast = (message, type = '') => {
    const stack = $('#toasts');
    if (!stack) return;
    const el = document.createElement('div');
    el.className = `toast${type ? ` toast--${type}` : ''}`;
    el.textContent = message;
    stack.appendChild(el);
    setTimeout(() => el.remove(), 4200);
  };
  window.adminToast = toast;

  /* --------------------------------------------------------------- modals */
  $$('[data-modal-open]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const modal = document.getElementById(btn.dataset.modalOpen);
      modal?.classList.add('is-open');
      modal?.querySelector('input, textarea, select')?.focus();
    });
  });
  const closeModal = (modal) => modal?.classList.remove('is-open');
  $$('[data-modal-close]').forEach((btn) => btn.addEventListener('click', () => closeModal(btn.closest('.modal'))));
  $$('.modal').forEach((modal) => {
    modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(modal); });
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') { $$('.modal.is-open').forEach(closeModal); closeSidebar(); }
  });

  /* --------------------------------------------------- confirm destructive */
  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (form.matches('[data-confirm]') && !window.confirm(form.dataset.confirm)) {
      e.preventDefault();
    }
  });
  document.addEventListener('click', (e) => {
    const link = e.target.closest('a[data-confirm]');
    if (link && !window.confirm(link.dataset.confirm)) e.preventDefault();
  });

  /* -------------------------------------------------- async form handling */
  const spinnerClass = 'is-loading';
  document.addEventListener('submit', async (e) => {
    const form = e.target;
    if (!form.matches('form[data-ajax]')) return;
    e.preventDefault();
    const button = form.querySelector('[type="submit"]');
    button?.classList.add(spinnerClass);
    if (button) button.disabled = true;

    try {
      const response = await fetch(form.action, {
        method: form.method || 'POST',
        body: new FormData(form),
        headers: { 'X-CSRF-Token': csrf(), 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
        credentials: 'same-origin',
      });
      const data = await response.json().catch(() => ({}));
      if (!response.ok || data.ok === false) {
        toast(data.message || 'Something went wrong. Please try again.', 'error');
        return;
      }
      toast(data.message || 'Saved successfully.', 'success');
      if (data.redirect) {
        window.location.href = data.redirect;
        return;
      }
      if (form.dataset.ajax === 'reset') form.reset();
      document.dispatchEvent(new CustomEvent('admin:ajax-success', { detail: { form, data } }));
      if (data.reload) setTimeout(() => window.location.reload(), 500);
    } catch (err) {
      toast('Network error. Please check your connection.', 'error');
    } finally {
      button?.classList.remove(spinnerClass);
      if (button) button.disabled = false;
    }
  });

  /* ------------------------------------------------------ reorder buttons */
  $$('[data-reorder]').forEach((container) => {
    const url = container.dataset.reorder;
    const provider = container.dataset.reorderProvider || 'admin/reorder';
    const send = async (ids) => {
      try {
        const body = new URLSearchParams();
        body.set('_token', csrf());
        body.set('ids', ids.join(','));
        const res = await fetch(`${url.startsWith('http') ? url : ''}`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': csrf(), 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
          body: body.toString(),
          credentials: 'same-origin',
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.ok === false) throw new Error(data.message || 'Reorder failed');
        toast('Order saved.', 'success');
      } catch (err) {
        toast(err.message || 'Could not save the new order.', 'error');
      }
    };
    const currentIds = () => $$('[data-id]', container).map((row) => row.dataset.id);
    $$('[data-move="up"], [data-move="down"]', container).forEach((btn) => {
      btn.addEventListener('click', () => {
        const row = btn.closest('[data-id]');
        if (!row) return;
        const sibling = btn.dataset.move === 'up' ? row.previousElementSibling : row.nextElementSibling;
        if (!sibling) return;
        if (btn.dataset.move === 'up') row.parentNode.insertBefore(row, sibling);
        else row.parentNode.insertBefore(sibling, row);
        send(currentIds());
      });
    });
  });

  /* --------------------------------------------------------------- slugify */
  $$('[data-slug-source]').forEach((source) => {
    const target = document.getElementById(source.dataset.slugSource);
    if (!target || target.value.trim() !== '') return;
    let touched = false;
    target.addEventListener('input', () => { touched = true; });
    source.addEventListener('blur', () => {
      if (touched && target.value.trim() !== '') return;
      const base = target.dataset.slugBase || '';
      const slug = source.value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
      if (slug) target.value = base + slug;
    });
  });

  /* ---------------------------------------------------------- media picker */
  $$('[data-media-pick]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const field = document.querySelector(btn.dataset.mediaPick);
      const value = window.prompt('Paste a media path or https:// URL (browse the media library for exact paths):', field?.value || '');
      if (value !== null && field) {
        field.value = value.trim();
        field.dispatchEvent(new Event('change', { bubbles: true }));
      }
    });
  });
  $$('[data-media-preview]').forEach((input) => {
    const img = document.querySelector(input.dataset.mediaPreview);
    if (!img) return;
    const update = () => {
      const v = input.value.trim();
      if (v) { img.src = v.startsWith('http') || v.startsWith('/') ? v : `/uploads/${v}`; img.style.display = ''; }
      else { img.style.display = 'none'; }
    };
    input.addEventListener('change', update);
  });

  /* -------------------------------------------------------------- file input label */
  $$('input[type="file"][data-file-label]').forEach((input) => {
    input.addEventListener('change', () => {
      const label = document.getElementById(input.dataset.fileLabel);
      if (label) label.textContent = input.files?.length ? Array.from(input.files).map((f) => f.name).join(', ') : 'No file selected';
    });
  });

  /* -------------------------------------------------------- copy to clipboard */
  $$('[data-copy]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(btn.dataset.copy);
        toast('Copied to clipboard.', 'success');
      } catch {
        toast('Copy failed — select the text manually.', 'error');
      }
    });
  });

  /* ------------------------------------------------- char counter textareas */
  $$('textarea[data-maxlength]').forEach((area) => {
    const max = parseInt(area.dataset.maxlength, 10);
    if (!max) return;
    const counter = document.createElement('div');
    counter.className = 'form-hint text-right';
    area.insertAdjacentElement('afterend', counter);
    const update = () => { counter.textContent = `${area.value.length} / ${max}`; };
    area.addEventListener('input', update);
    update();
  });

  /* ------------------------------------------------------- unsaved changes guard */
  let dirty = false;
  $$('form[data-guard]').forEach((form) => {
    $$('input, textarea, select', form).forEach((input) => {
      input.addEventListener('change', () => { dirty = true; });
    });
    form.addEventListener('submit', () => { dirty = false; });
  });
  window.addEventListener('beforeunload', (e) => {
    if (dirty) { e.preventDefault(); e.returnValue = ''; }
  });

  /* --------------------------------------------- section live preview (iframe) */
  const previewFrame = $('#section-preview');
  if (previewFrame) {
    let timer = null;
    const refresh = () => {
      clearTimeout(timer);
      timer = setTimeout(() => {
        const base = previewFrame.dataset.src || '';
        previewFrame.src = `${base}${base.includes('?') ? '&' : '?'}t=${Date.now()}`;
      }, 700);
    };
    $$('[data-preview-trigger]').forEach((el) => el.addEventListener('input', refresh));
  }
})();
