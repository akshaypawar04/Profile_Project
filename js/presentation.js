// Appearance and controls shared by public pages. No form or checkout handling.
(() => {
  'use strict';
  const motion = matchMedia('(prefers-reduced-motion: reduce)');
  const header = document.querySelector('[data-ce-header]');
  const trigger = header.querySelector('.menu-trigger');
  const groups = [...header.querySelectorAll('.nav-group button')];
  const toTop = document.querySelector('.to-top');
  function showGroup(active) {
    groups.forEach(button => {
      button.setAttribute('aria-expanded', String(button === active));
      button.nextElementSibling.hidden = button !== active;
    });
  }
  function showMenu(open) {
    header.classList.toggle('expanded', open);
    trigger.setAttribute('aria-expanded', String(open));
    showGroup(null);
  }
  trigger.addEventListener('click', () => showMenu(!header.classList.contains('expanded')));
  groups.forEach(button => button.addEventListener('click', () =>
    showGroup(button.nextElementSibling.hidden ? button : null)));
  document.addEventListener('click', event => {
    if (!header.contains(event.target) || event.target.closest('a')) showMenu(false);
  });
  header.addEventListener('focusout', event => {
    if (!event.relatedTarget) return;
    if (!header.contains(event.relatedTarget)) showMenu(false);
    else if (!event.relatedTarget.closest('.nav-group')) showGroup(null);
  });
  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    const current = groups.find(button => !button.nextElementSibling.hidden);
    if (current) {
      showGroup(null);
      current.focus();
    } else if (header.classList.contains('expanded')) {
      showMenu(false);
      trigger.focus();
    }
  });
  matchMedia('(max-width:1050px)').addEventListener('change', () => showMenu(false));
  function scrollState() {
    header.classList.toggle('scrolled', scrollY > 18);
    if (toTop) toTop.hidden = scrollY < 550;
  }
  scrollState();
  window.addEventListener('scroll', scrollState, {passive:true});
  const toast = document.querySelector('[data-toast]');
  if (toast) {
    const close = document.createElement('button');
    close.type = 'button';
    close.textContent = '×';
    close.setAttribute('aria-label','Dismiss message');
    close.addEventListener('click', () => toast.remove());
    toast.append(close);
  }
  if (!motion.matches && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('in-view');
          observer.unobserve(entry.target);
        }
      });
    }, {rootMargin:'60px'});
    document.querySelectorAll('[data-reveal],.discover-card,.discover-tier').forEach(item => {
      item.dataset.reveal = '';
      const index = [...item.parentElement.children].indexOf(item);
      item.style.setProperty('--delay', (index % 4) * 55 + 'ms');
      observer.observe(item);
    });
  }

  function enableSwipe(node, move) {
    let touch;
    node.addEventListener('touchstart', e => { touch = e.touches.length === 1 ? e.touches[0] : null; }, {passive:true});
    node.addEventListener('touchend', e => {
      if (!touch) return;
      const end = e.changedTouches[0];
      const dx = touch.clientX - end.clientX;
      if (Math.abs(dx) > 55 && Math.abs(dx) > Math.abs(touch.clientY - end.clientY) * 1.5) move(Math.sign(dx));
      touch = null;
    }, {passive:true});
  }
  const hero = document.querySelector('.showcase');
  if (hero) {
    const pictures = [...hero.querySelectorAll('.showcase-art picture')];
    const thumbnails = hero.querySelectorAll('.filmstrip button');
    const play = hero.querySelector('[data-autoplay]');
    const label = hero.querySelector('[data-slide-status]');
    const counter = hero.querySelector('.slide-count');
    let index = 0, timer, paused = motion.matches, onscreen = true;
    function schedule() {
      clearTimeout(timer);
      if (onscreen && !paused && !document.hidden) timer = setTimeout(() => select(index+1, false), 9000);
    }
    function setPaused(stop) {
      paused = stop;
      hero.classList.toggle('paused', paused);
      play.classList.toggle('paused',paused);
      play.setAttribute('aria-label',paused ? 'Play slideshow' : 'Pause slideshow');
      schedule();
    }
    function select(next,manual = true) {
      index = (next + pictures.length) % pictures.length;
      pictures.forEach((picture,i) => {
        picture.classList.toggle('active',i === index);
        picture.setAttribute('aria-hidden',String(i !== index));
        thumbnails[i].setAttribute('aria-pressed',String(i === index));
      });
      counter.querySelector('b').textContent = String(index + 1).padStart(2,'0');
      counter.style.setProperty('--offset', index * 100 + '%');
      if (manual) {
        setPaused(true);
        label.textContent = pictures[index].querySelector('img').alt;
      }
      schedule();
    }
    hero.querySelector('.slide-switch').hidden = hero.querySelector('.filmstrip').hidden = false;
    hero.querySelectorAll('[data-slide]').forEach(button =>
      button.addEventListener('click', () => select(index + Number(button.dataset.slide))));
    thumbnails.forEach((button,i) => button.addEventListener('click', () => select(i)));
    play.addEventListener('click', () => setPaused(!paused));
    hero.addEventListener('focusin', event => { if (event.target.matches(':focus-visible') && event.target !== play) setPaused(true); });
    document.addEventListener('visibilitychange',schedule);
    motion.addEventListener('change', () => setPaused(motion.matches));
    enableSwipe(hero, delta => select(index + delta));
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(([entry]) => { onscreen = entry.isIntersecting; schedule(); }).observe(hero);
    }
    setPaused(paused);
  }

  const photos = [...document.querySelectorAll('a[data-preview]')];
  if (!photos.length || !window.HTMLDialogElement) return;
  const viewer = document.createElement('dialog');
  viewer.className = 'viewer';
  viewer.setAttribute('aria-label','Photo preview');
  const icon = name => '<svg class="icon" aria-hidden="true"><use href="images/marks.svg#' + name + '"/></svg>';
  viewer.innerHTML = '<button type="button" aria-label="Previous image">' + icon('arrow') +
    '</button><figure><img alt=""><figcaption aria-live="polite"></figcaption></figure>' +
    '<button type="button" aria-label="Next image">' + icon('arrow') + '</button>' +
    '<button type="button" class="dismiss" aria-label="Close image preview" autofocus>×</button>';
  document.body.append(viewer);
  const [prev,next,close] = viewer.querySelectorAll('button');
  const display = viewer.querySelector('img');
  let current = 0;
  function render(i) {
    current = (i + photos.length) % photos.length;
    display.src = photos[current].href;
    display.alt = photos[current].querySelector('img').alt;
    viewer.querySelector('figcaption').textContent =
      (photos.length > 1 ? (current + 1) + ' / ' + photos.length + '  ·  ' : '') + display.alt;
  }
  if (photos.length === 1) prev.hidden = next.hidden = true;
  prev.addEventListener('click', () => render(current - 1));
  next.addEventListener('click', () => render(current + 1));
  close.addEventListener('click', () => viewer.close());
  viewer.addEventListener('click', e => { if (e.target === viewer) viewer.close(); });
  viewer.addEventListener('keydown', e => {
    if (e.key === 'ArrowLeft') render(current - 1);
    if (e.key === 'ArrowRight') render(current + 1);
  });
  enableSwipe(viewer, delta => render(current + delta));
  photos.forEach((photo,i) => {
    if (!photo.querySelector('.fa-expand')) photo.insertAdjacentHTML('beforeend',icon('expand'));
    photo.setAttribute('aria-haspopup','dialog');
    photo.addEventListener('click', event => {
      event.preventDefault();
      render(i);
      viewer.showModal();
    });
  });
})();
