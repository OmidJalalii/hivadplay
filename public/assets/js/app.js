document.addEventListener('DOMContentLoaded', () => {
  const nav = document.querySelector('[data-nav]');
  document.querySelector('[data-nav-toggle]')?.addEventListener('click', () => nav?.classList.toggle('open'));

  const filters = document.querySelector('[data-filter-panel]');
  document.querySelector('[data-filter-open]')?.addEventListener('click', () => filters?.classList.add('open'));
  document.querySelector('[data-filter-close]')?.addEventListener('click', () => filters?.classList.remove('open'));

  const wizard = document.querySelector('[data-wizard]');
  if (wizard) {
    let current = 1;
    const steps = [...wizard.querySelectorAll('[data-step]')];
    const indicators = [...document.querySelectorAll('[data-stepper] > div')];
    const prev = wizard.querySelector('[data-prev]');
    const next = wizard.querySelector('[data-next]');
    const submit = wizard.querySelector('[data-submit]');
    const show = () => {
      steps.forEach((step, index) => step.classList.toggle('active', index === current - 1));
      indicators.forEach((item, index) => item.classList.toggle('active', index <= current - 1));
      prev.disabled = current === 1;
      next.hidden = current === steps.length;
      submit.hidden = current !== steps.length;
      window.scrollTo({ top: wizard.offsetTop - 110, behavior: 'smooth' });
    };
    next.addEventListener('click', () => {
      const currentStep = steps[current - 1];
      const required = [...currentStep.querySelectorAll('[required]')];
      if (!required.every(input => input.reportValidity())) return;
      if (current === 3 && !currentStep.querySelector('input[type=checkbox]:checked')) {
        alert(document.documentElement.lang === 'fa' ? 'حداقل یک مسیر همکاری را انتخاب کنید.' : 'Select at least one collaboration path.');
        return;
      }
      current = Math.min(steps.length, current + 1); show();
    });
    prev.addEventListener('click', () => { current = Math.max(1, current - 1); show(); });
  }

  const roleForm = document.querySelector('[data-role-form]');
  if (roleForm) {
    const syncRole = () => {
      const role = roleForm.querySelector('input[name="role"]:checked')?.value;
      roleForm.querySelectorAll('[data-for-role]').forEach(field => {
        const show = field.dataset.forRole === role;
        field.hidden = !show;
        field.querySelectorAll('input,select').forEach(input => input.required = show);
      });
    };
    roleForm.querySelectorAll('input[name="role"]').forEach(input => input.addEventListener('change', syncRole));
    syncRole();
  }

  document.querySelector('[data-media-input]')?.addEventListener('change', event => {
    const preview = document.querySelector('[data-media-preview]');
    preview.innerHTML = '';
    [...event.target.files].forEach(file => {
      const url = URL.createObjectURL(file);
      const node = document.createElement(file.type.startsWith('video/') ? 'video' : 'img');
      node.src = url;
      if (node.tagName === 'VIDEO') { node.controls = true; node.muted = true; }
      preview.appendChild(node);
    });
  });

  document.querySelectorAll('[data-placement-gallery]').forEach(gallery => {
    gallery.querySelectorAll('[data-media-source]').forEach(button => button.addEventListener('click', () => {
      gallery.querySelector(':scope > img, :scope > video')?.remove();
      const node = document.createElement(button.dataset.mediaType === 'video' ? 'video' : 'img');
      node.src = button.dataset.mediaSource;
      if (node.tagName === 'VIDEO') { node.controls = true; node.muted = true; node.playsInline = true; }
      gallery.prepend(node);
    }));
  });

  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const reveals = document.querySelectorAll('[data-reveal]');
  if (reduceMotion || !('IntersectionObserver' in window)) {
    reveals.forEach(item => item.classList.add('is-visible'));
  } else {
    const revealObserver = new IntersectionObserver(entries => entries.forEach(entry => {
      if (entry.isIntersecting) { entry.target.classList.add('is-visible'); revealObserver.unobserve(entry.target); }
    }), { threshold: 0.12 });
    reveals.forEach(item => revealObserver.observe(item));
  }

  document.querySelectorAll('[data-counter]').forEach(counter => {
    const target = Number(counter.dataset.counter || 0);
    const start = () => {
      const startedAt = performance.now();
      const tick = now => {
        const progress = Math.min((now - startedAt) / 900, 1);
        counter.textContent = Math.round(target * (1 - Math.pow(1 - progress, 3))).toLocaleString(document.documentElement.lang === 'fa' ? 'fa-IR' : 'en-US') + '+';
        if (progress < 1) requestAnimationFrame(tick);
      };
      requestAnimationFrame(tick);
    };
    if (reduceMotion) { counter.textContent = target.toLocaleString() + '+'; return; }
    const observer = new IntersectionObserver(entries => entries.forEach(entry => {
      if (entry.isIntersecting) { start(); observer.disconnect(); }
    }), { threshold: .5 });
    observer.observe(counter);
  });

  document.querySelectorAll('[data-parallax-root]').forEach(root => {
    if (reduceMotion) return;
    root.addEventListener('pointermove', event => {
      const rect = root.getBoundingClientRect();
      const x = (event.clientX - rect.left) / rect.width - .5;
      const y = (event.clientY - rect.top) / rect.height - .5;
      root.querySelectorAll('[data-parallax]').forEach(item => {
        const amount = Number(item.dataset.parallax || 8);
        item.style.translate = `${x * amount}px ${y * amount}px`;
      });
    });
    root.addEventListener('pointerleave', () => root.querySelectorAll('[data-parallax]').forEach(item => item.style.translate = '0 0'));
  });

  document.querySelectorAll('.game-hotspot').forEach(hotspot => hotspot.addEventListener('click', () => hotspot.classList.toggle('active')));
});

