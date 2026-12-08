(() => {
  const root = document.documentElement;
  const button = document.getElementById('theme-toggle');
  const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const setTheme = (theme) => {
    const selected = theme === 'light' ? 'light' : 'dark';
    root.dataset.theme = selected;
    try { localStorage.setItem('veloce-theme', selected); } catch (_) {}
    if (button) {
      const light = selected === 'light';
      button.innerHTML = `<i class="fa-solid fa-${light ? 'moon' : 'sun'}"></i>`;
      button.setAttribute('aria-label', light ? 'Switch to dark theme' : 'Switch to light theme');
      button.title = light ? 'Switch to dark theme' : 'Switch to light theme';
    }
  };
  setTheme(root.dataset.theme || 'dark');
  button?.addEventListener('click', () => setTheme(root.dataset.theme === 'dark' ? 'light' : 'dark'));

  if (prefersReduced || !window.gsap || !window.ScrollTrigger) return;
  gsap.registerPlugin(ScrollTrigger);
  gsap.utils.toArray('.section h3,.page-hero h1').forEach((el) => {
    if (el.querySelector('.type-char')) return;
    gsap.from(el, { y: 24, opacity: 0, duration: .7, ease: 'power3.out', scrollTrigger: { trigger: el, start: 'top 92%', once: true } });
  });
  gsap.utils.toArray('.section p,.form-card p,.page-hero p,.review p,.service-card p').forEach((el) => {
    if (el.closest('.help-bot')) return;
    gsap.from(el, { y: 14, opacity: 0, duration: .65, ease: 'power2.out', scrollTrigger: { trigger: el, start: 'top 94%', once: true } });
  });
  gsap.utils.toArray('.moment-feature img,.detail-main-image,.login-visual').forEach((el) => {
    gsap.fromTo(el, { scale: 1.045 }, { scale: 1, duration: 1.15, ease: 'power2.out', scrollTrigger: { trigger: el, start: 'top 92%', once: true } });
  });
})();
