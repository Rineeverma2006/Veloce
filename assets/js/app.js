(() => {
  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
  const prefersReducedMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Google Maps Search links work without an API key; the pickup field stays
  // free-form so any neighbourhood, landmark or airport can be requested.
  function updateMapLink(inputId, cityId, linkId) {
    const input = $('#' + inputId), city = $('#' + cityId), link = $('#' + linkId);
    if (!input || !link) return;
    const update = () => {
      const cityName = city?.selectedOptions?.[0]?.textContent?.trim();
      const query = [input.value.trim(), cityName && cityName !== 'All cities' && cityName !== 'Choose a city' ? cityName : '', 'India'].filter(Boolean).join(', ');
      link.href = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(query);
    };
    input.addEventListener('input', update);
    city?.addEventListener('change', update);
    update();
  }
  updateMapLink('home-area', 'home-city', 'home-map-link');
  updateMapLink('filter-pickup-area', 'filter-city', 'fleet-map-link');

  document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-save-car]');
    if (!button) return;
    button.disabled = true;
    try {
      const response = await fetch(button.dataset.wishlistUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({
          car_id: Number(button.dataset.saveCar),
          csrf: document.querySelector('meta[name="csrf-token"]')?.content || ''
        })
      });
      const result = await response.json();
      if (response.status === 401 && result.redirect) {
        location.href = result.redirect;
        return;
      }
      if (!response.ok) throw new Error(result.message || 'Could not update saved cars.');
      button.classList.toggle('is-saved', result.saved);
      button.setAttribute('aria-pressed', String(result.saved));
      button.setAttribute('aria-label', result.saved ? 'Remove saved car' : 'Save car');
      button.innerHTML = `<i class="fa-${result.saved ? 'solid' : 'regular'} fa-heart" aria-hidden="true"></i>`;
      if (document.querySelector('.saved-car-grid') && !result.saved) button.closest('.car-card')?.remove();
    } catch (error) {
      window.alert(error.message || 'Could not update saved cars.');
    } finally {
      button.disabled = false;
    }
  });

  // Live city directory search is kept in the shared asset so it remains
  // available even when browsers block page-level inline scripts.
  const citySearch = $('#city-directory-search');
  const cityGrid = $('#city-directory-grid');
  const citySuggestions = $('#city-search-suggestions');
  const cityEmpty = $('#city-no-results');
  const cityStatus = $('#city-search-status');
  if (citySearch && cityGrid && citySuggestions) {
    const cityCards = $$('.city-directory-card', cityGrid);
    const normalizeCity = (value) => String(value || '').normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('en-IN').trim();
    const filterCities = () => {
      const query = normalizeCity(citySearch.value);
      const matches = [];
      cityCards.forEach((card) => {
        const name = $('h2', card)?.textContent || '';
        const state = $('.city-card-copy .eyebrow', card)?.textContent || '';
        if (!query || normalizeCity(`${name} ${state} ${card.dataset.city}`).includes(query)) {
          card.hidden = false;
          if (query) matches.push({ card, name, state });
        } else card.hidden = true;
      });
      if (cityEmpty) cityEmpty.classList.toggle('d-none', !query || matches.length > 0);
      if (cityStatus) cityStatus.textContent = query
        ? `${matches.length} ${matches.length === 1 ? 'city' : 'cities'} found for “${citySearch.value.trim()}”`
        : `${cityCards.length} city guides ready to explore`;
      citySuggestions.replaceChildren();
      if (!query) {
        citySuggestions.hidden = true;
        citySearch.setAttribute('aria-expanded', 'false');
        return;
      }
      matches.slice(0, 7).forEach(({ card, name, state }) => {
        const link = document.createElement('a');
        link.href = card.href;
        link.setAttribute('role', 'option');
        const icon = document.createElement('i');
        icon.className = 'fa-solid fa-location-dot';
        icon.setAttribute('aria-hidden', 'true');
        const copy = document.createElement('span');
        const title = document.createElement('strong');
        title.textContent = name;
        const subtitle = document.createElement('small');
        subtitle.textContent = state || 'India';
        copy.append(title, subtitle);
        link.append(icon, copy);
        citySuggestions.append(link);
      });
      if (!matches.length) {
        const note = document.createElement('div');
        note.className = 'city-search-empty';
        note.textContent = `No city found for “${citySearch.value.trim()}”. Try another city or state.`;
        citySuggestions.append(note);
      }
      citySuggestions.hidden = false;
      citySearch.setAttribute('aria-expanded', 'true');
    };
    citySearch.addEventListener('input', filterCities);
    citySearch.addEventListener('search', filterCities);
    citySearch.addEventListener('focus', () => { if (citySearch.value.trim()) filterCities(); });
    citySearch.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        citySuggestions.hidden = true;
        citySearch.setAttribute('aria-expanded', 'false');
      } else if (event.key === 'Enter' && !citySuggestions.hidden) {
        const first = $('a', citySuggestions);
        if (first) { event.preventDefault(); first.click(); }
      }
    });
    document.addEventListener('click', (event) => {
      if (!event.target.closest('.city-search-wrap')) {
        citySuggestions.hidden = true;
        citySearch.setAttribute('aria-expanded', 'false');
      }
    });
    if (citySearch.value.trim()) filterCities();
  }

  // Release the preloader as soon as HTML is ready, not after remote images finish loading.
  let preloaderDone = false;
  const finishPreloader = () => {
    if (preloaderDone) return;
    preloaderDone = true;
    const loader = $('#preloader');
    if (loader) {
      loader.classList.add('loaded');
      setTimeout(() => loader.remove(), 350);
    }
    document.body.classList.add('ready');
  };
  document.addEventListener('DOMContentLoaded', finishPreloader, { once: true });
  setTimeout(finishPreloader, 1400);

  document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.target || link.hasAttribute('download') || prefersReducedMotion) return;
    const target = new URL(link.href, location.href);
    if (target.origin !== location.origin || target.pathname !== location.pathname || target.search === location.search || target.hash) return;
    const veil = $('#cloud-transition');
    if (!veil || veil.classList.contains('active')) return;
    event.preventDefault();
    try { sessionStorage.setItem('veloce-cloud-arrive', '1'); } catch (_) {}
    veil.classList.add('active');
    setTimeout(() => { location.assign(target.href); }, 520);
  });
  window.addEventListener('scroll', () => $('.site-nav')?.classList.toggle('scrolled', scrollY > 35), { passive: true });
  if (window.AOS) AOS.init({ duration: 800, once: true, offset: 60 });
  if (window.gsap && !prefersReducedMotion) {
    gsap.registerPlugin(ScrollTrigger);
    gsap.utils.toArray('[data-reveal]').forEach((node) => gsap.from(node, {
      y: 30, opacity: 0, duration: 0.8,
      scrollTrigger: { trigger: node, start: 'top 88%' }
    }));
    if ($('.hero-photo')) gsap.to('.hero-photo', {
      yPercent: 10, ease: 'none', scrollTrigger: { trigger: '.hero', scrub: true }
    });
    gsap.utils.toArray('.stat strong[data-count]').forEach((node) => ScrollTrigger.create({
      trigger: node, start: 'top 90%', once: true,
      onEnter: () => gsap.to({ value: 0 }, {
        value: Number(node.dataset.count) || 0, duration: 1.5, ease: 'power2.out',
        onUpdate() { node.textContent = Math.round(this.targets()[0].value).toLocaleString('en-IN'); }
      })
    }));
  }

  // Fleet filters always read their own input, especially city, and cancel stale requests.
  const fleetGrid = $('#fleet-grid');
  if (fleetGrid) {
    let filterTimer;
    let activeRequest;
    const filterInputs = [
      '#filter-search', '#filter-type', '#filter-transmission', '#filter-fuel', '#filter-seats',
      '#filter-price', '#filter-sort', '#filter-city', '#filter-start-at',
      '#filter-end-at', '#filter-host-rating', '#filter-delivery', '#filter-rental-type'
    ].map((selector) => $(selector)).filter(Boolean);

    async function loadFleet() {
      activeRequest?.abort();
      activeRequest = new AbortController();
      fleetGrid.setAttribute('aria-busy', 'true');
      fleetGrid.innerHTML = '<div class="skeleton"></div><div class="skeleton"></div><div class="skeleton"></div>';
      const params = new URLSearchParams({
        q: $('#filter-search')?.value.trim() || '',
        type: $('#filter-type')?.value || '',
        transmission: $('#filter-transmission')?.value || '',
        fuel: $('#filter-fuel')?.value || '',
        seats: $('#filter-seats')?.value || '',
        max_price: $('#filter-price')?.value || '100000',
        sort: $('#filter-sort')?.value || 'price_asc',
        city: $('#filter-city')?.value || '',
        start_at: $('#filter-start-at')?.value || '',
        end_at: $('#filter-end-at')?.value || '',
        pickup_area: $('#filter-pickup-area')?.value.trim() || '',
        host_rating: $('#filter-host-rating')?.value || '0',
        delivery: $('#filter-delivery')?.checked ? '1' : '',
        rental_type: $('#filter-rental-type')?.value || new URLSearchParams(location.search).get('rental_type') || 'daily'
      });
      if ($('#filter-price') && $('#price-value')) {
        $('#price-value').textContent = '₹' + Number($('#filter-price').value).toLocaleString('en-IN');
      }
      try {
        const endpoint = fleetGrid.dataset.api || 'api/cars.php';
        const response = await fetch(endpoint + '?' + params, {
          headers: { Accept: 'application/json' }, signal: activeRequest.signal
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Could not load the fleet.');
        fleetGrid.innerHTML = result.html || `<div class="empty-state">${result.message || 'No cars match. Try widening your search.'}</div>`;
        const count = $('#result-count');
        if (count) count.textContent = `${result.count || 0} cars shown`;
      } catch (error) {
        if (error.name === 'AbortError') return;
        fleetGrid.innerHTML = `<div class="empty-state">${error.message || 'Could not load the fleet. Please retry.'}</div>`;
      } finally {
        fleetGrid.removeAttribute('aria-busy');
      }
    }
    const scheduleFleetLoad = () => {
      clearTimeout(filterTimer);
      filterTimer = setTimeout(loadFleet, 220);
    };
    filterInputs.forEach((input) => {
      input.addEventListener('input', scheduleFleetLoad);
      input.addEventListener('change', scheduleFleetLoad);
    });
    loadFleet();
  }

  // If a Commons landmark file has moved, use the destination's Wikipedia lead
  // image as a per-city fallback rather than repeating one generic city photo.
  const genericCityPhoto = 'photo-1567157577867-05ccb1388e66';
  const cityImageCache = new Map();
  async function hydrateCityPhoto(image) {
    if (!image || image.dataset.cityPhotoChecked) return;
    image.dataset.cityPhotoChecked = '1';
    if (!image.src.includes(genericCityPhoto)) return;
    const card = image.closest('.city-directory-card');
    const title = card ? $('h2', card)?.textContent?.trim() : $('.city-cover-hero h1')?.textContent?.replace('Self-drive car rental in', '').replace('.', '').trim();
    if (!title) return;
    try {
      let promise = cityImageCache.get(title);
      if (!promise) {
        promise = fetch(`https://en.wikipedia.org/api/rest_v1/page/summary/${encodeURIComponent(title)}`, { headers: { Accept: 'application/json' } })
          .then((response) => response.ok ? response.json() : null)
          .then((data) => data?.thumbnail?.source || null);
        cityImageCache.set(title, promise);
      }
      const source = await promise;
      if (source) {
        image.src = source;
        if (image.closest('.city-guide-image')) $('.city-cover-hero')?.style.setProperty('--city-cover', `url("${source}")`);
      }
    } catch (_) { /* Keep the stable Indian architecture fallback. */ }
  }
  if ('IntersectionObserver' in window) {
    const cityPhotoObserver = new IntersectionObserver((entries) => entries.forEach((entry) => {
      if (entry.isIntersecting) { cityPhotoObserver.unobserve(entry.target); hydrateCityPhoto(entry.target); }
    }), { rootMargin: '240px' });
    $$('.city-card-photo img, .city-guide-image img').forEach((image) => cityPhotoObserver.observe(image));
  } else {
    $$('.city-card-photo img, .city-guide-image img').forEach(hydrateCityPhoto);
  }
  const cityImageFallbackObserver = new MutationObserver((records) => records.forEach((record) => {
    const image = record.target;
    if (image.src.includes(genericCityPhoto)) { delete image.dataset.cityPhotoChecked; hydrateCityPhoto(image); }
  }));
  $$('.city-card-photo img, .city-guide-image img').forEach((image) => cityImageFallbackObserver.observe(image, { attributes: true, attributeFilter: ['src'] }));
})();
