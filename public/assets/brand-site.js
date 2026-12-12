(() => {
  const selectExclusive = (buttons, selected) => {
    buttons.forEach((button) => {
      const active = button === selected;
      button.classList.toggle('is-active', active);
      if (button.hasAttribute('aria-selected')) button.setAttribute('aria-selected', String(active));
      if (button.hasAttribute('aria-pressed')) button.setAttribute('aria-pressed', String(active));
    });
  };

  const bindTabs = (root, buttonSelector, panelSelector, buttonKey, panelKey) => {
    if (!root) return;
    const buttons = [...root.querySelectorAll(buttonSelector)];
    const panels = [...root.querySelectorAll(panelSelector)];
    buttons.forEach((button) => button.addEventListener('click', () => {
      const target = button.dataset[buttonKey];
      selectExclusive(buttons, button);
      panels.forEach((panel) => {
        const active = panel.dataset[panelKey] === target;
        panel.hidden = !active;
        panel.classList.toggle('is-active', active);
      });
    }));
  };

  const revealItems = [...document.querySelectorAll('[data-reveal]')];
  if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      });
    }, { threshold: 0.14 });
    revealItems.forEach((item) => observer.observe(item));
  } else {
    revealItems.forEach((item) => item.classList.add('is-visible'));
  }

  document.querySelectorAll('[data-framework-directory]').forEach((directory) => {
    const filters = [...directory.querySelectorAll('[data-framework-filter]')];
    const records = [...directory.querySelectorAll('[data-framework-record]')];
    const empty = directory.querySelector('[data-framework-empty]');

    filters.forEach((filter) => filter.addEventListener('click', () => {
      const category = filter.dataset.frameworkFilter;
      selectExclusive(filters, filter);
      let visible = 0;
      records.forEach((record) => {
        const matches = category === 'all' || record.dataset.categories.split(/\s+/).includes(category);
        record.hidden = !matches;
        if (matches) visible += 1;
      });
      if (empty) empty.hidden = visible > 0;
    }));

    records.forEach((record) => {
      const toggle = record.querySelector('[data-framework-toggle]');
      toggle?.addEventListener('click', () => {
        const willOpen = !record.classList.contains('is-open');
        records.forEach((item) => {
          item.classList.remove('is-open');
          item.querySelector('[data-framework-toggle]')?.setAttribute('aria-expanded', 'false');
        });
        if (willOpen) {
          record.classList.add('is-open');
          toggle.setAttribute('aria-expanded', 'true');
        }
      });
    });
  });

  document.querySelectorAll('[data-framework-map]').forEach((map) => {
    const buttons = [...map.querySelectorAll('[data-map-framework]')];
    buttons.forEach((button) => button.addEventListener('click', () => selectExclusive(buttons, button)));
  });

  document.querySelectorAll('[data-pdca]').forEach((cycle) => {
    const buttons = [...cycle.querySelectorAll('[data-pdca-step]')];
    buttons.forEach((button) => button.addEventListener('click', () => selectExclusive(buttons, button)));
  });

  bindTabs(document.querySelector('[data-service-explorer]'), '[data-service-tab]', '[data-service-panel]', 'serviceTab', 'servicePanel');
  bindTabs(document.querySelector('[data-pdca-studio]'), '[data-pdca-studio-tab]', '[data-pdca-studio-panel]', 'pdcaStudioTab', 'pdcaStudioPanel');
  bindTabs(document.querySelector('[data-story-tabs]'), '[data-story-tab]', '[data-story-panel]', 'storyTab', 'storyPanel');
  bindTabs(document.querySelector('[data-partner-steps]'), '[data-partner-step]', '[data-partner-panel]', 'partnerStep', 'partnerPanel');

  document.querySelectorAll('[data-principle-panels]').forEach((root) => {
    const panels = [...root.querySelectorAll('[data-principle-panel]')];
    panels.forEach((panel) => panel.addEventListener('click', () => {
      panels.forEach((item) => {
        const active = item === panel;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-expanded', String(active));
      });
    }));
  });

  document.querySelectorAll('[data-enquiry-builder]').forEach((builder) => {
    const steps = [...builder.querySelectorAll('[data-enquiry-step]')];
    const progress = [...builder.querySelectorAll('[data-enquiry-go]')];
    const showStep = (step) => {
      steps.forEach((panel) => { panel.hidden = Number(panel.dataset.enquiryStep) !== step; });
      progress.forEach((button) => button.classList.toggle('is-active', Number(button.dataset.enquiryGo) === step));
      builder.dataset.currentStep = String(step);
    };

    const validateNeeds = () => {
      const service = builder.querySelector('input[name="service"]:checked');
      const framework = builder.querySelector('select[name="framework"]');
      const message = builder.querySelector('textarea[name="message"]');
      const selectionError = builder.querySelector('[data-enquiry-selection-error]');
      if (!service && !framework?.value) {
        if (selectionError) selectionError.hidden = false;
        builder.querySelector('.ag-service-choices')?.classList.add('has-error');
        builder.querySelector('input[name="service"]')?.focus();
        return false;
      }
      if (selectionError) selectionError.hidden = true;
      if (!message?.value.trim() || message.value.trim().length < 5) {
        message?.setCustomValidity('Please describe your goals in at least five characters.');
        message?.reportValidity();
        message?.focus();
        return false;
      }
      message.setCustomValidity('');
      return true;
    };
    builder.querySelector('textarea[name="message"]')?.addEventListener('input', (event) => event.target.setCustomValidity(''));
    progress.forEach((button) => button.addEventListener('click', () => {
      const step = Number(button.dataset.enquiryGo);
      if (step === 2 && !validateNeeds()) { showStep(1); return; }
      showStep(step);
    }));
    builder.querySelector('[data-enquiry-next]')?.addEventListener('click', () => {
      if (!validateNeeds()) return;
      showStep(2);
      builder.querySelector('input[name="name"]')?.focus();
    });
    builder.querySelector('form')?.addEventListener('submit', (event) => {
      const form = event.currentTarget;
      if (!validateNeeds()) { event.preventDefault(); showStep(1); return; }
      if (!form.checkValidity()) {
        event.preventDefault();
        const invalid = form.querySelector(':invalid');
        showStep(Number(invalid?.closest('[data-enquiry-step]')?.dataset.enquiryStep || 2));
        form.reportValidity();
      }
    });
    builder.querySelector('[data-enquiry-back]')?.addEventListener('click', () => showStep(1));
    builder.querySelectorAll('.ag-service-choices label').forEach((label) => {
      label.addEventListener('click', () => {
        builder.querySelectorAll('.ag-service-choices label').forEach((item) => item.classList.remove('is-selected'));
        label.classList.add('is-selected');
        builder.querySelector('.ag-service-choices')?.classList.remove('has-error');
      });
    });
    showStep(Number(builder.dataset.startStep || 1));
  });
})();
