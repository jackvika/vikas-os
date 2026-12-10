(() => {
  'use strict';
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  const DATA = window.VIKAS || {};

  /* ---------- Toast + copy ---------- */
  const toastEl = $('[data-toast]');
  let toastT;
  const toast = (msg) => {
    toastEl.textContent = msg;
    toastEl.classList.add('is-show');
    clearTimeout(toastT);
    toastT = setTimeout(() => toastEl.classList.remove('is-show'), 2800);
  };
  const copyText = async (v, label) => {
    try { await navigator.clipboard.writeText(v); }
    catch (e) {
      const ta = Object.assign(document.createElement('textarea'), { value: v });
      ta.style.cssText = 'position:fixed;opacity:0';
      document.body.appendChild(ta); ta.select(); document.execCommand('copy'); ta.remove();
    }
    toast(label);
  };
  document.addEventListener('click', (e) => {
    const c = e.target.closest('[data-copy]');
    if (c) copyText(c.dataset.copy, 'Email address copied');
  });

  /* ---------- Nav: glass on scroll, mobile menu, active section ---------- */
  const nav = $('[data-nav]');
  const burger = $('[data-burger]');
  const setMenu = (open) => { nav.classList.toggle('is-open', open); burger.setAttribute('aria-expanded', String(open)); burger.setAttribute('aria-label', open ? 'Close menu' : 'Open menu'); };
  burger.addEventListener('click', () => setMenu(!nav.classList.contains('is-open')));
  $$('[data-menu] a').forEach(a => a.addEventListener('click', () => setMenu(false)));
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setMenu(false); });

  const navLinks = $$('.nav__links a[href^="#"]');
  const sectionIO = new IntersectionObserver((entries) => {
    entries.forEach(en => {
      if (!en.isIntersecting) return;
      navLinks.forEach(a => a.classList.toggle('is-active', a.getAttribute('href') === '#' + en.target.id));
    });
  }, { rootMargin: '-45% 0px -50% 0px' });
  navLinks.forEach(a => { const s = $(a.getAttribute('href')); if (s) sectionIO.observe(s); });

  /* ---------- Contact tabs (Book a call / Send a message) ---------- */
  const tabs = $$('[data-tab]');
  const showTab = (name, focus) => {
    tabs.forEach(t => {
      const on = t.dataset.tab === name;
      t.setAttribute('aria-selected', String(on));
      t.tabIndex = on ? 0 : -1;
      if (on && focus) t.focus();
    });
    $$('[data-pane]').forEach(p => { p.hidden = p.dataset.pane !== name; });
    if (name === 'call') document.dispatchEvent(new Event('vikas:calltab'));
  };
  tabs.forEach(t => {
    t.addEventListener('click', () => showTab(t.dataset.tab));
    t.addEventListener('keydown', (e) => {
      if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
      e.preventDefault();
      const i = tabs.indexOf(t);
      showTab(tabs[(i + (e.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length].dataset.tab, true);
    });
  });
  $$('[data-tab-link]').forEach(a => a.addEventListener('click', () => showTab(a.dataset.tabLink)));
  if (/[?&]sent=1/.test(location.search)) { showTab('mail'); toast('Message sent. Thank you!'); }
  if (/[?&]error=1/.test(location.search)) { showTab('mail'); toast('Something went wrong. Please email me directly.'); }

  /* ---------- Company cards: tap to flip ---------- */
  $$('[data-flip]').forEach(b => b.addEventListener('click', () => b.setAttribute('aria-pressed', String(b.getAttribute('aria-pressed') !== 'true'))));

  /* ---------- Reveal on scroll + number counters ---------- */
  const countUp = (el) => {
    const end = Number(el.dataset.count);
    if (reduceMotion) { el.textContent = end; return; }
    const t0 = performance.now(), dur = 1600;
    const step = (now) => {
      const p = clamp((now - t0) / dur);
      el.textContent = Math.round(end * (1 - Math.pow(1 - p, 4)));
      if (p < 1) requestAnimationFrame(step);
    };
    el.textContent = '0';
    requestAnimationFrame(step);
  };
  const revealIO = new IntersectionObserver((entries) => {
    entries.forEach(en => {
      if (!en.isIntersecting) return;
      en.target.classList.add('in');
      $$('[data-count]', en.target).forEach(countUp);
      revealIO.unobserve(en.target);
    });
  }, { rootMargin: '0px 0px -12% 0px', threshold: .05 });
  $$('.reveal').forEach(el => revealIO.observe(el));

  /* ---------- Scroll engine: parallax, floating badges, stacking cards, drawn chart, timeline ---------- */
  const progress = $('[data-progress]');
  const hero = $('[data-hero]');
  const heroIn = $('.hero__in');
  const floaters = $$('[data-floaters] .floater');
  const parallax = $$('[data-speed]').filter(el => !el.classList.contains('floater'));
  const stackCards = $$('[data-stack-card]');
  const draws = $$('[data-draw]');
  const rail = $('[data-rail]');
  const timeline = $('[data-timeline]');
  const brandTile = $('.nav .brand__tile');
  let mx = 0, my = 0, ticking = false;

  let heroOn = true;
  if (hero) new IntersectionObserver(([en]) => { heroOn = en.isIntersecting; hero.classList.toggle('is-off', !heroOn); }).observe(hero);
  // Marquee and other idle loops pause while off screen
  const idleIO = new IntersectionObserver(es => es.forEach(en => en.target.classList.toggle('is-off', !en.isIntersecting)));
  $$('.tools, .contact').forEach(el => idleIO.observe(el));

  let lastLogo = -1, lastScrolled = null;
  const frame = () => {
    ticking = false;
    const y = window.scrollY;
    const vh = window.innerHeight;
    const vw = window.innerWidth;
    const docH = document.documentElement.scrollHeight - vh;

    // 1) READ everything first (one layout pass)
    const k = vw < 760 ? .5 : 1;
    const pRects = reduceMotion ? [] : parallax.map(el => el.parentElement.getBoundingClientRect());
    const sRects = reduceMotion ? [] : stackCards.map(c => c.getBoundingClientRect());
    const dRects = reduceMotion ? [] : draws.map(d => d.getBoundingClientRect());
    const tRect = timeline && !reduceMotion ? timeline.getBoundingClientRect() : null;

    // 2) WRITE (transforms and opacity only: no layout, cheap to paint)
    progress.style.transform = `scaleX(${docH > 0 ? clamp(y / docH).toFixed(4) : 0})`;
    const scrolled = y > 24;
    if (scrolled !== lastScrolled) { nav.classList.toggle('is-scrolled', scrolled); lastScrolled = scrolled; }
    const ls = (1 - clamp(y / 400) * .12).toFixed(3);
    if (ls !== lastLogo) { brandTile.style.setProperty('--logo-s', ls); lastLogo = ls; }
    if (reduceMotion) return;

    // Hero: copy drifts and fades, badges fly outward
    if (heroOn) {
      const hp = clamp(y / vh);
      heroIn.style.transform = `translate3d(0, ${(y * .28).toFixed(1)}px, 0) scale(${(1 - hp * .06).toFixed(4)})`;
      heroIn.style.opacity = (1 - hp * 1.25).toFixed(3);
      floaters.forEach(f => {
        const s = Number(f.dataset.speed) * k;
        const dir = Number(f.dataset.spread);
        const depth = .4 + s;
        f.style.transform = `translate3d(${(dir * y * .22 * k + mx * 26 * depth).toFixed(1)}px, ${(-y * s + my * 18 * depth).toFixed(1)}px, 0)`;
      });
    }

    // Generic parallax (measured on the parent so the element's own transform never feeds back)
    parallax.forEach((el, i) => {
      const r = pRects[i];
      if (r.bottom < -200 || r.top > vh + 200) return;
      el.style.transform = `translate3d(0, ${((r.top + r.height / 2 - vh / 2) * Number(el.dataset.speed) * k).toFixed(1)}px, 0)`;
    });

    // Stacking cards: a card shrinks and darkens (overlay opacity, no filter) as the next one slides over it
    stackCards.forEach((c, i) => {
      if (i === stackCards.length - 1) return;
      const r = sRects[i], n = sRects[i + 1];
      if (r.bottom < -100 || r.top > vh) return;
      const cover = clamp(1 - (n.top - r.top) / r.height);
      c.style.transform = `scale(${(1 - cover * .06).toFixed(4)})`;
      c.style.setProperty('--b', (cover * .45).toFixed(3));
    });

    // Growth chart draws itself as it scrolls into view
    draws.forEach((d, i) => {
      const r = dRects[i];
      if (r.bottom < 0 || r.top > vh) return;
      d.style.setProperty('--draw', (1 - clamp((vh - r.top) / (vh * .7))).toFixed(3));
    });

    // Timeline rail fills with scroll
    if (tRect && tRect.top < vh && tRect.bottom > 0) rail.style.transform = `scaleY(${clamp((vh * .65 - tRect.top) / tRect.height).toFixed(4)})`;
  };
  const request = () => { if (!ticking) { ticking = true; requestAnimationFrame(frame); } };
  window.addEventListener('scroll', request, { passive: true });
  window.addEventListener('resize', request);
  frame();

  // Mouse: badges drift with the pointer and tilt towards it
  if (finePointer && !reduceMotion && hero) {
    hero.addEventListener('pointermove', (e) => {
      mx = e.clientX / window.innerWidth - .5;
      my = e.clientY / window.innerHeight - .5;
      request();
    });
    hero.addEventListener('pointerleave', () => { mx = my = 0; request(); });
    $$('[data-tilt]').forEach(card => {
      card.addEventListener('pointermove', (e) => {
        const r = card.getBoundingClientRect();
        card.style.setProperty('--ry', `${((e.clientX - r.left) / r.width - .5) * 22}deg`);
        card.style.setProperty('--rx', `${-((e.clientY - r.top) / r.height - .5) * 22}deg`);
      });
      card.addEventListener('pointerleave', () => { card.style.setProperty('--rx', '0deg'); card.style.setProperty('--ry', '0deg'); });
    });
  }

  /* ---------- Job match ---------- */
  const REQS = [
    { label: 'SEO (on-page & technical)', keys: ['seo', 'search engine optimi', 'on-page', 'on page', 'technical seo', 'organic traffic', 'organic growth'], ev: '+200% organic traffic at Panchal Plastic Machinery; SEO at Arizone & DG Knitting' },
    { label: 'Keyword research', keys: ['keyword'], ev: 'Core of every SEO engagement at all three companies' },
    { label: 'Competitor & market research', keys: ['competitor', 'competitive analysis', 'market research'], ev: 'Competitor analysis at Arizone & DG Knitting; market research at Shelvin Snacks' },
    { label: 'Off-page SEO / link building', keys: ['off-page', 'off page', 'link building', 'backlink'], ev: 'Off-page SEO in core skill set' },
    { label: 'Search Console & indexing', keys: ['search console', 'indexing', 'de-index', 'deindex', 'crawl'], ev: 'Removed spam URLs from Google\'s index during the Arizone site migration' },
    { label: 'Google Ads', keys: ['google ads', 'adwords', 'ppc', 'search ads', 'paid search', 'display ads', 'pay per click', 'pay-per-click', 'sem'], ev: 'Google Ads campaigns at Arizone, DG Knitting & Panchal' },
    { label: 'Meta Ads (Facebook & Instagram)', keys: ['meta ads', 'facebook ads', 'instagram ads', 'facebook & instagram', 'facebook and instagram', 'meta business'], ev: 'Meta Ads at Arizone, DG Knitting & Panchal' },
    { label: 'Ad budget ownership', keys: ['budget'], ev: 'Solely manage a $11,000/month Meta Ads budget at Arizone' },
    { label: 'Paid campaign optimisation / ROI', keys: ['roi', 'roas', 'campaign optimi', 'paid media', 'paid campaign', 'performance marketing', 'cpl', 'cost per lead'], ev: 'Campaigns managed for lead generation and ROI' },
    { label: 'Social media marketing', keys: ['social media', 'smm', 'instagram', 'facebook page'], ev: 'Social media campaigns at Arizone & Panchal' },
    { label: 'B2B portals (IndiaMART / Alibaba)', keys: ['indiamart', 'india mart', 'alibaba', 'b2b portal', 'marketplace', 'trade portal'], ev: 'IndiaMART lead management, Alibaba.com Gold Supplier Plus' },
    { label: 'Export & international buyers', keys: ['export', 'international', 'global', 'overseas', 'oem', 'odm'], ev: 'Global B2B leads and OEM/ODM listings at Arizone International' },
    { label: 'Lead generation', keys: ['lead generation', 'lead gen', 'leads', 'inquiry', 'inquiries', 'enquiry', 'enquiries', 'demand generation'], ev: 'B2B lead generation at Arizone, DG Knitting & Panchal' },
    { label: 'CRM & lead management', keys: ['crm', 'lead management', 'lead tracking', 'lead nurturing', 'pipeline'], ev: 'CRM and lead tracking at Arizone and DG Knitting' },
    { label: 'WordPress / CMS', keys: ['wordpress', 'cms'], ev: 'WordPress management and migration at Arizone' },
    { label: 'Website & landing pages', keys: ['landing page', 'html', 'css', 'javascript', 'bootstrap', 'website management', 'web development', 'website design', 'php', 'website'], ev: 'Landing pages & site redesign (HTML/CSS/JS/Bootstrap); PHP website at Arizone' },
    { label: 'Analytics & reporting', keys: ['google analytics', 'ga4', 'analytics', 'reporting', 'reports', 'kpi', 'data analysis'], ev: 'Google Analytics & Meta Business Suite reporting at Panchal' },
    { label: 'Content marketing', keys: ['content', 'blog', 'copywriting', 'copy writing', 'article'], ev: 'Blog, product page and web copy optimisation at Panchal & DG Knitting' },
    { label: 'Email marketing', keys: ['email marketing', 'newsletter', 'email campaign'], ev: 'Email marketing in core skill set' },
    { label: 'Digital marketing strategy', keys: ['strategy', 'strategies', 'marketing plan'], ev: 'Developed and executed digital strategies at Arizone & DG Knitting' },
    { label: 'Brand awareness', keys: ['brand awareness', 'branding', 'brand building'], ev: 'Brand awareness campaigns at Panchal' },
  ];
  const GAPS = [
    { label: 'HubSpot', keys: ['hubspot'] },
    { label: 'Salesforce', keys: ['salesforce'] },
    { label: 'Marketing automation', keys: ['marketing automation', 'automation tool'] },
    { label: 'Ahrefs / SEMrush / Moz', keys: ['ahrefs', 'semrush', 'moz'] },
    { label: 'LinkedIn Ads', keys: ['linkedin ads', 'linkedin advertising'] },
    { label: 'YouTube Ads', keys: ['youtube ads', 'youtube advertising'] },
    { label: 'Google Tag Manager', keys: ['tag manager', 'gtm'] },
    { label: 'Shopify / e-commerce', keys: ['shopify', 'woocommerce', 'e-commerce', 'ecommerce'] },
    { label: 'Amazon marketplace', keys: ['amazon'] },
    { label: 'Team management', keys: ['team management', 'manage a team', 'lead a team', 'people management', 'team lead', 'managing a team'] },
    { label: 'A/B testing tools', keys: ['a/b test', 'ab test', 'split test'] },
    { label: 'Graphic design tools', keys: ['photoshop', 'illustrator', 'figma', 'canva', 'graphic design'] },
    { label: 'Video editing', keys: ['video editing', 'premiere', 'after effects'] },
    { label: 'SQL / Python', keys: ['sql', 'python'] },
  ];
  const PRESETS = {
    seo: 'SEO Executive. Responsibilities: on-page and technical SEO, keyword research, competitor analysis, off-page SEO and link building, Google Search Console, Google Analytics (GA4) reporting, content optimisation for blogs and product pages, WordPress website management. Experience with Ahrefs or SEMrush preferred.',
    perf: 'Performance Marketing Executive. Plan and optimise Google Ads (search & display) and Meta Ads (Facebook & Instagram) campaigns, improve ROI and ROAS, build landing pages, track conversions in GA4 and Google Tag Manager, run A/B tests, weekly reporting. LinkedIn Ads experience is a plus.',
    b2b: 'B2B / Export Marketing Executive. Manage IndiaMART and Alibaba.com accounts, product listings for OEM/ODM buyers, lead generation and inquiry handling for international and export markets, CRM and lead management, SEO for the company website, email marketing to overseas buyers.',
    dm: 'Digital Marketing Manager. Own the digital marketing strategy: SEO, Google Ads, Meta Ads, social media marketing, content marketing and email marketing. Manage the WordPress website, analytics and reporting, team management, budget ownership and marketing automation (HubSpot).',
  };

  const matcher = $('[data-matcher]');
  if (matcher) {
    const jd = $('[data-jd]', matcher);
    const result = $('[data-result]', matcher);
    const ring = $('[data-ring]', matcher);
    const CIRC = 2 * Math.PI * 52;

    const esc = (s) => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    const has = (text, key) => new RegExp(`(^|[^a-z0-9])${esc(key)}([^a-z0-9]|$)`, 'i').test(text) || (key.length > 6 && text.includes(key));
    const li = (html) => { const el = document.createElement('li'); el.innerHTML = html; return el; };
    const safe = (s) => s.replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

    const analyze = () => {
      const text = ' ' + jd.value.toLowerCase().replace(/\s+/g, ' ') + ' ';
      if (text.trim().length < 20) {
        jd.focus();
        toast('Paste a job description or pick a role first');
        return;
      }
      const hits = REQS.filter(r => r.keys.some(k => has(text, k)));
      const gaps = GAPS.filter(g => g.keys.some(k => has(text, k)));
      const total = hits.length + gaps.length;
      const pct = total ? Math.round(hits.length / total * 100) : 0;

      $('[data-hits]', matcher).replaceChildren(...(hits.length
        ? hits.map(h => li(`<strong>${safe(h.label)}</strong><small>${safe(h.ev)}</small>`))
        : [li('<strong>No specific requirements recognised</strong><small>Try pasting the full job description.</small>')]));
      $('[data-gaps]', matcher).replaceChildren(...(gaps.length
        ? gaps.map(g => li(`${safe(g.label)}<small>Not on my resume yet. Happy to learn and ramp up quickly.</small>`))
        : [Object.assign(li('No gaps found in this description'), { className: 'none' })]));

      const verdict = !total ? 'Not enough detail to score' : pct >= 85 ? 'Strong match' : pct >= 65 ? 'Good match' : pct >= 45 ? 'Partial match' : 'Limited match';
      $('[data-verdict]', matcher).textContent = verdict;
      $('[data-summary]', matcher).textContent = total
        ? `I recognised ${total} requirement${total === 1 ? '' : 's'} in this description. ${hits.length} match Vikas's experience${gaps.length ? `, ${gaps.length} ${gaps.length === 1 ? 'is' : 'are'} new to him` : ''}.`
        : 'Paste the full job description for a more useful result.';

      result.hidden = false;
      ring.style.strokeDashoffset = CIRC;
      const num = $('[data-score]', matcher);
      requestAnimationFrame(() => requestAnimationFrame(() => { ring.style.strokeDashoffset = CIRC * (1 - pct / 100); }));
      const t0 = performance.now(), dur = reduceMotion ? 0 : 1000;
      const step = (now) => {
        const p = dur ? clamp((now - t0) / dur) : 1;
        num.textContent = Math.round(pct * (1 - Math.pow(1 - p, 3)));
        if (p < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
      result.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'nearest' });
    };

    $('[data-analyze]', matcher).addEventListener('click', analyze);
    jd.addEventListener('keydown', e => { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) analyze(); });
    $$('[data-preset]', matcher).forEach(b => b.addEventListener('click', () => {
      $$('[data-preset]', matcher).forEach(x => x.classList.toggle('is-active', x === b));
      jd.value = PRESETS[b.dataset.preset];
      analyze();
    }));
  }

  /* ---------- Book a Call ---------- */
  const callForm = $('[data-callform]');
  if (callForm) {
    const CFG = Object.assign({ slots: ['10:00', '11:00', '12:00', '14:30', '15:30', '16:30', '17:30'], days: 10, notice: 2, minutes: 30 }, DATA.call || {});
    const IST = 330; // minutes ahead of UTC
    const SLOTS = CFG.slots.map(s => s.split(':').map(Number));
    const LEAD_MS = CFG.notice * 3600 * 1000;
    const daysEl = $('[data-days]', callForm);
    const timesEl = $('[data-times]', callForm);
    const slotInput = $('[data-slot-input]', callForm);
    const slotStartInput = $('[data-slot-start]', callForm);
    const summary = $('[data-call-summary]', callForm);
    const status = $('[data-call-status]', callForm);
    const submitBtn = $('[data-call-submit]', callForm);
    const submitText = $('[data-call-submit-text]', callForm);
    const success = $('[data-call-success]', callForm);
    const sameTZ = new Date().getTimezoneOffset() === -IST;
    const localTZ = (Intl.DateTimeFormat().resolvedOptions().timeZone || 'local').replace(/_/g, ' ');
    $('[data-tz-note]', callForm).textContent = sameTZ ? `(IST, ${CFG.minutes} min)` : `(IST · your time zone: ${localTZ})`;

    const utcFmt = (o) => new Intl.DateTimeFormat('en-GB', Object.assign({ timeZone: 'UTC' }, o));
    const fDay = utcFmt({ weekday: 'short' }), fMon = utcFmt({ month: 'short' });
    const fLocal = new Intl.DateTimeFormat(undefined, { weekday: 'short', hour: 'numeric', minute: '2-digit' });
    const h12 = (h, m) => `${((h + 11) % 12) + 1}:${String(m).padStart(2, '0')} ${h < 12 ? 'AM' : 'PM'}`;
    const instant = (day, h, m) => Date.UTC(day.y, day.mo, day.d, h, m) - IST * 60000; // IST wall clock → UTC ms
    const iso = (ms) => new Date(ms).toISOString().replace('.000Z', 'Z');
    let busy = new Set();
    const isFree = (day, h, m) => { const at = instant(day, h, m); return at > Date.now() + LEAD_MS && !busy.has(iso(at)); };

    let days = [], selDay = null, selTime = null;
    const buildDays = () => {
      days = [];
      const nowIst = new Date(Date.now() + IST * 60000);
      for (let i = 0; days.length < CFG.days && i < 30; i++) {
        const dt = new Date(Date.UTC(nowIst.getUTCFullYear(), nowIst.getUTCMonth(), nowIst.getUTCDate() + i));
        const wd = dt.getUTCDay();
        if (wd === 0 || wd === 6) continue;
        const day = { y: dt.getUTCFullYear(), mo: dt.getUTCMonth(), d: dt.getUTCDate(), date: dt, today: i === 0 };
        if (SLOTS.some(([h, m]) => isFree(day, h, m))) days.push(day);
      }
    };

    const updateSummary = () => {
      if (!selDay || !selTime) {
        slotInput.value = ''; slotStartInput.value = '';
        summary.textContent = 'Choose a day and time above.';
        return;
      }
      const [h, m] = selTime;
      const at = instant(selDay, h, m);
      const label = `${fDay.format(selDay.date)} ${selDay.d} ${fMon.format(selDay.date)} ${selDay.y}, ${h12(h, m)} IST`;
      const local = sameTZ ? '' : ` (${fLocal.format(new Date(at))} your time)`;
      slotInput.value = label + local;
      slotStartInput.value = iso(at);
      summary.innerHTML = `Requested slot: <strong>${label}</strong>${local} · ${CFG.minutes} min. Vikas will confirm by email.`;
    };

    // Radio groups with arrow-key navigation (roving tabindex)
    const radioKeys = (group, onPick) => group.addEventListener('keydown', (e) => {
      const keys = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 };
      if (!(e.key in keys) && e.key !== 'Home' && e.key !== 'End') return;
      const items = $$('[role="radio"]:not(:disabled)', group);
      if (!items.length) return;
      e.preventDefault();
      const i = items.indexOf(document.activeElement);
      const next = e.key === 'Home' ? 0 : e.key === 'End' ? items.length - 1 : (i + keys[e.key] + items.length) % items.length;
      items[next].focus();
      onPick(items[next]);
    });
    const setRoving = (group) => {
      const items = $$('[role="radio"]', group);
      const sel = items.find(x => x.getAttribute('aria-checked') === 'true' && !x.disabled) || items.find(x => !x.disabled);
      items.forEach(x => { x.tabIndex = x === sel ? 0 : -1; });
    };

    const renderTimes = () => {
      timesEl.innerHTML = '';
      if (!selDay) { timesEl.innerHTML = '<p class="call__empty">Choose a day first.</p>'; return; }
      SLOTS.forEach(([h, m]) => {
        const at = instant(selDay, h, m);
        const taken = busy.has(iso(at));
        const b = document.createElement('button');
        b.type = 'button'; b.className = 'call__time' + (taken ? ' is-booked' : ''); b.setAttribute('role', 'radio');
        b.disabled = !isFree(selDay, h, m);
        b.dataset.h = h; b.dataset.m = m;
        b.setAttribute('aria-checked', String(!!selTime && selTime[0] === h && selTime[1] === m));
        const note = taken ? 'Booked' : (at <= Date.now() + LEAD_MS ? 'Too soon' : (sameTZ ? `${CFG.minutes} min` : fLocal.format(new Date(at)) + ' your time'));
        b.innerHTML = `<strong>${h12(h, m)} IST</strong><small>${note}</small>`;
        b.setAttribute('aria-label', `${h12(h, m)} IST, ${note}`);
        timesEl.appendChild(b);
      });
      setRoving(timesEl);
    };
    const pickTime = (b) => { selTime = [Number(b.dataset.h), Number(b.dataset.m)]; renderTimes(); updateSummary(); $('[aria-checked="true"]', timesEl)?.focus(); };
    timesEl.addEventListener('click', (e) => { const b = e.target.closest('.call__time'); if (b && !b.disabled) pickTime(b); });
    radioKeys(timesEl, pickTime);

    const renderDays = () => {
      daysEl.innerHTML = '';
      days.forEach((day, i) => {
        const b = document.createElement('button');
        b.type = 'button'; b.className = 'call__day'; b.setAttribute('role', 'radio');
        b.dataset.i = i;
        const isSel = !!selDay && selDay.y === day.y && selDay.mo === day.mo && selDay.d === day.d;
        b.setAttribute('aria-checked', String(isSel));
        const free = SLOTS.filter(([h, m]) => isFree(day, h, m)).length;
        b.innerHTML = `<small>${day.today ? 'Today' : fDay.format(day.date)}</small><strong>${day.d}</strong><em>${fMon.format(day.date)}</em><i>${free} free</i>`;
        b.setAttribute('aria-label', `${fDay.format(day.date)} ${day.d} ${fMon.format(day.date)}, ${free} slots free`);
        daysEl.appendChild(b);
      });
      if (!days.length) daysEl.innerHTML = '<p class="call__empty">No free slots in the next two weeks. Please use Mail instead.</p>';
      setRoving(daysEl);
    };
    const pickDay = (b) => {
      selDay = days[Number(b.dataset.i)]; selTime = null;
      renderDays(); renderTimes(); updateSummary();
      $('[aria-checked="true"]', daysEl)?.focus();
    };
    daysEl.addEventListener('click', (e) => { const b = e.target.closest('.call__day'); if (b) pickDay(b); });
    radioKeys(daysEl, pickDay);

    const refresh = () => {
      buildDays();
      if (selDay && !days.some(d => d.y === selDay.y && d.mo === selDay.mo && d.d === selDay.d)) selDay = null;
      if (selDay && selTime && !isFree(selDay, selTime[0], selTime[1])) selTime = null;
      renderDays(); renderTimes(); updateSummary();
    };
    const loadBusy = async () => {
      try {
        const res = await fetch('slots.php', { headers: { Accept: 'application/json' }, cache: 'no-store' });
        const json = await res.json();
        if (json && Array.isArray(json.busy)) busy = new Set(json.busy);
      } catch (e) { /* offline or not configured: show all slots */ }
      refresh();
    };
    refresh();
    loadBusy();
    // Re-check booked slots whenever the app is opened again
    document.addEventListener('vikas:calltab', loadBusy);

    // Instant booking tab (only when a Calendly / Google appointment link is configured)
    const modeBtns = $$('[data-callmode]');
    modeBtns.forEach(btn => btn.addEventListener('click', () => {
      modeBtns.forEach(x => x.setAttribute('aria-selected', String(x === btn)));
      $$('[data-callpane]').forEach(p => { p.hidden = p.dataset.callpane !== btn.dataset.callmode; });
      const frame = $('[data-callpane="instant"] iframe');
      if (btn.dataset.callmode === 'instant' && frame && !frame.src) frame.src = frame.dataset.src;
    }));

    const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
    callForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const nameEl = $('input[name="name"]', callForm), mailEl = $('input[name="email"]', callForm);
      $$('.cfield', callForm).forEach(f => f.classList.remove('is-invalid'));
      let err = '';
      if (!slotStartInput.value) { err = 'Please choose a day and a time.'; (daysEl.querySelector('[tabindex="0"]') || daysEl).focus(); }
      else if (!nameEl.value.trim()) { err = 'Please enter your name.'; nameEl.closest('.cfield').classList.add('is-invalid'); nameEl.focus(); }
      else if (!emailRe.test(mailEl.value.trim())) { err = 'Please enter a valid email.'; mailEl.closest('.cfield').classList.add('is-invalid'); mailEl.focus(); }
      if (err) { status.textContent = err; status.classList.add('is-error'); return; }

      status.textContent = ''; status.classList.remove('is-error');
      submitBtn.classList.add('is-loading'); submitBtn.disabled = true; submitText.textContent = 'Checking the slot…';
      try {
        const res = await fetch(callForm.action, { method: 'POST', body: new FormData(callForm), headers: { Accept: 'application/json' } });
        const json = await res.json().catch(() => ({}));
        if (res.status === 409) {               // someone just took this slot
          busy.add(slotStartInput.value);
          selTime = null; refresh();
          throw new Error(json.error || 'That time was just booked. Please choose another slot.');
        }
        if (!res.ok || !json.ok) throw new Error(json.error || 'Something went wrong.');
        busy.add(slotStartInput.value);
        $('[data-call-done-text]', callForm).textContent = `${slotInput.value}. A confirmation is on its way to ${mailEl.value.trim()}, and Vikas will confirm the slot within one working day.`;
        success.hidden = false;
        $('[data-call-reset]', callForm).focus();
      } catch (ex) {
        status.textContent = ex.message + (ex.message.includes('booked') ? '' : ' You can also email vikasr.giri@outlook.com.');
        status.classList.add('is-error');
      } finally {
        submitBtn.classList.remove('is-loading'); submitBtn.disabled = false; submitText.textContent = 'Request this call';
      }
    });
    $('[data-call-reset]', callForm).addEventListener('click', () => {
      success.hidden = true; callForm.reset();
      selDay = null; selTime = null;
      refresh();
    });
  }

  /* ---------- Contact form ---------- */
  const form = $('[data-form]');
  if (form) {
    const status = $('[data-form-status]', form);
    const submit = $('[data-submit]', form);
    const submitText = $('[data-submit-text]', form);
    const success = $('[data-form-success]', form);
    const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

    const check = (el) => {
      const field = el.closest('.field');
      if (!field) return true;
      const v = el.value.trim();
      let ok = true;
      if (el.required && !v) ok = false;
      if (ok && el.type === 'email') ok = emailRe.test(v);
      if (ok && el.tagName === 'TEXTAREA') ok = v.length >= 10;
      field.classList.toggle('is-invalid', !ok);
      el.setAttribute('aria-invalid', String(!ok));
      return ok;
    };
    $$('.field input, .field textarea', form).forEach(el => {
      el.addEventListener('blur', () => { if (el.value) check(el); });
      el.addEventListener('input', () => { if (el.closest('.field.is-invalid')) check(el); });
    });

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const invalid = $$('.field input, .field textarea', form).filter(el => !check(el));
      if (invalid.length) {
        invalid[0].focus();
        status.textContent = 'Please fix the highlighted fields.';
        status.classList.add('is-error');
        return;
      }
      status.textContent = ''; status.classList.remove('is-error');
      submit.classList.add('is-loading'); submitText.textContent = 'Sending…';
      try {
        const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
        const json = await res.json().catch(() => ({}));
        if (!res.ok || !json.ok) throw new Error(json.error || 'Something went wrong.');
        success.hidden = false;
        form.reset();
        $('[data-form-reset]', form).focus();
      } catch (err) {
        status.textContent = `${err.message} You can also email me at vikasr.giri@outlook.com.`;
        status.classList.add('is-error');
      } finally {
        submit.classList.remove('is-loading'); submitText.textContent = 'Send message';
      }
    });
    $('[data-form-reset]', form).addEventListener('click', () => {
      success.hidden = true;
      $$('.field', form).forEach(f => f.classList.remove('is-invalid'));
      $('input[name="name"]', form).focus();
    });
  }


})();
