/**
 * NURA PORTFOLIO — public site behaviours
 * Vanilla ES2015+, no build step, progressive enhancement only.
 */
(function () {
  'use strict';

  const onReady = (fn) => document.readyState !== 'loading' ? fn() : document.addEventListener('DOMContentLoaded', fn);

  /* ---------------------------------------------------------------------
   * Header scroll state + progress bar + back-to-top
   * ------------------------------------------------------------------- */
  function initScroll() {
    const header = document.querySelector('.site-header');
    const toTop = document.querySelector('.to-top');
    const progress = document.querySelector('.scroll-progress');

    const update = () => {
      const y = window.scrollY || document.documentElement.scrollTop;
      if (header) header.classList.toggle('is-scrolled', y > 8);
      if (toTop) toTop.classList.toggle('is-visible', y > 600);
      if (progress) {
        const height = document.documentElement.scrollHeight - window.innerHeight;
        progress.style.width = height > 0 ? (y / height) * 100 + '%' : '0%';
      }
    };
    window.addEventListener('scroll', update, { passive: true });
    update();

    if (toTop) {
      toTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    }
  }

  /* ---------------------------------------------------------------------
   * Mobile navigation drawer
   * ------------------------------------------------------------------- */
  function initMobileNav() {
    const toggle = document.querySelector('[data-nav-toggle]');
    const drawer = document.querySelector('.mobile-nav');
    if (!toggle || !drawer) return;

    const open = () => {
      drawer.classList.add('is-open');
      document.body.style.overflow = 'hidden';
      toggle.setAttribute('aria-expanded', 'true');
      const first = drawer.querySelector('a, button');
      if (first) first.focus();
    };
    const close = () => {
      drawer.classList.remove('is-open');
      document.body.style.overflow = '';
      toggle.setAttribute('aria-expanded', 'false');
    };

    toggle.addEventListener('click', open);
    drawer.querySelectorAll('[data-nav-close]').forEach((el) => el.addEventListener('click', close));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
  }

  /* ---------------------------------------------------------------------
   * Scroll reveal
   * ------------------------------------------------------------------- */
  function initReveal() {
    const items = document.querySelectorAll('[data-reveal]');
    if (!items.length) return;
    if (!('IntersectionObserver' in window)) {
      items.forEach((el) => el.classList.add('is-visible'));
      return;
    }
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });

    items.forEach((el, i) => {
      const delay = el.dataset.revealDelay || (i % 4) * 60;
      el.style.transitionDelay = delay + 'ms';
      observer.observe(el);
    });
  }

  /* ---------------------------------------------------------------------
   * Animated statistics counters
   * ------------------------------------------------------------------- */
  function initCounters() {
    const els = document.querySelectorAll('[data-count]');
    if (!els.length) return;

    const animate = (el) => {
      const raw = el.dataset.count || '';
      const target = parseFloat(raw.replace(/[^0-9.]/g, ''));
      if (isNaN(target)) { el.textContent = raw; return; }
      const suffix = el.dataset.suffix || '';
      const decimals = (raw.split('.')[1] || '').length;
      const duration = 1400;
      const start = performance.now();
      const step = (now) => {
        const p = Math.min((now - start) / duration, 1);
        const eased = 1 - Math.pow(1 - p, 3);
        el.textContent = (target * eased).toFixed(decimals) + suffix;
        if (p < 1) requestAnimationFrame(step);
        else el.textContent = target.toFixed(decimals) + suffix;
      };
      requestAnimationFrame(step);
    };

    if (!('IntersectionObserver' in window)) { els.forEach(animate); return; }
    const obs = new IntersectionObserver((entries) => {
      entries.forEach((e) => { if (e.isIntersecting) { animate(e.target); obs.unobserve(e.target); } });
    }, { threshold: 0.4 });
    els.forEach((el) => obs.observe(el));
  }

  /* ---------------------------------------------------------------------
   * Skill bars
   * ------------------------------------------------------------------- */
  function initSkillBars() {
    const bars = document.querySelectorAll('.skill__fill[data-level]');
    if (!bars.length) return;
    const fill = (bar) => {
      const level = Math.max(0, Math.min(100, parseInt(bar.dataset.level, 10) || 0));
      setTimeout(() => { bar.style.width = level + '%'; }, 80);
    };
    if (!('IntersectionObserver' in window)) { bars.forEach(fill); return; }
    const obs = new IntersectionObserver((entries) => {
      entries.forEach((e) => { if (e.isIntersecting) { fill(e.target); obs.unobserve(e.target); } });
    }, { threshold: 0.25 });
    bars.forEach((b) => obs.observe(b));
  }

  /* ---------------------------------------------------------------------
   * Project filters
   * ------------------------------------------------------------------- */
  function initFilters() {
    const bar = document.querySelector('[data-filter-bar]');
    if (!bar) return;
    const buttons = bar.querySelectorAll('[data-filter]');
    const cards = document.querySelectorAll('[data-project-category]');

    buttons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const filter = btn.dataset.filter;
        buttons.forEach((b) => b.classList.toggle('is-active', b === btn));
        cards.forEach((card) => {
          const match = filter === 'all' || card.dataset.projectCategory.split(',').includes(filter);
          card.style.display = match ? '' : 'none';
          if (match) {
            card.classList.remove('is-visible');
            void card.offsetWidth;
            card.classList.add('is-visible');
          }
        });
        const url = new URL(window.location.href);
        if (filter === 'all') url.searchParams.delete('category'); else url.searchParams.set('category', filter);
        history.replaceState({}, '', url);
      });
    });
  }

  /* ---------------------------------------------------------------------
   * Contact form: client-side validation + AJAX submit
   * ------------------------------------------------------------------- */
  function initContactForm() {
    const form = document.querySelector('[data-ajax-form]');
    if (!form) return;
    const status = form.querySelector('[data-form-status]');
    const submitBtn = form.querySelector('[type="submit"]');

    const setError = (field, message) => {
      const wrap = field.closest('.form-field');
      if (!wrap) return;
      let msg = wrap.querySelector('.field-error');
      if (!msg) {
        msg = document.createElement('span');
        msg.className = 'field-error form-hint';
        msg.style.color = 'var(--danger)';
        wrap.appendChild(msg);
      }
      msg.textContent = message || '';
      field.style.borderColor = message ? 'var(--danger)' : '';
    };

    const validate = (field) => {
      if (field.hasAttribute('required') && !field.value.trim()) { setError(field, 'This field is required.'); return false; }
      if (field.type === 'email' && field.value && !/^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/.test(field.value)) { setError(field, 'Enter a valid email address.'); return false; }
      setError(field, '');
      return true;
    };

    form.querySelectorAll('input, textarea, select').forEach((field) => {
      field.addEventListener('blur', () => validate(field));
    });

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      let valid = true;
      form.querySelectorAll('input, textarea, select').forEach((field) => {
        if (field.type !== 'hidden' && field.type !== 'submit' && !field.hasAttribute('data-no-validate')) {
          if (!validate(field)) valid = false;
        }
      });
      const honeypot = form.querySelector('[name="website"]');
      if (!valid) return;

      const original = submitBtn ? submitBtn.innerHTML : '';
      if (submitBtn) { submitBtn.disabled = true; submitBtn.innerHTML = 'Sending…'; }

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
          body: new FormData(form)
        });
        const data = await response.json().catch(() => ({}));
        if (response.ok && data.ok) {
          form.reset();
          showStatus('success', data.message || 'Thank you — your message has been received.');
        } else {
          const message = data.message || 'Something went wrong. Please try again.';
          showStatus('error', message);
          if (data.errors) {
            Object.keys(data.errors).forEach((name) => {
              const field = form.querySelector('[name="' + name + '"]');
              if (field) setError(field, data.errors[name]);
            });
          }
        }
      } catch (err) {
        showStatus('error', 'Network error. Please check your connection and try again.');
      } finally {
        if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = original; }
      }
    });

    function showStatus(type, message) {
      if (!status) return;
      status.className = 'alert alert--' + (type === 'success' ? 'success' : 'error');
      status.innerHTML = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="' + (type === 'success' ? 'm8 12 3 3 5-6' : 'M12 8v5M12 16h.01') + '"/></svg><span>' + message.replace(/[<>&]/g, '') + '</span>';
      status.hidden = false;
      status.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  }

  /* ---------------------------------------------------------------------
   * Newsletter form
   * ------------------------------------------------------------------- */
  function initNewsletter() {
    document.querySelectorAll('[data-newsletter]').forEach((form) => {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const note = form.parentElement.querySelector('[data-newsletter-status]');
        const btn = form.querySelector('button');
        if (btn) btn.disabled = true;
        try {
          const res = await fetch(form.action, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: new FormData(form) });
          const data = await res.json().catch(() => ({}));
          if (note) { note.hidden = false; note.textContent = data.message || 'Thank you for subscribing.'; note.style.color = data.ok ? 'var(--accent-soft)' : '#fca5a5'; }
          if (data.ok) form.reset();
        } catch (err) {
          if (note) { note.hidden = false; note.textContent = 'Network error. Try again.'; note.style.color = '#fca5a5'; }
        } finally {
          if (btn) btn.disabled = false;
        }
      });
    });
  }

  /* ---------------------------------------------------------------------
   * Copy-to-clipboard (contact details)
   * ------------------------------------------------------------------- */
  function initCopy() {
    document.querySelectorAll('[data-copy]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        try {
          await navigator.clipboard.writeText(btn.dataset.copy);
          const original = btn.dataset.label || btn.textContent;
          btn.textContent = 'Copied!';
          setTimeout(() => { btn.textContent = original; }, 1600);
        } catch (e) { /* clipboard unavailable */ }
      });
    });
  }

  /* ---------------------------------------------------------------------
   * FAQ accordion (single open)
   * ------------------------------------------------------------------- */
  function initFaq() {
    const items = document.querySelectorAll('.faq-item');
    items.forEach((item) => {
      item.addEventListener('toggle', () => {
        if (item.open) {
          items.forEach((other) => { if (other !== item) other.open = false; });
        }
      });
    });
  }

  /* ---------------------------------------------------------------------
   * Lazy background images
   * ------------------------------------------------------------------- */
  function initLazyBg() {
    document.querySelectorAll('[data-bg]').forEach((el) => {
      const src = el.dataset.bg;
      if (!src) return;
      const img = new Image();
      img.onload = () => { el.style.backgroundImage = 'url("' + src + '")'; };
      img.src = src;
    });
  }

  onReady(() => {
    initScroll();
    initMobileNav();
    initReveal();
    initCounters();
    initSkillBars();
    initFilters();
    initContactForm();
    initNewsletter();
    initCopy();
    initFaq();
    initLazyBg();
  });
})();
