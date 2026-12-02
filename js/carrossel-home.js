(() => {
    'use strict';

    const carrossel = document.querySelector('[data-editorial-carousel]');
    if (!carrossel) return;

    const motor = window.LewisMotion;
    const reduzido = () => motor?.movimentoReduzido() ?? window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const slides = [
        {
            id: 2,
            name: 'Blazer Feminino Alfaiataria',
            price: 'R$ 349,90',
            image: './image/imagens_catalogo/Blazer Alfaiataria (Femenino).png',
            alt: 'Blazer feminino de alfaiataria em tom claro',
            description: 'Alfaiataria feminina de linhas precisas e presença leve, pensada para acompanhar diferentes momentos.',
            title: ['Elegância', 'que permanece.']
        },
        {
            id: 1,
            name: 'Blazer Slim Fit',
            price: 'R$ 399,90',
            image: './image/imagens_catalogo/Bleazer Zibelini (Masculino).png',
            alt: 'Blazer masculino de corte slim',
            description: 'Corte preciso e acabamento refinado para compor produções elegantes com personalidade.',
            title: ['Clássico', 'em cada detalhe.']
        },
        {
            id: 7,
            name: 'Terno Masculino Clássico',
            price: 'R$ 899,90',
            image: './image/imagens_catalogo/Smoking Velvet Verde.png',
            alt: 'Terno masculino clássico em tecido elegante',
            description: 'Uma construção atemporal que une presença, conforto e alfaiataria cuidadosa.',
            title: ['Presença', 'que transforma.']
        },
        {
            id: 8,
            name: 'Terno Feminino Slim',
            price: 'R$ 799,90',
            image: './image/imagens_catalogo/Sobretudo Cashmere (Feminino).png',
            alt: 'Terno feminino slim em tons neutros',
            description: 'Linhas contemporâneas e caimento elegante para acompanhar ocasiões especiais e o cotidiano.',
            title: ['Elegância', 'em movimento.']
        }
    ];

    const fotoWrapper = carrossel.querySelector('.editorial-foto');
    const imagem = carrossel.querySelector('[data-slide-image]');
    const titulo = carrossel.querySelector('[data-slide-title]');
    const pontos = [...carrossel.querySelectorAll('[data-carousel-dot]')];
    const progresso = carrossel.querySelector('[data-carousel-progress]');

    let indice = 0;
    const intervalo = 6500;
    let temporizador = null;
    let iniciadoEm = 0;
    let restante = intervalo;
    let idTransicao = 0;

    const animarProgresso = (duracao) => {
        if (!progresso) return;
        progresso.style.transition = 'none';
        progresso.style.transform = 'scaleX(0)';
        requestAnimationFrame(() => {
            progresso.style.transition = `transform ${duracao}ms linear`;
            progresso.style.transform = 'scaleX(1)';
        });
    };

    const exibirSlide = (proximo) => {
        const transicaoAtual = ++idTransicao;
        indice = (proximo + slides.length) % slides.length;
        const slide = slides[indice];
        carrossel.dataset.index = String(indice);

        const atrasoSaida = reduzido() ? 0 : 420;
        if (!reduzido()) {
            imagem?.classList.add('is-changing');
            fotoWrapper?.classList.add('is-trocando');
            carrossel.classList.remove('is-entering');
            carrossel.classList.add('is-saindo');
        }

        window.setTimeout(() => {
            if (transicaoAtual !== idTransicao) return;

            if (imagem) {
                imagem.src = slide.image;
                imagem.alt = slide.alt;
            }
            if (fotoWrapper) {
                fotoWrapper.href = `./produto.php?id=${slide.id}`;
                fotoWrapper.setAttribute('aria-label', `Conhecer ${slide.name}`);
            }

            if (titulo) {
                delete titulo.dataset.revealPreparado;
                titulo.innerHTML = `<span class="linha"><span>${slide.title[0]}</span></span><span class="linha"><span>${slide.title[1]}</span></span>`;
                motor?.prepararTitulos(carrossel);
                titulo.classList.add('is-visible');
            }

            const descEl = carrossel.querySelector('[data-slide-description]');
            const nomeEl = carrossel.querySelector('[data-slide-name]');
            const precoEl = carrossel.querySelector('[data-slide-price]');
            const linkEl = carrossel.querySelector('[data-slide-link]');
            const indiceFotoEl = carrossel.querySelector('[data-slide-index]');
            const numeroEl = carrossel.querySelector('[data-slide-number]');

            if (descEl) descEl.textContent = slide.description;
            if (nomeEl) nomeEl.textContent = slide.name;
            if (precoEl) precoEl.textContent = slide.price;
            if (linkEl) linkEl.href = `./produto.php?id=${slide.id}`;
            if (indiceFotoEl) indiceFotoEl.textContent = `LEWIS / ${String(indice + 1).padStart(2, '0')}`;
            if (numeroEl) numeroEl.textContent = String(indice + 1).padStart(2, '0');

            pontos.forEach((ponto, i) => {
                if (i === indice) ponto.setAttribute('aria-current', 'true');
                else ponto.removeAttribute('aria-current');
            });

            carrossel.classList.remove('is-saindo');
            imagem?.classList.remove('is-changing');
            fotoWrapper?.classList.remove('is-trocando');

            if (!reduzido()) {
                void carrossel.offsetWidth;
                carrossel.classList.add('is-entering');
                window.setTimeout(() => {
                    if (transicaoAtual === idTransicao) carrossel.classList.remove('is-entering');
                }, 1150);
            }
        }, atrasoSaida);
    };

    carrossel.querySelector('[data-carousel-prev]')?.addEventListener('click', () => exibirSlide(indice - 1));
    carrossel.querySelector('[data-carousel-next]')?.addEventListener('click', () => exibirSlide(indice + 1));
    pontos.forEach((ponto) => {
        ponto.addEventListener('click', () => exibirSlide(Number(ponto.dataset.carouselDot)));
    });

    const iniciar = () => {
        if (reduzido() || temporizador) return;
        iniciadoEm = Date.now();
        animarProgresso(restante);
        temporizador = window.setTimeout(() => {
            temporizador = null;
            restante = intervalo;
            exibirSlide(indice + 1);
            iniciar();
        }, restante);
    };

    const parar = () => {
        if (!temporizador) return;
        window.clearTimeout(temporizador);
        temporizador = null;
        restante = Math.max(0, restante - (Date.now() - iniciadoEm));
        if (progresso) {
            progresso.style.transition = 'none';
            progresso.style.transform = `scaleX(${1 - restante / intervalo})`;
        }
    };

    const reiniciar = () => {
        parar();
        restante = intervalo;
        iniciar();
    };

    carrossel.addEventListener('mouseenter', parar);
    carrossel.addEventListener('mouseleave', reiniciar);
    carrossel.addEventListener('focusin', parar);
    carrossel.addEventListener('focusout', (evento) => {
        if (!carrossel.contains(evento.relatedTarget)) reiniciar();
    });
    carrossel.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-carousel-prev], [data-carousel-next], [data-carousel-dot]')) {
            reiniciar();
        }
    });

    // Gesto tátil horizontal em dispositivos touch
    let inicioX = null;
    carrossel.addEventListener('pointerdown', (evento) => {
        if (evento.pointerType === 'touch') inicioX = evento.clientX;
    }, { passive: true });
    carrossel.addEventListener('pointerup', (evento) => {
        if (inicioX === null) return;
        const deltaX = evento.clientX - inicioX;
        inicioX = null;
        if (Math.abs(deltaX) > 48) {
            exibirSlide(deltaX < 0 ? indice + 1 : indice - 1);
            reiniciar();
        }
    }, { passive: true });

    const ponteiroFino = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    if (ponteiroFino && !reduzido()) {
        carrossel.addEventListener('pointermove', (evento) => {
            const limites = carrossel.getBoundingClientRect();
            const x = (evento.clientX - limites.left) / limites.width - 0.5;
            const y = (evento.clientY - limites.top) / limites.height - 0.5;
            carrossel.style.setProperty('--pointer-x', `${(x * 12).toFixed(2)}px`);
            carrossel.style.setProperty('--pointer-y', `${(y * 9).toFixed(2)}px`);
        });
        carrossel.addEventListener('pointerleave', () => {
            carrossel.style.setProperty('--pointer-x', '0px');
            carrossel.style.setProperty('--pointer-y', '0px');
        });
    }

    document.addEventListener('visibilitychange', () => (document.hidden ? parar() : iniciar()));
    iniciar();
})();
