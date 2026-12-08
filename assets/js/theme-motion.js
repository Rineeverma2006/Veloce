(() => {
  const root = document.documentElement;
  root.dataset.theme = 'dark';
  try { localStorage.removeItem('veloce-theme'); } catch (_) {}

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
