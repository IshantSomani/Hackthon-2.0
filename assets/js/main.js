(() => {
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

  /* Mobile menu */
  const menu = $('#mobile-menu');
  const menuToggle = $('#mobile-menu-toggle');
  if (menu && menuToggle) {
    menuToggle.addEventListener('click', () => {
      menu.showModal();
      menuToggle.setAttribute('aria-expanded', 'true');
    });
    menu.addEventListener('close', () => menuToggle.setAttribute('aria-expanded', 'false'));
    menu.addEventListener('click', (e) => {
      if (e.target === menu || e.target.closest('a[href], #mobile-menu-close')) menu.close();
    });
    window.matchMedia('(min-width: 1024px)').addEventListener('change', (e) => {
      if (e.matches && menu.open) menu.close();
    });
  }

  /* Highlight the section being read (home page) */
  const nav = $('[data-nav]');
  if (nav?.dataset.page === 'index.php') {
    const links = $$('[data-nav-id]', nav);
    const sections = $$('main > section');
    let queued = false;
    const update = () => {
      queued = false;
      let current = '';
      for (const section of sections) {
        if (section.getBoundingClientRect().top > 160) break;
        current = section.id;
      }
      for (const link of links) {
        if (link.dataset.navId === current) link.setAttribute('aria-current', 'location');
        else link.removeAttribute('aria-current');
      }
    };
    window.addEventListener('scroll', () => {
      if (queued) return;
      queued = true;
      requestAnimationFrame(update);
    }, { passive: true });
    update();
  }

  /* #section links. Sections below the fold have estimated heights until they render
     (content-visibility), so correct the position once the scroll has settled. */
  const scrollToHash = () => {
    const id = decodeURIComponent(location.hash.slice(1));
    const target = id && id !== 'top' && document.getElementById(id);
    if (!target) return;
    target.scrollIntoView();
    const settle = () => {
      const offset = target.getBoundingClientRect().top - parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop);
      if (Math.abs(offset) > 4) target.scrollIntoView({ behavior: 'instant' });
    };
    if ('onscrollend' in window) window.addEventListener('scrollend', settle, { once: true });
    else setTimeout(settle, 900);
  };
  if (location.hash) window.addEventListener('load', () => setTimeout(scrollToHash, 80), { once: true });
  document.addEventListener('click', (e) => {
    const link = e.target.closest('a[href*="#"]');
    if (!link || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey) return;
    const url = new URL(link.href);
    if (url.pathname !== location.pathname || url.hash.length < 2 || url.hash === '#top') return;
    if (!document.getElementById(decodeURIComponent(url.hash.slice(1)))) return;
    e.preventDefault();
    if (url.hash !== location.hash) history.pushState(null, '', url.hash);
    scrollToHash();
  });
  window.addEventListener('popstate', scrollToHash);

  /* Reveal on scroll. Only what starts below the fold is hidden, so the first screen never waits. */
  const revealItems = reducedMotion.matches ? [] : $$('.js-reveal')
    .filter((el) => el.getBoundingClientRect().top > window.innerHeight);
  if (revealItems.length) {
    const revealer = new IntersectionObserver((entries) => {
      entries.filter((entry) => entry.isIntersecting).forEach((entry, i) => {
        const el = entry.target;
        revealer.unobserve(el);
        el.style.setProperty('--reveal-delay', `${Math.min(i, 5) * 60}ms`);
        el.classList.add('is-revealed');
        el.classList.remove('will-reveal');
        setTimeout(() => {
          el.classList.remove('is-revealed');
          el.style.removeProperty('--reveal-delay');
        }, 950);
      });
    }, { rootMargin: '0px 0px -8% 0px' });
    for (const el of revealItems) {
      el.classList.add('will-reveal');
      revealer.observe(el);
    }
  }

  /* Count up the stats when they scroll in */
  const counters = reducedMotion.matches ? [] : $$('.js-countup');
  if (counters.length) {
    const counting = new IntersectionObserver((entries) => {
      for (const { isIntersecting, target: el } of entries) {
        if (!isIntersecting) continue;
        counting.unobserve(el);
        const total = Number(el.dataset.target);
        const start = performance.now();
        const step = (now) => {
          const t = Math.min(1, (now - start) / 1200);
          el.textContent = Math.round(total * (1 - (1 - t) ** 4)) + (el.dataset.suffix || '');
          if (t < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
      }
    }, { threshold: 0.4 });
    counters.forEach((el) => counting.observe(el));
  }

  /* Run fn every ms, but only while root is on screen, the tab is visible and motion is allowed. */
  const whileVisible = (root, ms, fn) => {
    let onScreen = false;
    let timer = 0;
    const sync = () => {
      clearInterval(timer);
      root.classList.toggle('is-offscreen', !onScreen);
      if (onScreen && !document.hidden && !reducedMotion.matches) timer = setInterval(fn, ms);
    };
    new IntersectionObserver(([entry]) => {
      onScreen = entry.isIntersecting;
      sync();
    }).observe(root);
    document.addEventListener('visibilitychange', sync);
    reducedMotion.addEventListener('change', sync);
    return sync;
  };

  /* Deferred photos: fill in the real source, resolve once it can be shown. */
  const loadPhoto = (img) => {
    if (img.dataset.src) {
      img.loading = 'eager';
      if (img.dataset.srcset) img.srcset = img.dataset.srcset;
      img.src = img.dataset.src;
      delete img.dataset.src;
      delete img.dataset.srcset;
    }
    return img.decode().catch(() => {});
  };

  /* Hero slides */
  const hero = $('#top');
  const heroSlides = hero ? $$('[data-hero-slide]', hero) : [];
  if (heroSlides.length > 1) {
    const dots = $$('[data-hero-dot]', hero);
    let current = 0;
    let wanted = 0;
    const show = async (index) => {
      wanted = (index + heroSlides.length) % heroSlides.length;
      const next = wanted;
      dots.forEach((dot, i) => {
        const active = i === next;
        dot.setAttribute('aria-pressed', String(active));
        const pill = dot.firstElementChild;
        pill.classList.toggle('w-6', active);
        pill.classList.toggle('bg-white', active);
        pill.classList.toggle('w-2', !active);
        pill.classList.toggle('bg-white/45', !active);
      });
      // Keep the current photo until the next one is ready.
      await loadPhoto(heroSlides[next]);
      if (next !== wanted) return;
      heroSlides.forEach((slide, i) => {
        slide.classList.toggle('opacity-100', i === next);
        slide.classList.toggle('opacity-0', i !== next);
      });
      current = next;
    };
    const begin = () => {
      const restart = whileVisible(hero, 5000, () => {
        if (!hero.contains(document.activeElement)) show(current + 1);
      });
      dots.forEach((dot, i) => {
        dot.addEventListener('click', () => {
          show(i);
          restart();
        });
        dot.addEventListener('keydown', (e) => {
          const move = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
          if (!move) return;
          e.preventDefault();
          const next = (i + move + dots.length) % dots.length;
          show(next);
          dots[next].focus();
        });
      });
    };
    if (document.readyState === 'complete') begin();
    else window.addEventListener('load', begin, { once: true });
  }

  /* Winners behind the quote */
  const voices = $('#voices-carousel');
  if (voices) {
    const slides = $$('.su-voices-slide', voices);
    let current = 0;
    let busy = false;
    whileVisible(voices, 5000, async () => {
      if (busy) return;
      busy = true;
      const next = (current + 1) % slides.length;
      await loadPhoto(slides[next]);
      slides[current].classList.remove('is-active');
      slides[next].classList.add('is-active');
      current = next;
      busy = false;
    });
  }

  /* Supporter logos take turns in each place */
  const rotator = $('#supported-rotator');
  if (rotator) {
    const slots = $$('.su-sponsor-slot', rotator);
    let paused = false;
    rotator.addEventListener('pointerenter', () => { paused = true; });
    rotator.addEventListener('pointerleave', () => { paused = false; });
    whileVisible(rotator, 4000, () => {
      if (paused) return;
      slots.forEach((slot, i) => {
        slot.style.transitionDelay = `${i * 80}ms`;
        slot.classList.add('is-exiting');
      });
      setTimeout(() => {
        const images = slots.map((slot) => slot.firstElementChild);
        slots.forEach((slot, i) => {
          slot.append(images[(i + 1) % images.length]);
          slot.style.transitionDelay = '0ms';
          slot.classList.replace('is-exiting', 'is-entering');
        });
        void rotator.offsetWidth; // start the entrance from the new position
        slots.forEach((slot, i) => {
          slot.style.transitionDelay = `${i * 80}ms`;
          slot.classList.remove('is-entering');
        });
      }, 420 + (slots.length - 1) * 80);
    });
  }

  const marquee = $('#sponsors');
  if (marquee) whileVisible(marquee, 60000, () => {});

  /* Schedule */
  const cal = $('#cal');
  if (cal) {
    const pop = $('#pop', cal);
    const dayButtons = $$('.dh[data-day]', cal);
    let opener = null;

    const closePop = (returnFocus = false) => {
      if (pop.hidden) return;
      pop.hidden = true;
      opener?.classList.remove('is-open');
      if (returnFocus) opener?.focus({ preventScroll: true });
      opener = null;
    };

    const setDay = (day) => {
      closePop();
      for (const button of $$('[data-cal-day]', cal)) button.classList.toggle('is-active', button.dataset.calDay === day);
      for (const button of dayButtons) {
        button.classList.toggle('is-active', button.dataset.day === day);
        button.setAttribute('aria-pressed', String(button.dataset.day === day));
      }
      for (const col of $$('.col', cal)) col.classList.toggle('is-active', col.dataset.day === day);
    };

    const openPop = (ev) => {
      closePop();
      opener = ev;
      ev.classList.add('is-open');
      $('.pop__tag', pop).textContent = ev.dataset.tag;
      $('h3', pop).textContent = ev.dataset.title;
      $('.pop__when', pop).textContent = ev.dataset.when;
      $('.pop__length', pop).textContent = `(${ev.dataset.length})`;
      pop.style.setProperty('--c', ev.style.getPropertyValue('--c'));
      $('.pop__where', pop).textContent = ev.dataset.where;
      $('.pop__desc', pop).textContent = ev.dataset.desc;
      pop.hidden = false;
      // With both days showing, sit beside the session, over the other day.
      const main = pop.parentElement.getBoundingClientRect();
      const box = ev.getBoundingClientRect();
      const top = Math.max(16, Math.min(box.top - main.top, main.height - pop.offsetHeight - 16));
      const firstDay = ev.closest('.col').dataset.day === '0';
      pop.dataset.side = firstDay ? 'right' : 'left';
      pop.style.setProperty('--pop-top', `${top}px`);
      pop.style.setProperty('--pop-left', firstDay ? `${box.right - main.left + 14}px` : `${box.left - main.left - pop.offsetWidth - 14}px`);
      // The pointer aims at the session's title, or its middle when it is short.
      const aim = box.top - main.top + Math.min(26, box.height / 2) - top;
      pop.style.setProperty('--pop-aim', `${Math.max(20, Math.min(aim, pop.offsetHeight - 20))}px`);
      $('.pop__x', pop).focus({ preventScroll: true });
    };

    cal.addEventListener('click', (e) => {
      const ev = e.target.closest('.ev');
      const day = e.target.closest('[data-cal-day], .dh[data-day]');
      if (ev) openPop(ev);
      else if (day) setDay(day.dataset.calDay ?? day.dataset.day);
      else if (e.target.closest('.pop__x')) closePop(true);
    });
    cal.addEventListener('change', (e) => {
      const { type } = e.target.dataset;
      if (!type) return;
      closePop();
      for (const ev of $$(`.ev[data-type="${type}"]`, cal)) ev.classList.toggle('is-hidden', !e.target.checked);
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closePop(true);
    });
    document.addEventListener('click', (e) => {
      if (!e.target.closest('#pop, .ev')) closePop();
    });
  }
})();
