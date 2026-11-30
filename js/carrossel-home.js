(() => {
  const carousel = document.querySelector('[data-editorial-carousel]');
  if (!carousel) return;
  const slides = [
    { id: 2, name: 'Blazer Feminino Alfaiataria', price: 'R$ 349,90', image: './image/imagens_catalogo/Blazer Alfaiataria (Femenino).png', alt: 'Blazer feminino de alfaiataria em tom claro', description: 'Alfaiataria feminina de linhas precisas e presença leve, pensada para acompanhar diferentes momentos.', title: ['Elegância', 'que permanece.'] },
    { id: 1, name: 'Blazer Slim Fit', price: 'R$ 399,90', image: './image/imagens_catalogo/Bleazer Zibelini (Masculino).png', alt: 'Blazer masculino de corte slim', description: 'Corte preciso e acabamento refinado para compor produções elegantes com personalidade.', title: ['Clássico', 'em cada detalhe.'] },
    { id: 7, name: 'Terno Masculino Clássico', price: 'R$ 899,90', image: './image/imagens_catalogo/Smoking Velvet Verde.png', alt: 'Terno masculino clássico em tecido elegante', description: 'Uma construção atemporal que une presença, conforto e alfaiataria cuidadosa.', title: ['Presença', 'que transforma.'] },
    { id: 8, name: 'Terno Feminino Slim', price: 'R$ 799,90', image: './image/imagens_catalogo/Sobretudo Cashmere (Feminino).png', alt: 'Terno feminino slim em tons neutros', description: 'Linhas contemporâneas e caimento elegante para acompanhar ocasiões especiais e o cotidiano.', title: ['Elegância', 'em movimento.'] }
  ];
  const image = carousel.querySelector('[data-slide-image]');
  const title = carousel.querySelector('[data-slide-title]');
  const dots = [...carousel.querySelectorAll('[data-carousel-dot]')];
  let index = 0;
  const progress = carousel.querySelector('[data-carousel-progress]');
  const interval = 6500;
  let timer;
  let startedAt = 0;
  let remaining = interval;
  let transitionId = 0;
  const runProgress = (duration) => {
    progress.style.transition = 'none';
    progress.style.transform = 'scaleX(0)';
    requestAnimationFrame(() => {
      progress.style.transition = `transform ${duration}ms linear`;
      progress.style.transform = 'scaleX(1)';
    });
  };
  const show = (next) => {
    const currentTransition = ++transitionId;
    index = (next + slides.length) % slides.length;
    const slide = slides[index];
    carousel.dataset.index = index;
    image.classList.add('is-changing');
    carousel.classList.add('is-entering');
    window.setTimeout(() => {
      if (currentTransition !== transitionId) return;
      image.src = slide.image;
      image.alt = slide.alt;
      carousel.querySelector('.editorial-foto').href = `./produto.php?id=${slide.id}`;
      carousel.querySelector('.editorial-foto').setAttribute('aria-label', `Conhecer ${slide.name}`);
      title.innerHTML = `<span class="linha"><span>${slide.title[0]}</span></span><span class="linha"><span>${slide.title[1]}</span></span>`;
      carousel.querySelector('[data-slide-description]').textContent = slide.description;
      carousel.querySelector('[data-slide-name]').textContent = slide.name;
      carousel.querySelector('[data-slide-price]').textContent = slide.price;
      carousel.querySelector('[data-slide-link]').href = `./produto.php?id=${slide.id}`;
      carousel.querySelector('[data-slide-index]').textContent = `LEWIS / ${String(index + 1).padStart(2, '0')}`;
      carousel.querySelector('[data-slide-number]').textContent = String(index + 1).padStart(2, '0');
      dots.forEach((dot, i) => i === index ? dot.setAttribute('aria-current', 'true') : dot.removeAttribute('aria-current'));
      image.classList.remove('is-changing');
      window.setTimeout(() => carousel.classList.remove('is-entering'), 1050);
    }, 620);
  };
  carousel.querySelector('[data-carousel-prev]').addEventListener('click', () => show(index - 1));
  carousel.querySelector('[data-carousel-next]').addEventListener('click', () => show(index + 1));
  dots.forEach(dot => dot.addEventListener('click', () => show(Number(dot.dataset.carouselDot))));
  const start = () => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || timer) return;
    startedAt = Date.now();
    runProgress(remaining);
    timer = window.setTimeout(() => { timer = null; remaining = interval; show(index + 1); start(); }, remaining);
  };
  const stop = () => {
    if (!timer) return;
    window.clearTimeout(timer);
    timer = null;
    remaining = Math.max(0, remaining - (Date.now() - startedAt));
    progress.style.transition = 'none';
    progress.style.transform = `scaleX(${1 - remaining / interval})`;
  };
  const restart = () => { stop(); remaining = interval; start(); };
  carousel.addEventListener('mouseenter', stop);
  carousel.addEventListener('mouseleave', restart);
  carousel.addEventListener('focusin', stop);
  carousel.addEventListener('focusout', (event) => { if (!carousel.contains(event.relatedTarget)) restart(); });
  carousel.addEventListener('click', (event) => { if (event.target.closest('[data-carousel-prev], [data-carousel-next], [data-carousel-dot]')) restart(); });
  const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  if (finePointer && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    carousel.addEventListener('pointermove', (event) => {
      const bounds = carousel.getBoundingClientRect();
      const x = (event.clientX - bounds.left) / bounds.width - 0.5;
      const y = (event.clientY - bounds.top) / bounds.height - 0.5;
      carousel.style.setProperty('--pointer-x', `${(x * 10).toFixed(2)}px`);
      carousel.style.setProperty('--pointer-y', `${(y * 8).toFixed(2)}px`);
    });
    carousel.addEventListener('pointerleave', () => {
      carousel.style.setProperty('--pointer-x', '0px');
      carousel.style.setProperty('--pointer-y', '0px');
    });
  }
  document.addEventListener('visibilitychange', () => document.hidden ? stop() : start());
  start();
})();
