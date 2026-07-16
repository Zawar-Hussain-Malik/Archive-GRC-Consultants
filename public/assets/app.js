document.addEventListener('DOMContentLoaded', () => {
  const menuToggle = document.querySelector('[data-menu-toggle]');
  const siteNav = document.querySelector('[data-site-nav]');

  menuToggle?.addEventListener('click', () => {
    const isOpen = siteNav?.classList.toggle('is-open');
    menuToggle?.setAttribute('aria-expanded', String(Boolean(isOpen)));
  });

  siteNav?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => {
      siteNav.classList.remove('is-open');
      menuToggle?.setAttribute('aria-expanded', 'false');
    });
  });

  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const isPublicSite = document.body.matches('.consulting-home, .corporate-site');

  if (isPublicSite) {
    document.body.classList.add('motion-ready');

    document.querySelectorAll([
      '.home-hero',
      '.trust-strip',
      '.home-proof-strip',
      '.home-section',
      '.home-final-cta',
      '.corporate-hero',
      '.corp-section',
      '.corp-final-cta',
      '.corporate-page .page-header',
    ].join(',')).forEach((target) => target.setAttribute('data-motion-reveal', ''));

    document.querySelectorAll([
      '.assurance-brief',
      '.home-proof-strip__inner',
      '.service-list',
      '.why-points',
      '.framework-list',
      '.process-list',
      '.result-measures',
      '.service-index ol',
      '.framework-summary dl',
      '.decision-list',
      '.framework-tabs',
      '.output-list',
      '.evidence-list',
      '.service-lifecycle',
      '.evidence-process',
      '.feature-grid',
      '.card-grid',
      '.insight-list',
      '.standard-wheel',
      '.difference-grid',
      '.testimonial-grid',
      '.metric-strip',
      '.process-timeline',
    ].join(',')).forEach((group) => {
      Array.from(group.children).forEach((item, index) => {
        item.classList.add('motion-stagger-item');
        item.style.setProperty('--motion-order', String(Math.min(index, 5)));
      });
    });

    const navShell = document.querySelector('.nav-shell');
    let scrollFrame = null;
    const syncNavigation = () => {
      navShell?.classList.toggle('is-scrolled', window.scrollY > 24);
      scrollFrame = null;
    };
    const handleScroll = () => {
      if (scrollFrame === null) scrollFrame = window.requestAnimationFrame(syncNavigation);
    };

    syncNavigation();
    window.addEventListener('scroll', handleScroll, { passive: true });
  }

  const revealTargets = document.querySelectorAll('[data-reveal], [data-motion-reveal]');

  if (reduceMotion || !('IntersectionObserver' in window)) {
    revealTargets.forEach((target) => target.classList.add('is-visible'));
  } else {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { rootMargin: '0px 0px -12% 0px', threshold: 0.12 });

    revealTargets.forEach((target) => observer.observe(target));
  }

  const counters = isPublicSite
    ? document.querySelectorAll('.metric-strip strong, [data-countup]')
    : [];

  const animateCounter = (counter) => {
    if (counter.dataset.counted === 'true') return;

    const original = counter.dataset.countOriginal || counter.textContent.trim();
    const match = original.match(/-?\d[\d,]*(?:\.\d+)?/);
    counter.dataset.counted = 'true';

    if (!match || reduceMotion) {
      counter.textContent = original;
      return;
    }

    const target = Number(match[0].replaceAll(',', ''));
    if (!Number.isFinite(target)) return;

    const prefix = original.slice(0, match.index);
    const suffix = original.slice(match.index + match[0].length);
    const decimals = match[0].includes('.') ? match[0].split('.')[1].length : 0;
    const formatter = new Intl.NumberFormat(undefined, {
      minimumFractionDigits: decimals,
      maximumFractionDigits: decimals,
    });
    const duration = 1100;
    let startedAt = null;

    counter.dataset.countOriginal = original;
    counter.setAttribute('aria-label', original);
    counter.classList.add('is-counting');

    const tick = (timestamp) => {
      if (startedAt === null) startedAt = timestamp;
      const progress = Math.min((timestamp - startedAt) / duration, 1);
      const eased = 1 - Math.pow(1 - progress, 3);
      const value = decimals > 0 ? target * eased : Math.round(target * eased);
      counter.textContent = `${prefix}${formatter.format(value)}${suffix}`;

      if (progress < 1) {
        window.requestAnimationFrame(tick);
      } else {
        counter.textContent = original;
        counter.classList.remove('is-counting');
      }
    };

    window.requestAnimationFrame(tick);
  };

  if (counters.length) {
    if (reduceMotion || !('IntersectionObserver' in window)) {
      counters.forEach(animateCounter);
    } else {
      const counterObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            animateCounter(entry.target);
            counterObserver.unobserve(entry.target);
          }
        });
      }, { rootMargin: '0px 0px -8% 0px', threshold: 0.45 });

      counters.forEach((counter) => counterObserver.observe(counter));
    }
  }

  const adminToggle = document.querySelector('[data-admin-toggle]');
  const adminSidebar = document.querySelector('[data-admin-sidebar]');

  adminToggle?.addEventListener('click', () => {
    adminSidebar?.classList.toggle('is-open');
  });

  document.querySelectorAll('[data-section-editor]').forEach((editor) => {
    const typeSelect = editor.querySelector('[data-section-type]');
    const fieldGroups = editor.querySelectorAll('[data-section-fields]');

    const syncFields = () => {
      const type = typeSelect?.value;

      fieldGroups.forEach((group) => {
        const allowedTypes = group.dataset.sectionFields.split(',');
        group.hidden = !allowedTypes.includes(type);
      });
    };

    typeSelect?.addEventListener('change', syncFields);
    syncFields();
  });

  document.querySelectorAll('[data-content-picker]').forEach((picker) => {
    const buttons = picker.querySelectorAll('[data-pick]');
    const title = picker.querySelector('[data-pick-title]');
    const body = picker.querySelector('[data-pick-body]');
    const meta = picker.querySelector('[data-pick-meta]');
    const outputs = picker.querySelectorAll('[data-pick-output]');
    const link = picker.querySelector('[data-pick-link]');

    const activate = (button) => {
      buttons.forEach((item) => item.classList.toggle('is-active', item === button));
      if (title) title.textContent = button.dataset.title || '';
      if (body) body.textContent = button.dataset.body || '';
      if (meta) meta.textContent = button.dataset.meta || '';
      if (link && button.dataset.href) link.href = button.dataset.href;
      outputs.forEach((output, index) => {
        output.textContent = button.dataset[`out${index + 1}`] || '';
      });
    };

    buttons.forEach((button) => button.addEventListener('click', () => activate(button)));
    const initialButton = picker.querySelector('[data-pick].is-active') || buttons[0];
    if (initialButton) activate(initialButton);
  });
});
