// Current administration and client portal interactions.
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

    if (window.location.hash.length > 1) {
      const anchorId = decodeURIComponent(window.location.hash.slice(1));
      const anchorTarget = document.getElementById(anchorId);

      if (anchorTarget) {
        window.requestAnimationFrame(() => {
          window.requestAnimationFrame(() => {
            anchorTarget.scrollIntoView({ block: 'start', behavior: 'auto' });
          });
        });
      }
    }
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

  document.querySelectorAll('[data-security-ecosystem]').forEach((ecosystem) => {
    const nodes = Array.from(ecosystem.querySelectorAll('[data-ecosystem-node]'));
    const lines = Array.from(ecosystem.querySelectorAll('[data-ecosystem-line]'));
    const detailTitle = ecosystem.querySelector('[data-ecosystem-detail-title]');
    const detailDescription = ecosystem.querySelector('[data-ecosystem-detail-description]');

    const activateCapability = (node) => {
      nodes.forEach((item) => {
        const active = item === node;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-pressed', String(active));
      });
      lines.forEach((line) => {
        line.classList.toggle('is-active', line.dataset.ecosystemLine === node.dataset.ecosystemId);
      });
      if (detailTitle) detailTitle.textContent = node.dataset.ecosystemTitle || '';
      if (detailDescription) detailDescription.textContent = node.dataset.ecosystemDescription || '';
    };

    nodes.forEach((node) => {
      node.addEventListener('pointerenter', () => activateCapability(node));
      node.addEventListener('focus', () => activateCapability(node));
      node.addEventListener('click', () => activateCapability(node));
    });

    if (nodes[0]) activateCapability(nodes[0]);
  });

  document.querySelectorAll('[data-service-orbit]').forEach((orbit) => {
    const nodes = Array.from(orbit.querySelectorAll('[data-service-node]'));
    const lines = Array.from(orbit.querySelectorAll('[data-service-line]'));
    const detailIndex = orbit.querySelector('[data-service-detail-index]');
    const detailTitle = orbit.querySelector('[data-service-detail-title]');
    const detailDescription = orbit.querySelector('[data-service-detail-description]');
    const detailLink = orbit.querySelector('[data-service-detail-link]');

    const activateService = (node) => {
      const serviceId = node.dataset.serviceId;

      nodes.forEach((item) => {
        item.classList.toggle('is-active', item.dataset.serviceId === serviceId);
      });
      lines.forEach((line) => {
        line.classList.toggle('is-active', line.dataset.serviceLine === serviceId);
      });

      if (detailIndex) detailIndex.textContent = node.dataset.serviceIndex || '';
      if (detailTitle) detailTitle.textContent = node.dataset.serviceTitle || '';
      if (detailDescription) detailDescription.textContent = node.dataset.serviceDescription || '';
      if (detailLink && node.dataset.serviceHref) {
        detailLink.href = node.dataset.serviceHref;
        detailLink.setAttribute('aria-label', `Explore ${node.dataset.serviceTitle || 'this service'}`);
      }
    };

    nodes.forEach((node) => {
      node.addEventListener('pointerenter', () => activateService(node));
      node.addEventListener('focus', () => activateService(node));
    });

    if (nodes[0]) activateService(nodes[0]);
  });

  document.querySelectorAll('[data-governance-lifecycle]').forEach((lifecycle) => {
    const nodes = Array.from(lifecycle.querySelectorAll('[data-lifecycle-node]'));
    const lines = Array.from(lifecycle.querySelectorAll('[data-lifecycle-line]'));
    const detailIndex = lifecycle.querySelector('[data-lifecycle-detail-index]');
    const detailTitle = lifecycle.querySelector('[data-lifecycle-detail-title]');
    const detailDescription = lifecycle.querySelector('[data-lifecycle-detail-description]');
    const detailService = lifecycle.querySelector('[data-lifecycle-detail-service]');
    const detailLink = lifecycle.querySelector('[data-lifecycle-detail-link]');

    const activateLifecycleStage = (node) => {
      const activeIndex = nodes.indexOf(node);
      const previousIndex = (activeIndex - 1 + nodes.length) % nodes.length;

      nodes.forEach((item) => {
        const active = item === node;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-pressed', String(active));
      });
      lines.forEach((line, index) => {
        line.classList.toggle('is-active', index === activeIndex || index === previousIndex);
      });

      if (detailIndex) detailIndex.textContent = `Stage ${node.dataset.lifecycleIndex || ''}`;
      if (detailTitle) detailTitle.textContent = node.dataset.lifecycleTitle || '';
      if (detailDescription) detailDescription.textContent = node.dataset.lifecycleDescription || '';
      if (detailService) detailService.textContent = node.dataset.lifecycleService || '';
      if (detailLink && node.dataset.lifecycleHref) {
        detailLink.href = node.dataset.lifecycleHref;
        detailLink.setAttribute('aria-label', `Explore ${node.dataset.lifecycleService || 'related consulting support'}`);
      }
    };

    nodes.forEach((node) => {
      node.addEventListener('pointerenter', () => activateLifecycleStage(node));
      node.addEventListener('focus', () => activateLifecycleStage(node));
      node.addEventListener('click', () => activateLifecycleStage(node));
    });

    if (nodes[0]) activateLifecycleStage(nodes[0]);
  });

  document.querySelectorAll('[data-coverage-explorer]').forEach((explorer) => {
    const standards = Array.from(explorer.querySelectorAll('[data-coverage-standard]'));
    const services = Array.from(explorer.querySelectorAll('[data-coverage-service]'));
    const lines = Array.from(explorer.querySelectorAll('[data-coverage-line]'));
    const detailType = explorer.querySelector('[data-coverage-detail-type]');
    const detailTitle = explorer.querySelector('[data-coverage-detail-title]');
    const detailDescription = explorer.querySelector('[data-coverage-detail-description]');
    const detailLink = explorer.querySelector('[data-coverage-detail-link]');

    const updateCoverageDetail = (item, type) => {
      if (detailType) detailType.textContent = type;
      if (detailTitle) detailTitle.textContent = item.dataset.coverageTitle || '';
      if (detailDescription) detailDescription.textContent = item.dataset.coverageDescription || '';
      if (detailLink && item.dataset.coverageHref) {
        detailLink.href = item.dataset.coverageHref;
        detailLink.setAttribute('aria-label', `Explore support for ${item.dataset.coverageTitle || 'this selection'}`);
      }
    };

    const activateCoverageStandard = (standard) => {
      const relations = (standard.dataset.coverageRelations || '').split(' ').filter(Boolean);
      standards.forEach((item) => {
        const active = item === standard;
        item.classList.toggle('is-active', active);
        item.classList.remove('is-related', 'is-dimmed');
        item.setAttribute('aria-pressed', String(active));
      });
      services.forEach((service) => {
        const related = relations.includes(service.dataset.coverageId);
        service.classList.toggle('is-related', related);
        service.classList.toggle('is-dimmed', !related);
        service.classList.remove('is-active');
        service.setAttribute('aria-pressed', 'false');
      });
      lines.forEach((line) => {
        line.classList.toggle('is-active', line.dataset.standardId === standard.dataset.coverageId);
      });
      updateCoverageDetail(standard, 'Selected framework');
    };

    const activateCoverageService = (service) => {
      const serviceId = service.dataset.coverageId;
      services.forEach((item) => {
        const active = item === service;
        item.classList.toggle('is-active', active);
        item.classList.remove('is-related', 'is-dimmed');
        item.setAttribute('aria-pressed', String(active));
      });
      standards.forEach((standard) => {
        const related = (standard.dataset.coverageRelations || '').split(' ').includes(serviceId);
        standard.classList.toggle('is-related', related);
        standard.classList.toggle('is-dimmed', !related);
        standard.classList.remove('is-active');
        standard.setAttribute('aria-pressed', 'false');
      });
      lines.forEach((line) => {
        line.classList.toggle('is-active', line.dataset.serviceId === serviceId);
      });
      updateCoverageDetail(service, 'Selected consulting service');
    };

    standards.forEach((standard) => {
      standard.addEventListener('pointerenter', () => activateCoverageStandard(standard));
      standard.addEventListener('focus', () => activateCoverageStandard(standard));
      standard.addEventListener('click', () => activateCoverageStandard(standard));
    });
    services.forEach((service) => {
      service.addEventListener('pointerenter', () => activateCoverageService(service));
      service.addEventListener('focus', () => activateCoverageService(service));
      service.addEventListener('click', () => activateCoverageService(service));
    });

    if (standards[0]) activateCoverageStandard(standards[0]);
  });

  document.querySelectorAll('[data-maturity-model]').forEach((model) => {
    const levels = Array.from(model.querySelectorAll('[data-maturity-level]'));
    const detailIndex = model.querySelector('[data-maturity-detail-index]');
    const detailTitle = model.querySelector('[data-maturity-detail-title]');
    const detailCharacteristics = model.querySelector('[data-maturity-detail-characteristics]');
    const detailRisk = model.querySelector('[data-maturity-detail-risk]');
    const detailNext = model.querySelector('[data-maturity-detail-next]');
    const detailService = model.querySelector('[data-maturity-detail-service]');
    const detailLink = model.querySelector('[data-maturity-detail-link]');

    const activateMaturityLevel = (level) => {
      levels.forEach((item) => {
        const active = item === level;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-selected', String(active));
        item.tabIndex = active ? 0 : -1;
      });
      if (detailIndex) detailIndex.textContent = `Level ${level.dataset.maturityIndex || ''}`;
      if (detailTitle) detailTitle.textContent = level.dataset.maturityTitle || '';
      if (detailCharacteristics) detailCharacteristics.textContent = level.dataset.maturityCharacteristics || '';
      if (detailRisk) detailRisk.textContent = level.dataset.maturityRisk || '';
      if (detailNext) detailNext.textContent = level.dataset.maturityNext || '';
      if (detailService) detailService.textContent = level.dataset.maturityService || '';
      if (detailLink && level.dataset.maturityHref) {
        detailLink.href = level.dataset.maturityHref;
        detailLink.setAttribute('aria-label', `Explore ${level.dataset.maturityService || 'the recommended next step'}`);
      }
    };

    levels.forEach((level, index) => {
      level.addEventListener('click', () => activateMaturityLevel(level));
      level.addEventListener('focus', () => activateMaturityLevel(level));
      level.addEventListener('keydown', (event) => {
        let targetIndex = null;
        if (event.key === 'ArrowRight' || event.key === 'ArrowDown') targetIndex = (index + 1) % levels.length;
        if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') targetIndex = (index - 1 + levels.length) % levels.length;
        if (event.key === 'Home') targetIndex = 0;
        if (event.key === 'End') targetIndex = levels.length - 1;
        if (targetIndex !== null) {
          event.preventDefault();
          levels[targetIndex].focus();
        }
      });
    });

    if (levels[0]) activateMaturityLevel(levels[0]);
  });

  document.querySelectorAll('[data-industry-transformation]').forEach((explorer) => {
    const tabs = Array.from(explorer.querySelectorAll('[data-industry-tab]'));
    const detailStandard = explorer.querySelector('[data-industry-detail-standard]');
    const detailTitle = explorer.querySelector('[data-industry-detail-title]');
    const detailSummary = explorer.querySelector('[data-industry-detail-summary]');
    const detailBefore = explorer.querySelector('[data-industry-detail-before]');
    const detailAfter = explorer.querySelector('[data-industry-detail-after]');
    const detailServices = explorer.querySelector('[data-industry-detail-services]');
    const detailLink = explorer.querySelector('[data-industry-detail-link]');

    const replaceList = (list, values) => {
      if (!list) return;
      list.replaceChildren(...values.map((value) => {
        const item = document.createElement('li');
        item.textContent = value;
        return item;
      }));
    };

    const activateIndustry = (tab) => {
      tabs.forEach((item) => {
        const active = item === tab;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-selected', String(active));
        item.tabIndex = active ? 0 : -1;
      });
      if (detailStandard) detailStandard.textContent = tab.dataset.industryStandard || '';
      if (detailTitle) detailTitle.textContent = tab.dataset.industryTitle || '';
      if (detailSummary) detailSummary.textContent = tab.dataset.industrySummary || '';
      replaceList(detailBefore, (tab.dataset.industryBefore || '').split('|').filter(Boolean));
      replaceList(detailAfter, (tab.dataset.industryAfter || '').split('|').filter(Boolean));
      if (detailServices) detailServices.textContent = (tab.dataset.industryServices || '').split('|').filter(Boolean).join(' · ');
      if (detailLink && tab.dataset.industryHref) {
        detailLink.href = tab.dataset.industryHref;
        detailLink.setAttribute('aria-label', `Read the ${tab.dataset.industryTitle || ''} case study`);
      }
    };

    tabs.forEach((tab, index) => {
      tab.addEventListener('click', () => activateIndustry(tab));
      tab.addEventListener('focus', () => activateIndustry(tab));
      tab.addEventListener('keydown', (event) => {
        let targetIndex = null;
        if (event.key === 'ArrowRight' || event.key === 'ArrowDown') targetIndex = (index + 1) % tabs.length;
        if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') targetIndex = (index - 1 + tabs.length) % tabs.length;
        if (event.key === 'Home') targetIndex = 0;
        if (event.key === 'End') targetIndex = tabs.length - 1;
        if (targetIndex !== null) {
          event.preventDefault();
          tabs[targetIndex].focus();
        }
      });
    });

    if (tabs[0]) activateIndustry(tabs[0]);
  });

  document.querySelectorAll('[data-certification-pathway]').forEach((pathway) => {
    const nodes = Array.from(pathway.querySelectorAll('[data-pathway-node]'));
    const detailIndex = pathway.querySelector('[data-pathway-detail-index]');
    const detailTitle = pathway.querySelector('[data-pathway-detail-title]');
    const detailDescription = pathway.querySelector('[data-pathway-detail-description]');
    const detailDeliverable = pathway.querySelector('[data-pathway-detail-deliverable]');
    const detailOutcome = pathway.querySelector('[data-pathway-detail-outcome]');

    const activateMilestone = (node) => {
      nodes.forEach((item) => {
        const active = item === node;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-pressed', String(active));
      });
      pathway.style.setProperty('--pathway-progress', node.dataset.pathwayProgress || '0');
      if (detailIndex) detailIndex.textContent = `Milestone ${node.dataset.pathwayIndex || ''}`;
      if (detailTitle) detailTitle.textContent = node.dataset.pathwayTitle || '';
      if (detailDescription) detailDescription.textContent = node.dataset.pathwayDescription || '';
      if (detailDeliverable) detailDeliverable.textContent = node.dataset.pathwayDeliverable || '';
      if (detailOutcome) detailOutcome.textContent = node.dataset.pathwayOutcome || '';
    };

    nodes.forEach((node) => {
      node.addEventListener('pointerenter', () => activateMilestone(node));
      node.addEventListener('focus', () => activateMilestone(node));
      node.addEventListener('click', () => activateMilestone(node));
    });

    if (nodes[0]) activateMilestone(nodes[0]);
  });

  document.querySelectorAll('[data-compliance-constellation]').forEach((constellation) => {
    const nodes = Array.from(constellation.querySelectorAll('[data-standard-node]'));
    const lines = Array.from(constellation.querySelectorAll('[data-constellation-line]'));
    const filters = Array.from(constellation.querySelectorAll('[data-constellation-filter]'));
    const detailCategory = constellation.querySelector('[data-standard-detail-category]');
    const detailTitle = constellation.querySelector('[data-standard-detail-title]');
    const detailPurpose = constellation.querySelector('[data-standard-detail-purpose]');
    const detailServices = constellation.querySelector('[data-standard-detail-services]');
    const detailLink = constellation.querySelector('[data-standard-detail-link]');

    const activateStandard = (node) => {
      const standardId = node.dataset.standardId;

      nodes.forEach((item) => {
        const active = item.dataset.standardId === standardId;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-pressed', String(active));
      });
      lines.forEach((line) => {
        line.classList.toggle('is-active', line.dataset.constellationLine === standardId);
      });

      if (detailCategory) detailCategory.textContent = node.dataset.standardCategory || '';
      if (detailTitle) detailTitle.textContent = node.dataset.standardTitle || '';
      if (detailPurpose) detailPurpose.textContent = node.dataset.standardPurpose || '';

      if (detailServices) {
        const services = (node.dataset.standardServices || '').split('|').filter(Boolean);
        detailServices.replaceChildren(...services.map((service) => {
          const item = document.createElement('li');
          item.textContent = service;
          return item;
        }));
      }

      if (detailLink && node.dataset.standardHref) {
        detailLink.href = node.dataset.standardHref;
        detailLink.setAttribute('aria-label', `Explore support for ${node.dataset.standardTitle || 'this standard'}`);
      }
    };

    const applyFilter = (filter) => {
      filters.forEach((button) => {
        const active = button === filter;
        button.classList.toggle('is-active', active);
        button.setAttribute('aria-pressed', String(active));
      });

      const category = filter.dataset.constellationFilter || 'all';
      nodes.forEach((node) => {
        const categories = (node.dataset.standardCategories || '').split(' ');
        node.hidden = category !== 'all' && !categories.includes(category);
      });
      lines.forEach((line) => {
        const categories = (line.dataset.standardCategories || '').split(' ');
        line.hidden = category !== 'all' && !categories.includes(category);
      });

      const firstVisible = nodes.find((node) => !node.hidden);
      if (firstVisible) activateStandard(firstVisible);
    };

    nodes.forEach((node) => {
      node.addEventListener('pointerenter', () => activateStandard(node));
      node.addEventListener('focus', () => activateStandard(node));
      node.addEventListener('click', () => activateStandard(node));
    });
    filters.forEach((filter) => filter.addEventListener('click', () => applyFilter(filter)));

    if (nodes[0]) activateStandard(nodes[0]);
  });

  document.querySelectorAll('[data-consulting-journey]').forEach((journey) => {
    const nodes = Array.from(journey.querySelectorAll('[data-journey-node]'));
    const detailIndex = journey.querySelector('[data-journey-detail-index]');
    const detailTitle = journey.querySelector('[data-journey-detail-title]');
    const detailDescription = journey.querySelector('[data-journey-detail-description]');
    const detailOutcome = journey.querySelector('[data-journey-detail-outcome]');

    const activateStage = (node) => {
      nodes.forEach((item) => {
        const active = item === node;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-pressed', String(active));
      });

      journey.style.setProperty('--journey-progress', node.dataset.journeyProgress || '0');
      if (detailIndex) detailIndex.textContent = `Stage ${node.dataset.journeyIndex || ''}`;
      if (detailTitle) detailTitle.textContent = node.dataset.journeyTitle || '';
      if (detailDescription) detailDescription.textContent = node.dataset.journeyDescription || '';
      if (detailOutcome) detailOutcome.textContent = node.dataset.journeyOutcome || '';
    };

    nodes.forEach((node) => {
      node.addEventListener('pointerenter', () => activateStage(node));
      node.addEventListener('focus', () => activateStage(node));
      node.addEventListener('click', () => activateStage(node));
    });

    if (nodes[0]) activateStage(nodes[0]);
  });

  const adminToggle = document.querySelector('[data-admin-toggle]');
  const adminSidebar = document.querySelector('[data-admin-sidebar]');

  adminToggle?.addEventListener('click', () => {
    adminSidebar?.classList.toggle('is-open');
  });

  const copyText = async (value, button) => {
    try {
      await navigator.clipboard.writeText(value);
      const original = button.textContent;
      button.textContent = 'Copied';
      window.setTimeout(() => { button.textContent = original; }, 1600);
    } catch {
      window.prompt('Copy this value:', value);
    }
  };

  document.querySelectorAll('[data-copy-target]').forEach((button) => {
    button.addEventListener('click', () => {
      const field = document.getElementById(button.dataset.copyTarget);
      if (field) copyText(field.value, button);
    });
  });

  document.querySelectorAll('[data-copy-invitation]').forEach((button) => {
    button.addEventListener('click', () => {
      const invitation = [
        'Your Achieve GRC Consultants client portal is ready.',
        `Portal: ${button.dataset.portalUrl}`,
        `Username: ${button.dataset.portalUsername}`,
        `Temporary password: ${button.dataset.portalPassword}`,
        'Please sign in and change your temporary password from the Security page.',
      ].join('\n');
      copyText(invitation, button);
    });
  });

  document.querySelectorAll('[data-copy-access]').forEach((button) => {
    button.addEventListener('click', () => {
      const details = [
        `Hello ${button.dataset.portalName},`,
        'Your Achieve GRC Consultants client portal access details are:',
        `Portal: ${button.dataset.portalUrl}`,
        `Username: ${button.dataset.portalUsername}`,
        'Use your current password. If you no longer have it, ask us to issue a new secure invitation.',
      ].join('\n');
      copyText(details, button);
    });
  });

  const initialiseSectionEditor = (editor) => {
    const typeSelect = editor.querySelector('[data-section-type]');
    const fieldGroups = editor.querySelectorAll('[data-section-fields]');
    const titleInput = editor.querySelector('input[name$="[title]"]');
    const summaryType = editor.querySelector('[data-section-summary-type]');
    const summaryTitle = editor.querySelector('[data-section-summary-title]');

    const syncFields = () => {
      const type = typeSelect?.value;

      fieldGroups.forEach((group) => {
        const allowedTypes = group.dataset.sectionFields.split(',');
        const shouldShow = allowedTypes.includes(type);
        group.hidden = !shouldShow;
        group.querySelectorAll('input, textarea, select').forEach((field) => {
          field.disabled = !shouldShow;
        });
      });

      if (summaryType && typeSelect) {
        summaryType.textContent = typeSelect.options[typeSelect.selectedIndex]?.text || 'Section';
      }
    };

    typeSelect?.addEventListener('change', syncFields);
    titleInput?.addEventListener('input', () => {
      if (summaryTitle) summaryTitle.textContent = titleInput.value.trim() || 'Untitled section';
    });
    syncFields();
  };

  document.querySelectorAll('[data-section-editor]').forEach(initialiseSectionEditor);

  const sectionStack = document.querySelector('[data-section-stack]');
  const sectionTemplate = document.querySelector('[data-section-template]');
  const addSectionButton = document.querySelector('[data-add-section]');
  let nextSectionIndex = sectionStack?.querySelectorAll('[data-section-editor]').length || 0;

  addSectionButton?.addEventListener('click', () => {
    if (!sectionStack || !sectionTemplate) return;

    const wrapper = document.createElement('div');
    wrapper.innerHTML = sectionTemplate.innerHTML.replaceAll('__INDEX__', String(nextSectionIndex));
    const editor = wrapper.firstElementChild;
    if (!editor) return;

    nextSectionIndex += 1;
    sectionStack.append(editor);
    initialiseSectionEditor(editor);
    editor.open = true;
    editor.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });

  // Global event delegation for dynamic repeater item add/remove buttons
  document.addEventListener('click', (event) => {
    const addButton = event.target.closest('[data-add-item]');
    if (addButton) {
      event.preventDefault();
      const repeaterKey = addButton.dataset.addItem;
      const panel = addButton.closest('.page-editor-subpanel, .settings-repeaters, .portal-panel') || document;

      const template = panel.querySelector(`[data-item-template="${repeaterKey}"]`);
      const repeaterContainer = panel.querySelector(`[data-repeater="${repeaterKey}"]`);

      if (template && repeaterContainer) {
        const existingItems = repeaterContainer.querySelectorAll('.page-item-grid, .client-inline-editor');
        const indices = Array.from(existingItems, (item) => {
          const name = item.querySelector('input[name], textarea[name], select[name]')?.name || '';
          const indexes = [...name.matchAll(/\[(\d+)\]/g)];
          return Number(indexes.at(-1)?.[1] ?? -1);
        });
        const nextItemIndex = Math.max(-1, ...indices) + 1;

        const wrapper = document.createElement('div');
        wrapper.innerHTML = template.innerHTML.replaceAll('__ITEM_INDEX__', String(nextItemIndex));
        const newItem = wrapper.firstElementChild;

        if (newItem) {
          newItem.querySelectorAll('input, textarea, select').forEach((field) => {
            field.disabled = false;
          });
          repeaterContainer.append(newItem);
          const firstInput = newItem.querySelector('input, textarea');
          if (firstInput) firstInput.focus();
        }
      }
      return;
    }

    const removeButton = event.target.closest('[data-remove-item]');
    if (removeButton) {
      event.preventDefault();
      removeButton.closest('.page-item-grid, .client-inline-editor')?.remove();
    }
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
