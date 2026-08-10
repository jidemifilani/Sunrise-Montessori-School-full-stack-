// Mobile nav toggle
const t = document.getElementById('navToggle');
const n = document.getElementById('mainNav');
if (t && n) t.addEventListener('click', () => n.classList.toggle('open'));

// Simple scroll reveal
const els = document.querySelectorAll('.card, .news-item, .stats > div, .why-card, .testimonial');
if ('IntersectionObserver' in window) {
  els.forEach(e => { e.style.opacity = 0; e.style.transform = 'translateY(20px)'; e.style.transition = 'all .5s ease'; });
  const io = new IntersectionObserver(entries => entries.forEach(en => {
    if (en.isIntersecting) { en.target.style.opacity = 1; en.target.style.transform = 'none'; io.unobserve(en.target); }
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
