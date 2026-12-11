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
  const faqSearch = $('#help-faq-search');
  faqSearch?.addEventListener('input', () => {
    const query = faqSearch.value.trim().toLocaleLowerCase('en-IN');
    const faqs = $$('#help-faq-list [data-help-faq]');
    let visible = 0;
    faqs.forEach((faq) => {
      const show = !query || faq.textContent.toLocaleLowerCase('en-IN').includes(query);
      faq.hidden = !show;
      if (show) visible++;
    });
    $('#help-faq-status').textContent = `${visible} helpful answer${visible === 1 ? '' : 's'}`;
    $('#help-faq-empty').hidden = visible > 0;
  });

  // Load only the signed-in user's inbox and mark notifications read in place.
  const notificationBox = $('#notification-items');
  const notificationToggle = $('#notification-toggle');
  if (notificationBox && notificationToggle) {
    let inboxLoaded = false;
    const badge = $('#notification-count');
    const escapeText = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[char]));
    async function loadNotifications(force = false) {
      if (inboxLoaded && !force) return;
      notificationBox.innerHTML = '<p class="notification-empty">Loading your updates…</p>';
      try {
        const response = await fetch(notificationBox.dataset.endpoint, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        const data = await response.json();
        if (!response.ok) throw new Error(data.message || 'Updates could not be loaded.');
        const unread = Number(data.unread) || 0;
        badge.hidden = unread < 1;
        badge.textContent = unread > 9 ? '9+' : String(unread);
        $('#notification-caption').textContent = unread ? `${unread} unread` : 'All caught up';
        if (!data.items?.length) notificationBox.innerHTML = '<p class="notification-empty">No updates yet. Booking activity will appear here.</p>';
        else notificationBox.innerHTML = data.items.map((item) => {
          const appRoot = new URL('../', notificationBox.dataset.endpoint).href;
          const rawAction = String(item.action_url || '').replace(/^\/+/, '');
          const action = /^index\.php(?:[?#]|$)/.test(rawAction) ? new URL(rawAction, appRoot.endsWith('/') ? appRoot : `${appRoot}/`).href : '';
          return `<article class="notification-item ${item.read_at ? '' : 'is-unread'}" data-notification-id="${Number(item.id)}"><div><strong>${escapeText(item.title)}</strong><p>${escapeText(item.body)}</p><small>${escapeText(item.created_at)}</small></div><div class="notification-actions">${action ? `<a href="${escapeText(action)}">Open</a>` : ''}${!item.read_at ? '<button type="button" data-mark-read>Mark read</button>' : ''}</div></article>`;
        }).join('');
        inboxLoaded = true;
      } catch (error) { notificationBox.innerHTML = `<p class="notification-empty">${escapeText(error.message)}</p>`; }
    }
    notificationToggle.addEventListener('show.bs.dropdown', () => loadNotifications());
    loadNotifications();
    notificationBox.addEventListener('click', async (event) => {
      const button = event.target.closest('[data-mark-read]');
      const item = button?.closest('[data-notification-id]');
      if (!item) return;
      button.disabled = true;
      try {
        const body = new URLSearchParams({ id: item.dataset.notificationId, csrf: notificationBox.dataset.csrf || '' });
        const appRoot = new URL('../', notificationBox.dataset.endpoint).href;
        const readEndpoint = new URL('api/notifications-read.php', appRoot.endsWith('/') ? appRoot : `${appRoot}/`);
        const response = await fetch(readEndpoint, { method: 'POST', body, headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Could not update this notification.');
        inboxLoaded = false;
        await loadNotifications(true);
      } catch (error) { button.disabled = false; showToast(error.message); }
    });
  }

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

  if (window.Swiper && $('.car-swiper')) new Swiper('.car-swiper', {
    slidesPerView: 1.1, spaceBetween: 16,
    navigation: { nextEl: '.swiper-next', prevEl: '.swiper-prev' },
    breakpoints: { 650: { slidesPerView: 2 }, 1000: { slidesPerView: 3 }, 1250: { slidesPerView: 4 } }
  });

  // Fleet filters always read their own input, especially city, and cancel stale requests.
  const fleetGrid = $('#fleet-grid');
  if (fleetGrid) {
    let filterTimer;
    let activeRequest;
    let currentPage = 0;
    const loadMore = $('#fleet-load-more');
    const filterInputs = [
      '#filter-search', '#filter-brand', '#filter-type', '#filter-transmission', '#filter-fuel', '#filter-seats',
      '#filter-price', '#filter-sort', '#filter-city', '#filter-start-at',
      '#filter-end-at', '#filter-host-rating', '#filter-delivery', '#filter-rental-type'
    ].map((selector) => $(selector)).filter(Boolean);

    async function loadFleet(append = false) {
      activeRequest?.abort();
      activeRequest = new AbortController();
      if (!append) currentPage = 0;
      fleetGrid.setAttribute('aria-busy', 'true');
      if (!append) fleetGrid.innerHTML = '<div class="skeleton"></div><div class="skeleton"></div><div class="skeleton"></div>';
      const params = new URLSearchParams({
        q: $('#filter-search')?.value.trim() || '',
        brand: $('#filter-brand')?.value || '',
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
        rental_type: $('#filter-rental-type')?.value || new URLSearchParams(location.search).get('rental_type') || 'daily',
        page: String(append ? currentPage + 1 : 1)
      });
      if ($('#filter-price') && $('#price-value')) {
        $('#price-value').textContent = '₹' + Number($('#filter-price').value).toLocaleString('en-IN');
      }
      try {
        const endpoint = fleetGrid.dataset.api || new URL('api/cars.php', document.baseURI).href;
        const response = await fetch(endpoint + '?' + params, {
          headers: { Accept: 'application/json' }, signal: activeRequest.signal
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Could not load the fleet.');
        if (append) fleetGrid.insertAdjacentHTML('beforeend', result.html || '');
        else fleetGrid.innerHTML = result.html || `<div class="empty-state">${result.message || 'No cars match. Try widening your search.'}</div>`;
        currentPage = Number(result.page) || (append ? currentPage + 1 : 1);
        if (loadMore) { loadMore.hidden = !result.has_more; loadMore.disabled = false; }
        const count = $('#result-count');
        if (count) count.textContent = `${fleetGrid.querySelectorAll('.car-card').length} cars shown · sorted by price`;
      } catch (error) {
        if (error.name === 'AbortError') return;
        if (!append) fleetGrid.innerHTML = `<div class="empty-state">${error.message || 'Could not load the fleet. Please retry.'}</div>`;
        if (loadMore) loadMore.disabled = false;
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
    loadMore?.addEventListener('click', () => { loadMore.disabled = true; loadFleet(true); });
  }

  const newsletter = $('.newsletter');
  newsletter?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const submit = $('button[type="submit"]', newsletter) || $('button', newsletter);
    if (submit) submit.disabled = true;
    try {
      const response = await fetch(newsletter.action, {
        method: 'POST', body: new FormData(newsletter), headers: { Accept: 'application/json' }
      });
      const result = await response.json();
      if (!response.ok) throw new Error(result.message || 'Could not subscribe.');
      showToast(result.message || 'You are subscribed.');
      newsletter.reset();
    } catch (error) { showToast(error.message); }
    finally { if (submit) submit.disabled = false; }
  });

  document.addEventListener('click', async (event) => {
    const heart = event.target.closest('.heart-btn');
    if (heart) {
      event.preventDefault();
      try {
        const response = await fetch('api/wishlist.php', {
          method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify({ car_id: heart.dataset.car })
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Please sign in to save a car.');
        heart.classList.toggle('active', Boolean(result.saved));
        heart.innerHTML = `<i class="fa-${result.saved ? 'solid' : 'regular'} fa-heart"></i>`;
        showToast(result.saved ? 'Saved to your garage' : 'Removed from your garage');
      } catch (error) { showToast(error.message); }
    }
    const image = event.target.closest('[data-image]');
    if (image && $('#main-car-image')) $('#main-car-image').src = image.dataset.image;
  });

  document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!form.matches('[data-ajax]')) return;
    event.preventDefault();
    const button = $('button[type="submit"]', form) || $('button', form);
    if (button) button.disabled = true;
    try {
      const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
      const result = await response.json();
      if (!response.ok) throw new Error(result.message || 'Something went wrong.');
      showToast(result.message || 'Done');
      if (form.dataset.reset === 'true') form.reset();
      if (result.redirect) setTimeout(() => { location.href = result.redirect; }, 500);
    } catch (error) { showToast(error.message); }
    finally { if (button) button.disabled = false; }
  });

  function showToast(message) {
    const container = $('#toast-wrap');
    if (!container) return;
    const toast = document.createElement('div');
    toast.className = 'toast-msg';
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 3300);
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
