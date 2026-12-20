/* Full-width carousel: swipe, arrows, dots, and a gentle autoplay that waits while someone is using it. */
document.querySelectorAll('.memphis-wc').forEach((root) => {
  const track = root.querySelector('.memphis-wc__track');
  const slides = [...track.children];
  const dots = [...root.querySelectorAll('.memphis-wc__dot')];
  if (slides.length < 2) return;
  const pause = root.querySelector('.memphis-wc__pause');
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const using = new Set(); // what is holding the autoplay: mouse, touch or keyboard
  let current = 0, paused = reduce, visible = true, timer;

  const go = (n) => {
    const i = (n + slides.length) % slides.length;
    track.scrollTo({ left: i * track.clientWidth, behavior: reduce ? 'auto' : 'smooth' });
  };
  const schedule = () => {
    clearTimeout(timer);
    if (!paused && !using.size && visible && !document.hidden) timer = setTimeout(() => { go(current + 1); schedule(); }, 5500);
  };
  const mark = () => {
    current = Math.round(track.scrollLeft / track.clientWidth);
    dots.forEach((d, i) => {
      d.classList.toggle('is-active', i === current);
      d.toggleAttribute('aria-current', i === current);
    });
  };

  track.addEventListener('scroll', () => requestAnimationFrame(mark), { passive: true });
  root.querySelector('.memphis-wc__arrow--prev').addEventListener('click', () => go(current - 1));
  root.querySelector('.memphis-wc__arrow--next').addEventListener('click', () => go(current + 1));
  dots.forEach((d, i) => d.addEventListener('click', () => go(i)));
  pause.addEventListener('click', () => {
    paused = !paused;
    pause.setAttribute('aria-pressed', String(paused));
    schedule();
  });
  track.addEventListener('keydown', (e) => {
    if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
    e.preventDefault();
    go(current + (e.key === 'ArrowRight' ? 1 : -1));
  });
  // wait while the mouse is over it, a finger is on it, or the keyboard is inside it
  const hold = (who, on) => () => { on ? using.add(who) : using.delete(who); schedule(); };
  root.addEventListener('pointerenter', (e) => { if (e.pointerType === 'mouse') hold('mouse', true)(); });
  root.addEventListener('pointerleave', (e) => { if (e.pointerType === 'mouse') hold('mouse', false)(); });
  track.addEventListener('touchstart', hold('touch', true), { passive: true });
  track.addEventListener('touchend', hold('touch', false), { passive: true });
  track.addEventListener('touchcancel', hold('touch', false), { passive: true });
  root.addEventListener('focusin', (e) => { if (e.target.matches(':focus-visible')) hold('keys', true)(); });
  root.addEventListener('focusout', hold('keys', false));
  document.addEventListener('visibilitychange', schedule);
  addEventListener('resize', () => track.scrollTo({ left: current * track.clientWidth, behavior: 'auto' }));
  new IntersectionObserver(([e]) => { visible = e.isIntersecting; schedule(); }, { threshold: 0.3 }).observe(root);
  mark();
});
