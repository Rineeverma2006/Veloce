(() => {
  const root = document.documentElement;
  const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const themeToggle = document.getElementById('theme-toggle');
  const applyTheme = (theme, persist = true) => {
    root.dataset.theme = theme === 'light' ? 'light' : 'dark';
    const light = root.dataset.theme === 'light';
    if (themeToggle) {
      themeToggle.setAttribute('aria-label', `Switch to ${light ? 'dark' : 'light'} theme`);
      themeToggle.innerHTML = `<i class="fa-solid fa-${light ? 'moon' : 'sun'}"></i><span>${light ? 'Dark' : 'Light'}</span>`;
    }
    document.querySelector('meta[name="theme-color"]')?.setAttribute('content', light ? '#eef1f4' : '#080a0e');
    if (persist) { try { localStorage.setItem('veloce-theme', root.dataset.theme); } catch (_) {} }
  };
  applyTheme(root.dataset.theme, false);
  themeToggle?.addEventListener('click', () => applyTheme(root.dataset.theme === 'light' ? 'dark' : 'light'));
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
