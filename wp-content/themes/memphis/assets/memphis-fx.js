/* Memphis page effects: word-rise headings, image wipes, 3D card cascade + hover tilt,
   hero parallax, footstep scroll progress, and seasonal snow (Dec-Jan). Phone and desktop. */
(function () {
  if (/trp-edit-translation/.test(location.search)) return;           // keep TranslatePress editor untouched
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var touch = window.matchMedia && matchMedia('(hover: none)').matches;
  var accent = 'var(--wp--preset--color--accent, #b5654a)';
  var css =
    '.mfx-fade{opacity:0;filter:blur(6px);transform:translateY(16px);transition:opacity .9s ease,filter .9s ease,transform .9s cubic-bezier(.2,.7,.2,1)}' +
    '.mfx-fade.mfx-in{opacity:1;filter:none;transform:none}' +
    '.mfx-words .mfx-w{display:inline-block;overflow:hidden;vertical-align:top;padding-bottom:.1em;margin-bottom:-.1em}' +
    '.mfx-words .mfx-w>span{display:inline-block;transform:translateY(110%);transition:transform .8s cubic-bezier(.2,.8,.2,1);transition-delay:calc(var(--i) * 70ms)}' +
    '.mfx-words.mfx-in .mfx-w>span{transform:none}' +
    '.mfx-wipe{clip-path:inset(100% 0 0 0);transition:clip-path 1.1s cubic-bezier(.7,0,.2,1)}' +
    '.mfx-wipe img{transform:scale(1.15);transition:transform 1.6s cubic-bezier(.2,.7,.2,1)}' +
    '.mfx-wipe.mfx-in{clip-path:inset(0 0 0 0)}.mfx-wipe.mfx-in img{transform:scale(1)}' +
    '.mfx-card{opacity:0;transform:perspective(900px) rotateX(16deg) translateY(44px);transform-origin:50% 100%;transition:opacity .8s ease,transform 1s cubic-bezier(.2,.8,.2,1);transition-delay:var(--d,0s)}' +
    '.mfx-card.mfx-in{opacity:1;transform:none}' +
    '#mfx-steps{position:fixed;right:10px;top:20vh;width:22px;height:60vh;pointer-events:none;z-index:9998}' +
    '#mfx-steps i{position:absolute;width:7px;height:11px;border-radius:50% 50% 45% 45%;background:' + accent + ';opacity:0;transform:scale(.3);transition:opacity .35s ease,transform .35s cubic-bezier(.3,1.6,.5,1)}' +
    '#mfx-steps i.on{opacity:.6;transform:scale(1)}' +
    '@media (max-width:700px){#mfx-steps{right:3px;width:16px}}' +
    '#memphis-snow{position:fixed;top:0;left:0;width:100%;height:100%;pointer-events:none;z-index:9999}';
  var st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);

  var body = document.body.classList;
  var calmPage = body.contains('woocommerce-checkout') || body.contains('woocommerce-cart');
  function q(s) { return [].slice.call(document.querySelectorAll(s)); }
  function bad(el) { return el.closest('.memphis-size-img, .mfx-none') || el.closest('header') || el.closest('form') || el.closest('.woocommerce-checkout') || el.closest('.woocommerce-cart'); }

  /* ---------- reveal on scroll ---------- */
  var hero = null, heroImg = null;
  function reveal() {
    if (reduce || !('IntersectionObserver' in window)) return;
    var chosen = new Set(), list = [];
    function under(el) { for (var p = el.parentElement; p; p = p.parentElement) if (chosen.has(p)) return true; return false; }
    function pick(sel, kind) {
      q(sel).forEach(function (el) {
        if (bad(el) || chosen.has(el) || under(el)) return;
        chosen.add(el); list.push([el, kind]);
      });
    }
    // hero: a cover block, or the first big image near the top
    hero = document.querySelector('main .wp-block-cover');
    if (!hero) {
      var first = q('main .wp-block-image').filter(function (f) { return !bad(f) && f.getBoundingClientRect().top < innerHeight * 0.6; })[0];
      hero = first || null;
    }
    if (hero) { chosen.add(hero); heroImg = hero.querySelector('img'); }

    pick('.memphis-tile, main li.product, main .wc-block-grid__product, main .wp-block-post', 'card');
    pick('main .wp-block-image', 'wipe');
    pick('main h1, main h2', 'words');
    pick('main h3, main p, main .wp-block-buttons, footer h2, footer p', 'fade');

    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (!e.isIntersecting) return;
        var el = e.target; el.classList.add('mfx-in'); io.unobserve(el);
        if (el.classList.contains('mfx-card') && !touch) setTimeout(function () { tilt(el); }, 1200);
      });
    }, { rootMargin: '0px 0px -6% 0px', threshold: 0.12 });

    list.forEach(function (it) {
      var el = it[0], kind = it[1];
      if (kind === 'words' && !splitWords(el)) kind = 'fade';
      if (kind === 'card') {
        var i = el.parentElement ? [].indexOf.call(el.parentElement.children, el) : 0;
        el.style.setProperty('--d', (i % 4) * 0.09 + 's');
      }
      el.classList.add(kind === 'words' ? 'mfx-words' : 'mfx-' + kind);
      io.observe(el);
    });
  }

  function splitWords(h) {
    if (h.children.length) return false;                // headings with links/markup just fade
    var words = h.textContent.trim().split(/\s+/);
    if (!words[0]) return false;
    h.textContent = '';
    words.forEach(function (w, i) {
      var o = document.createElement('span'); o.className = 'mfx-w';
      var s = document.createElement('span'); s.textContent = w; s.style.setProperty('--i', i);
      o.appendChild(s); h.appendChild(o);
      if (i < words.length - 1) h.appendChild(document.createTextNode(' '));
    });
    return true;
  }

  function tilt(el) {
    el.addEventListener('pointermove', function (e) {
      var r = el.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - 0.5, y = (e.clientY - r.top) / r.height - 0.5;
      el.style.transition = 'transform .15s ease-out';
      el.style.transform = 'perspective(700px) rotateY(' + (x * 8).toFixed(2) + 'deg) rotateX(' + (-y * 8).toFixed(2) + 'deg) translateY(-4px)';
    });
    el.addEventListener('pointerleave', function () {
      el.style.transition = 'transform .5s cubic-bezier(.2,.8,.2,1)'; el.style.transform = '';
    });
  }

  /* ---------- parallax hero + footstep progress ---------- */
  var steps = [], ticking = false;
  function footsteps() {
    if (reduce || calmPage) return;
    if (document.documentElement.scrollHeight < innerHeight * 1.5) return;
    var box = document.createElement('div'); box.id = 'mfx-steps'; box.setAttribute('aria-hidden', 'true');
    var n = 14;
    for (var k = 0; k < n; k++) {
      var i = document.createElement('i');
      i.style.top = (k / (n - 1) * 100) + '%';
      i.style.left = (k % 2 ? 11 : 2) + 'px';
      box.appendChild(i); steps.push(i);
    }
    document.body.appendChild(box);
  }
  function onScroll() {
    ticking = false;
    var y = window.scrollY || window.pageYOffset;
    if (heroImg && y < innerHeight * 1.3) {
      heroImg.style.transform = 'translate3d(0,' + (y * 0.3).toFixed(1) + 'px,0) scale(1.12)';
    }
    if (steps.length) {
      var max = document.documentElement.scrollHeight - innerHeight, p = max > 0 ? y / max : 0;
      for (var k = 0; k < steps.length; k++) steps[k].classList.toggle('on', p >= k / (steps.length - 1) - 0.001);
    }
  }
  function motion() {
    if (reduce) return;
    if (heroImg) { hero.style.overflow = 'hidden'; heroImg.style.willChange = 'transform'; }
    footsteps();
    window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });
    window.addEventListener('resize', onScroll);
    onScroll();
  }

  /* ---------- seasonal snow ---------- */
  function snow() {
    if (reduce || calmPage) return;
    var m = new Date().getMonth();
    if (m !== 11 && m !== 0) return;
    var c = document.createElement('canvas'); c.id = 'memphis-snow'; c.setAttribute('aria-hidden', 'true');
    c.style.height = '100lvh';                                   // phones: full height even when the address bar hides
    document.body.appendChild(c);
    var ctx = c.getContext('2d'), dpr = Math.min(window.devicePixelRatio || 1, 2), W = 0, H = 0;
    function size() {
      var w = innerWidth, h = Math.max(innerHeight, c.getBoundingClientRect().height || 0);
      // Phones fire "resize" every time the address bar slides while scrolling: only redraw when
      // the width changes or the screen gets taller, so the snow doesn't blink or jump.
      if (w === W && h <= H) return;
      W = w; H = h; c.width = Math.round(W * dpr); c.height = Math.round(H * dpr); ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }
    size(); window.addEventListener('resize', size);
    function make(anywhere) {
      return { x: Math.random() * W, y: anywhere ? Math.random() * H : -10, r: 1 + Math.random() * 2.5,
               s: 0.3 + Math.random() * 0.9, d: Math.random() * Math.PI * 2, o: 0.45 + Math.random() * 0.45 };
    }
    var flakes = [], n = W < 700 ? 35 : 80;
    for (var i = 0; i < n; i++) flakes.push(make(true));
    var last = 0, raf = 0;
    function tick(t) {
      raf = 0;
      var dt = last ? Math.min((t - last) / 16.7, 3) : 1; last = t;
      ctx.clearRect(0, 0, W, H);
      for (var i = 0; i < flakes.length; i++) {
        var f = flakes[i];
        f.y += f.s * dt; f.d += 0.01 * dt; f.x += Math.sin(f.d) * 0.4 * dt;
        if (f.y > H + 5) flakes[i] = f = make(false);
        if (f.x < -5) f.x += W + 10; else if (f.x > W + 5) f.x -= W + 10;
        ctx.beginPath(); ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(205,214,228,' + f.o + ')'; ctx.fill();
      }
      if (!document.hidden) raf = requestAnimationFrame(tick);
    }
    function run() { if (!raf) { last = 0; raf = requestAnimationFrame(tick); } }   // never two loops at once
    run();
    document.addEventListener('visibilitychange', function () {
      if (document.hidden) { cancelAnimationFrame(raf); raf = 0; } else run();
    });
    window.addEventListener('pageshow', run);                    // coming back with the Back button
  }

  function start() { reveal(); motion(); snow(); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
