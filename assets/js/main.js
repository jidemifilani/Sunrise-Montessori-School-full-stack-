// Register the service worker for offline fallback + static asset caching (PWA support).
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => {
    navigator.serviceWorker.register('/sw.js').catch(() => { /* offline support is best-effort */ });
  });
}

// Cookie notice — shown once until dismissed (localStorage), never blocks the page.
const cookieBanner = document.getElementById('cookieBanner');
if (cookieBanner) {
  if (!localStorage.getItem('cookieNoticeDismissed')) cookieBanner.hidden = false;
  document.getElementById('cookieDismiss')?.addEventListener('click', () => {
    localStorage.setItem('cookieNoticeDismissed', '1');
    cookieBanner.hidden = true;
  });
}

// Accessibility toolbar — text size (rem-scaled <html> classes) and a reduced-risk
// high-contrast mode, both persisted via localStorage so they survive page loads.
(() => {
  const toggle = document.getElementById('a11yToggle');
  const panel = document.getElementById('a11yPanel');
  if (!toggle || !panel) return;
  const root = document.documentElement;
  const fsLevels = ['', 'a11y-fs-1', 'a11y-fs-2'];

  const applyFontLevel = level => {
    fsLevels.forEach(c => c && root.classList.remove(c));
    if (fsLevels[level]) root.classList.add(fsLevels[level]);
    localStorage.setItem('a11yFontLevel', level);
  };
  const applyContrast = on => {
    root.classList.toggle('a11y-contrast', on);
    document.getElementById('a11yContrast')?.setAttribute('aria-pressed', on ? 'true' : 'false');
    localStorage.setItem('a11yContrast', on ? '1' : '0');
  };

  let fontLevel = parseInt(localStorage.getItem('a11yFontLevel') || '0', 10);
  applyFontLevel(fontLevel);
  applyContrast(localStorage.getItem('a11yContrast') === '1');

  toggle.addEventListener('click', () => {
    const isHidden = panel.hidden;
    panel.hidden = !isHidden;
    toggle.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
  });
  document.addEventListener('click', e => {
    if (!panel.hidden && !panel.contains(e.target) && e.target !== toggle) panel.hidden = true;
  });
  document.getElementById('a11yFontUp')?.addEventListener('click', () => {
    fontLevel = Math.min(2, fontLevel + 1); applyFontLevel(fontLevel);
  });
  document.getElementById('a11yFontDown')?.addEventListener('click', () => {
    fontLevel = Math.max(0, fontLevel - 1); applyFontLevel(fontLevel);
  });
  document.getElementById('a11yContrast')?.addEventListener('click', () => {
    applyContrast(!root.classList.contains('a11y-contrast'));
  });
  document.getElementById('a11yReset')?.addEventListener('click', () => {
    fontLevel = 0; applyFontLevel(0); applyContrast(false);
  });
})();

// Sticky "Apply Now" bar — shown once the visitor has scrolled a bit, but only after
// they've already dealt with the cookie banner so the two never stack at the bottom.
(() => {
  const cta = document.getElementById('stickyCta');
  if (!cta) return;
  if (localStorage.getItem('stickyCtaDismissed') === '1') return;
  const reveal = () => {
    if (localStorage.getItem('cookieNoticeDismissed') && window.scrollY > 400) {
      cta.hidden = false;
      window.removeEventListener('scroll', reveal);
    }
  };
  window.addEventListener('scroll', reveal, { passive: true });
  document.getElementById('stickyCtaDismiss')?.addEventListener('click', () => {
    localStorage.setItem('stickyCtaDismissed', '1');
    cta.hidden = true;
  });
})();

// Site-wide alert banner — dismissible per alert ID, so a NEW alert always shows even
// to visitors who dismissed a previous one.
const siteAlert = document.getElementById('siteAlert');
if (siteAlert) {
  const alertId = siteAlert.dataset.alertId;
  if (localStorage.getItem('siteAlertDismissed') === alertId) {
    siteAlert.hidden = true;
  } else {
    document.getElementById('siteAlertDismiss')?.addEventListener('click', () => {
      localStorage.setItem('siteAlertDismissed', alertId);
      siteAlert.hidden = true;
    });
  }
}

// Mobile nav toggle
const t = document.getElementById('navToggle');
const n = document.getElementById('mainNav');
if (t && n) t.addEventListener('click', () => n.classList.toggle('open'));

// Copy-link share button on news articles.
document.querySelectorAll('.copy-link-btn').forEach(btn => {
  btn.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(btn.dataset.url);
      const original = btn.textContent;
      btn.textContent = 'Copied!';
      setTimeout(() => { btn.textContent = original; }, 2000);
    } catch (e) { /* clipboard unavailable (e.g. insecure context) — silently ignore */ }
  });
});

// Gallery lightbox — click/Enter a thumbnail to view it full-size with prev/next.
const galleryGrid = document.getElementById('galleryGrid');
const lightbox = document.getElementById('lightbox');
if (galleryGrid && lightbox) {
  const thumbs = Array.from(galleryGrid.querySelectorAll('img'));
  const lbImg = document.getElementById('lightboxImg');
  let current = 0;

  const show = i => {
    current = (i + thumbs.length) % thumbs.length;
    lbImg.src = thumbs[current].src;
    lbImg.alt = thumbs[current].alt;
  };
  const open = i => { show(i); lightbox.hidden = false; };
  const close = () => { lightbox.hidden = true; };

  thumbs.forEach((img, i) => {
    img.addEventListener('click', () => open(i));
    img.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(i); } });
  });
  document.getElementById('lightboxClose')?.addEventListener('click', close);
  document.getElementById('lightboxPrev')?.addEventListener('click', () => show(current - 1));
  document.getElementById('lightboxNext')?.addEventListener('click', () => show(current + 1));
  lightbox.addEventListener('click', e => { if (e.target === lightbox) close(); });
  document.addEventListener('keydown', e => {
    if (lightbox.hidden) return;
    if (e.key === 'Escape') close();
    if (e.key === 'ArrowLeft') show(current - 1);
    if (e.key === 'ArrowRight') show(current + 1);
  });
}

// Back-to-top button — appears after scrolling past one viewport height.
const backToTop = document.getElementById('backToTop');
if (backToTop) {
  window.addEventListener('scroll', () => { backToTop.hidden = window.scrollY < window.innerHeight; }, { passive: true });
  backToTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
}

// Animates a .num[data-count-to] element from 0 up to its target once, e.g. "1:8" or "100%".
function animateCount(el) {
  const target = parseInt(el.dataset.countTo, 10);
  if (!target || el.dataset.counted) return;
  el.dataset.counted = '1';
  const prefix = el.dataset.prefix || '';
  const suffix = el.dataset.suffix || '';
  const duration = 1200;
  const start = performance.now();
  function tick(now) {
    const progress = Math.min((now - start) / duration, 1);
    const value = Math.round(target * (1 - Math.pow(1 - progress, 3))); // ease-out cubic
    el.textContent = prefix + value + suffix;
    if (progress < 1) requestAnimationFrame(tick);
  }
  requestAnimationFrame(tick);
}

// Simple scroll reveal (also triggers the stats counter animation when it comes into view).
const els = document.querySelectorAll('.card, .news-item, .stats > div, .why-card, .testimonial');
if ('IntersectionObserver' in window) {
  els.forEach(e => { e.style.opacity = 0; e.style.transform = 'translateY(20px)'; e.style.transition = 'all .5s ease'; });
  const io = new IntersectionObserver(entries => entries.forEach(en => {
    if (en.isIntersecting) {
      en.target.style.opacity = 1;
      en.target.style.transform = 'none';
      en.target.querySelectorAll('.num[data-count-to]').forEach(animateCount);
      io.unobserve(en.target);
    }
  }), { threshold: .12 });
  els.forEach(e => io.observe(e));
}

// Dropdown tap support (mobile) + keyboard/aria support (all sizes).
// Visual reveal on keyboard focus is handled by :focus-within in CSS; this keeps
// aria-expanded in sync so screen readers announce open/closed state correctly.
document.querySelectorAll('.dropdown').forEach(drop => {
  const toggle = drop.querySelector('.drop-toggle');
  if (!toggle) return;
  toggle.setAttribute('aria-haspopup', 'true');
  toggle.setAttribute('aria-expanded', 'false');

  const setOpen = (isOpen) => {
    drop.classList.toggle('open', isOpen);
    toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
  };

  toggle.addEventListener('click', e => {
    if (window.innerWidth <= 860) {
      e.preventDefault();
      setOpen(!drop.classList.contains('open'));
    }
  });
  drop.addEventListener('focusin', () => setOpen(true));
  drop.addEventListener('focusout', e => {
    if (!drop.contains(e.relatedTarget)) setOpen(false);
  });
  drop.addEventListener('mouseenter', () => setOpen(true));
  drop.addEventListener('mouseleave', () => { if (window.innerWidth > 860) setOpen(false); });
});

// Homepage hero slider — auto-advances, pauses on hover, and supports manual dot nav.
// Slides can be an image (background-image, set inline) or a <video> — the same
// .hero-slide/.active crossfade applies to either.
(() => {
  const slides = document.querySelectorAll('.hero-slide');
  const dots = document.querySelectorAll('.hero-dot');
  if (!slides.length) return;
  let idx = 0;
  let timer;

  const show = i => {
    idx = (i + slides.length) % slides.length;
    slides.forEach((s, n) => s.classList.toggle('active', n === idx));
    dots.forEach((d, n) => d.classList.toggle('active', n === idx));
  };
  const start = () => { timer = setInterval(() => show(idx + 1), 5500); };
  const stop = () => clearInterval(timer);

  dots.forEach((d, n) => d.addEventListener('click', () => { show(n); stop(); start(); }));
  const hero = document.querySelector('.hero');
  if (hero) { hero.addEventListener('mouseenter', stop); hero.addEventListener('mouseleave', start); }
  start();
})();

// Interactive Campus Map — click a schematic room to show its description.
const campusMap = document.getElementById('campusMap');
const campusMapData = document.getElementById('campusMapData');
if (campusMap && campusMapData) {
  const data = JSON.parse(campusMapData.textContent);
  const info = document.getElementById('campusMapInfo');
  campusMap.querySelectorAll('.campus-spot').forEach(btn => {
    btn.addEventListener('click', () => {
      campusMap.querySelectorAll('.campus-spot').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const spot = data[btn.dataset.spot];
      if (spot && info) info.innerHTML = `<h3>${spot.label}</h3><p>${spot.desc}</p>`;
    });
  });
}

// Homepage "Environment & Classes" tabs
(() => {
  const tabs = document.querySelectorAll('.tab-btn');
  const panels = document.querySelectorAll('.tab-panel');
  if (!tabs.length) return;
  tabs.forEach(btn => btn.addEventListener('click', () => {
    tabs.forEach(b => { b.classList.remove('active'); b.setAttribute('aria-selected', 'false'); });
    panels.forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    btn.setAttribute('aria-selected', 'true');
    document.getElementById(btn.dataset.tab)?.classList.add('active');
  }));
})();
