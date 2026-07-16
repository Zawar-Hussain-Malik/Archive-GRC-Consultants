document.addEventListener("DOMContentLoaded", () => {
  const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  setupMenu();
  setupCursorGlow(reduceMotion);
  setupReveal(reduceMotion);
  setupTilt(reduceMotion);
  setupCanvasNetworks(reduceMotion);
  setupContentPickers();
  setupMaturityRange();
});

function setupMenu() {
  const menuButton = document.querySelector("[data-menu-button]");
  const nav = document.querySelector("[data-lab-nav]");

  menuButton?.addEventListener("click", () => {
    const isOpen = nav?.classList.toggle("is-open");
    menuButton.setAttribute("aria-expanded", String(Boolean(isOpen)));
  });
}

function setupCursorGlow(reduceMotion) {
  const orb = document.querySelector(".cursor-orb");
  if (!orb || reduceMotion) return;

  let x = window.innerWidth / 2;
  let y = window.innerHeight / 2;
  let targetX = x;
  let targetY = y;

  window.addEventListener("pointermove", (event) => {
    targetX = event.clientX;
    targetY = event.clientY;
    document.documentElement.style.setProperty("--mx", `${targetX}px`);
    document.documentElement.style.setProperty("--my", `${targetY}px`);
  }, { passive: true });

  const animate = () => {
    x += (targetX - x) * 0.12;
    y += (targetY - y) * 0.12;
    orb.style.transform = `translate3d(${x - 160}px, ${y - 160}px, 0)`;
    requestAnimationFrame(animate);
  };

  animate();
}

function setupReveal(reduceMotion) {
  const targets = document.querySelectorAll("[data-reveal]");
  if (reduceMotion || !("IntersectionObserver" in window)) {
    targets.forEach((target) => target.classList.add("is-visible"));
    return;
  }

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add("is-visible");
        observer.unobserve(entry.target);
      }
    });
  }, { rootMargin: "0px 0px -12% 0px", threshold: 0.12 });

  targets.forEach((target) => observer.observe(target));
}

function setupTilt(reduceMotion) {
  if (reduceMotion) return;

  document.querySelectorAll(".tilt-card").forEach((card) => {
    card.addEventListener("pointermove", (event) => {
      const rect = card.getBoundingClientRect();
      const x = (event.clientX - rect.left) / rect.width - 0.5;
      const y = (event.clientY - rect.top) / rect.height - 0.5;
      card.style.transform = `rotateX(${y * -5}deg) rotateY(${x * 7}deg) translateY(-3px)`;
    });

    card.addEventListener("pointerleave", () => {
      card.style.transform = "";
    });
  });
}

function setupCanvasNetworks(reduceMotion) {
  document.querySelectorAll("[data-network-canvas]").forEach((canvas) => {
    const context = canvas.getContext("2d");
    if (!context) return;

    const state = {
      nodes: [],
      width: 0,
      height: 0,
      pointer: { x: 0, y: 0, active: false },
      mode: canvas.dataset.networkCanvas || "default",
    };

    const resize = () => {
      const rect = canvas.getBoundingClientRect();
      const dpr = Math.min(window.devicePixelRatio || 1, 2);
      state.width = rect.width;
      state.height = rect.height;
      canvas.width = Math.max(1, Math.floor(rect.width * dpr));
      canvas.height = Math.max(1, Math.floor(rect.height * dpr));
      context.setTransform(dpr, 0, 0, dpr, 0, 0);
      state.nodes = createNodes(state.width, state.height, state.mode);
      drawNetwork(context, state);
    };

    canvas.closest(".hero, .standards-orbit, .service-compass")?.addEventListener("pointermove", (event) => {
      const rect = canvas.getBoundingClientRect();
      state.pointer.x = event.clientX - rect.left;
      state.pointer.y = event.clientY - rect.top;
      state.pointer.active = true;
    }, { passive: true });

    canvas.closest(".hero, .standards-orbit, .service-compass")?.addEventListener("pointerleave", () => {
      state.pointer.active = false;
    });

    window.addEventListener("resize", resize);
    resize();

    if (reduceMotion) return;

    const tick = () => {
      state.nodes.forEach((node) => {
        node.x += node.vx;
        node.y += node.vy;

        if (node.x < 0 || node.x > state.width) node.vx *= -1;
        if (node.y < 0 || node.y > state.height) node.vy *= -1;
      });

      drawNetwork(context, state);
      requestAnimationFrame(tick);
    };

    tick();
  });
}

function createNodes(width, height, mode) {
  const count = mode === "dense" ? 36 : 26;
  const nodes = [];

  for (let index = 0; index < count; index += 1) {
    nodes.push({
      x: Math.random() * width,
      y: Math.random() * height,
      vx: (Math.random() - 0.5) * 0.32,
      vy: (Math.random() - 0.5) * 0.32,
      r: 2 + Math.random() * 2.8,
    });
  }

  return nodes;
}

function drawNetwork(context, state) {
  context.clearRect(0, 0, state.width, state.height);

  const lineDistance = state.mode === "dense" ? 170 : 135;

  for (let i = 0; i < state.nodes.length; i += 1) {
    for (let j = i + 1; j < state.nodes.length; j += 1) {
      const a = state.nodes[i];
      const b = state.nodes[j];
      const distance = Math.hypot(a.x - b.x, a.y - b.y);

      if (distance < lineDistance) {
        context.globalAlpha = (1 - distance / lineDistance) * 0.38;
        context.strokeStyle = "#0b67c2";
        context.lineWidth = 1;
        context.beginPath();
        context.moveTo(a.x, a.y);
        context.lineTo(b.x, b.y);
        context.stroke();
      }
    }
  }

  if (state.pointer.active) {
    state.nodes.forEach((node) => {
      const distance = Math.hypot(node.x - state.pointer.x, node.y - state.pointer.y);
      if (distance < 190) {
        context.globalAlpha = (1 - distance / 190) * 0.62;
        context.strokeStyle = "#1597a5";
        context.lineWidth = 1.4;
        context.beginPath();
        context.moveTo(node.x, node.y);
        context.lineTo(state.pointer.x, state.pointer.y);
        context.stroke();
      }
    });
  }

  state.nodes.forEach((node, index) => {
    context.globalAlpha = 0.75;
    context.fillStyle = index % 5 === 0 ? "#f0ad36" : index % 3 === 0 ? "#1597a5" : "#0b67c2";
    context.beginPath();
    context.arc(node.x, node.y, node.r, 0, Math.PI * 2);
    context.fill();
  });

  context.globalAlpha = 1;
}

function setupContentPickers() {
  document.querySelectorAll("[data-content-picker]").forEach((picker) => {
    const buttons = picker.querySelectorAll("[data-pick]");
    const title = picker.querySelector("[data-pick-title]");
    const body = picker.querySelector("[data-pick-body]");
    const meta = picker.querySelector("[data-pick-meta]");
    const outputs = picker.querySelectorAll("[data-pick-output]");
    const link = picker.querySelector("[data-pick-link]");

    const activate = (button) => {
      buttons.forEach((item) => item.classList.toggle("is-active", item === button));
      if (title) title.textContent = button.dataset.title || "";
      if (body) body.textContent = button.dataset.body || "";
      if (meta) meta.textContent = button.dataset.meta || "";
      if (link && button.dataset.href) link.href = button.dataset.href;
      outputs.forEach((output, index) => {
        output.textContent = button.dataset[`out${index + 1}`] || output.textContent;
      });
    };

    buttons.forEach((button) => {
      button.addEventListener("click", () => activate(button));
    });

    const initialButton = picker.querySelector('[data-pick].is-active') || buttons[0];
    if (initialButton) activate(initialButton);
  });
}

function setupMaturityRange() {
  document.querySelectorAll("[data-maturity-range]").forEach((range) => {
    const panel = range.closest("[data-maturity-panel]");
    if (!panel) return;

    const title = panel.querySelector("[data-maturity-title]");
    const body = panel.querySelector("[data-maturity-body]");
    const meta = panel.querySelector("[data-maturity-meta]");

    const stages = [
      {
        title: "Gap Assessment",
        meta: "First clarity",
        body: "Best when the organisation knows a framework matters but does not yet know what is missing, weak, duplicated, or urgent.",
      },
      {
        title: "Risk Documentation",
        meta: "Control structure",
        body: "Best when registers, obligations, actions, and control evidence need to become easier to maintain and explain.",
      },
      {
        title: "Implementation Support",
        meta: "Build the working system",
        body: "Best when policies, procedures, forms, owners, and review routines need to move from scattered files into day-to-day use.",
      },
      {
        title: "Internal Audit",
        meta: "Test readiness",
        body: "Best before external review, so findings and corrective actions are visible while there is still time to improve.",
      },
      {
        title: "Certification Support",
        meta: "Audit calm",
        body: "Best when dates are close and the team needs evidence packs, owner briefing, and support responding to findings.",
      },
      {
        title: "Ongoing Maintenance",
        meta: "Keep it alive",
        body: "Best after certification or review, when the system needs a rhythm so evidence stays current between audits.",
      },
    ];

    const sync = () => {
      const stage = stages[Number(range.value)] || stages[0];
      if (title) title.textContent = stage.title;
      if (body) body.textContent = stage.body;
      if (meta) meta.textContent = stage.meta;
      panel.style.setProperty("--stage", range.value);
    };

    range.addEventListener("input", sync);
    sync();
  });
}
