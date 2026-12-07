(() => {
  // Marca que el JS está activo; el CSS solo oculta lo animado si existe esta clase.
  document.documentElement.classList.add('js');

  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Revelado suave al hacer scroll.
  const reveal = (el) => el.classList.add('is-visible');
  const revealElements = document.querySelectorAll('[data-reveal]');
  if (reduceMotion || !('IntersectionObserver' in window)) {
    revealElements.forEach(reveal);
  } else {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          reveal(entry.target);
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    revealElements.forEach((el) => observer.observe(el));
  }

  // Contadores animados accesibles. El HTML ya tiene valor final.
  const counters = document.querySelectorAll('[data-counter]');
  if (!reduceMotion && 'IntersectionObserver' in window) {
    const counterObserver = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        const el = entry.target;
        const end = Number(el.dataset.counter || el.textContent || 0);
        const start = Number(el.textContent.replace(/[^\d.-]/g, '')) || 0;
        const duration = 900;
        const t0 = performance.now();
        const tick = (now) => {
          const progress = Math.min((now - t0) / duration, 1);
          const value = Math.round(start + (end - start) * progress);
          el.textContent = String(value);
          if (progress < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
        counterObserver.unobserve(el);
      });
    }, { threshold: 0.4 });
    counters.forEach((el) => counterObserver.observe(el));
  }

  // Pestañas de roles.
  const tabs = Array.from(document.querySelectorAll('[role="tab"]'));
  const panels = Array.from(document.querySelectorAll('[role="tabpanel"]'));
  const activateTab = (id) => {
    tabs.forEach((tab) => {
      const selected = tab.getAttribute('aria-controls') === id;
      tab.setAttribute('aria-selected', selected ? 'true' : 'false');
      tab.tabIndex = selected ? 0 : -1;
    });
    panels.forEach((panel) => { panel.hidden = panel.id !== id; });
  };

  tabs.forEach((tab, index) => {
    tab.addEventListener('click', () => activateTab(tab.getAttribute('aria-controls')));
    tab.addEventListener('keydown', (event) => {
      let next = null;
      if (event.key === 'ArrowRight') next = tabs[(index + 1) % tabs.length];
      if (event.key === 'ArrowLeft') next = tabs[(index - 1 + tabs.length) % tabs.length];
      if (event.key === 'Home') next = tabs[0];
      if (event.key === 'End') next = tabs[tabs.length - 1];
      if (next) {
        event.preventDefault();
        next.focus();
        activateTab(next.getAttribute('aria-controls'));
      }
    });
  });

  // Luz que sigue al puntero en tarjetas.
  if (!reduceMotion) {
    document.querySelectorAll('.feature-card, .role-card, .tech-grid article').forEach((card) => {
      card.addEventListener('pointermove', (event) => {
        const rect = card.getBoundingClientRect();
        const x = ((event.clientX - rect.left) / rect.width) * 100;
        const y = ((event.clientY - rect.top) / rect.height) * 100;
        card.style.setProperty('--mx', `${x}%`);
        card.style.setProperty('--my', `${y}%`);
      });
    });
  }
})();
