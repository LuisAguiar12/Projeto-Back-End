(() => {
    'use strict';

    /* ==========================================================
       LEWIS — HOME
       Coreografia exclusiva da Home sincronizada com LewisMotion.
       ========================================================== */

    const raiz = document.documentElement;
    raiz.classList.add('js');

    const motor = window.LewisMotion;
    const lerp = motor?.lerp || ((a, b, t) => a + (b - a) * t);
    const limitar = motor?.limitar || ((valor, minimo, maximo) => Math.min(Math.max(valor, minimo), maximo));
    const reduzir = motor?.movimentoReduzido() ?? window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const mouseFino = motor?.ponteiroFino() ?? (window.matchMedia('(hover: hover) and (pointer: fine)').matches && !reduzir);

    const $ = (seletor, contexto = document) => contexto.querySelector(seletor);
    const $$ = (seletor, contexto = document) => [...contexto.querySelectorAll(seletor)];

    const hero = $('.hero');
    const heroImg = $('.hero-imagem');
    const botao = $('.botao-colecao');

    /* ---------- Título das coleções: palavra por palavra ---------- */

    $$('.colecoes-cabecalho h2').forEach((titulo) => {
        const texto = titulo.textContent.trim();
        titulo.setAttribute('aria-label', texto);
        titulo.innerHTML = texto
            .split(/\s+/)
            .map((palavra, indice) => `<span class="palavra" aria-hidden="true"><span style="--w:${indice}">${palavra}</span></span>`)
            .join(' ');
    });

    /* ---------- Hero: micro-parallax espacial com ponteiro ---------- */

    const estadoHero = { tx: 0, ty: 0, cx: 0, cy: 0 };

    if (hero && heroImg && mouseFino) {
        hero.addEventListener('pointerenter', () => hero.classList.add('is-interagindo'));
        hero.addEventListener('pointermove', (evento) => {
            const r = hero.getBoundingClientRect();
            const px = (evento.clientX - r.left) / r.width - 0.5;
            const py = (evento.clientY - r.top) / r.height - 0.5;
            estadoHero.tx = -px * 18;
            estadoHero.ty = -py * 12;
            motor?.solicitarQuadro();
        }, { passive: true });
        hero.addEventListener('pointerleave', () => {
            hero.classList.remove('is-interagindo');
            estadoHero.tx = 0;
            estadoHero.ty = 0;
            motor?.solicitarQuadro();
        });
    }

    /* ---------- Cards de coleção: brilho, tilt 3D e parallax ---------- */

    const cards = $$('.card-colecao').map((elemento) => {
        let brilho = $('.brilho', elemento);
        if (!brilho) {
            brilho = document.createElement('i');
            brilho.className = 'brilho';
            brilho.setAttribute('aria-hidden', 'true');
            elemento.appendChild(brilho);
        }

        return {
            el: elemento,
            img: $('img', elemento),
            tx: 0,
            ty: 0,
            cx: 0,
            cy: 0
        };
    });

    const botaoEstado = { tx: 0, ty: 0, cx: 0, cy: 0 };

    if (mouseFino) {
        cards.forEach((card) => {
            card.el.addEventListener('pointermove', (evento) => {
                const r = card.el.getBoundingClientRect();
                const px = (evento.clientX - r.left) / r.width;
                const py = (evento.clientY - r.top) / r.height;

                card.el.style.setProperty('--mx', `${(px * 100).toFixed(1)}%`);
                card.el.style.setProperty('--my', `${(py * 100).toFixed(1)}%`);
                card.el.style.setProperty('--tilt-x', `${((px - 0.5) * 6).toFixed(2)}deg`);
                card.el.style.setProperty('--tilt-y', `${((0.5 - py) * 6).toFixed(2)}deg`);

                card.tx = (px - 0.5) * 2;
                card.ty = (py - 0.5) * 2;
                motor?.solicitarQuadro();
            });

            card.el.addEventListener('pointerenter', () => {
                cards.forEach((outro) => outro.el.classList.toggle('is-dimmed', outro.el !== card.el));
            });

            card.el.addEventListener('pointerleave', () => {
                card.tx = 0;
                card.ty = 0;
                card.el.style.setProperty('--tilt-x', '0deg');
                card.el.style.setProperty('--tilt-y', '0deg');
                cards.forEach((outro) => outro.el.classList.remove('is-dimmed'));
                motor?.solicitarQuadro();
            });
        });

        if (botao) {
            botao.addEventListener('pointermove', (evento) => {
                const r = botao.getBoundingClientRect();
                const px = (evento.clientX - r.left) / r.width;
                const py = (evento.clientY - r.top) / r.height;

                botao.style.setProperty('--bx', `${(px * 100).toFixed(1)}%`);
                botao.style.setProperty('--by', `${(py * 100).toFixed(1)}%`);

                botaoEstado.tx = (px - 0.5) * 14;
                botaoEstado.ty = (py - 0.5) * 10;
                motor?.solicitarQuadro();
            });

            botao.addEventListener('pointerleave', () => {
                botaoEstado.tx = 0;
                botaoEstado.ty = 0;
                motor?.solicitarQuadro();
            });
        }
    }

    /* ---------- Loop sincronizado no motor principal ---------- */

    const atualizarHome = () => {
        let ativo = false;
        const vh = window.innerHeight;

        if (hero && heroImg && mouseFino) {
            estadoHero.cx = lerp(estadoHero.cx, estadoHero.tx, 0.08);
            estadoHero.cy = lerp(estadoHero.cy, estadoHero.ty, 0.08);
            if (Math.abs(estadoHero.cx - estadoHero.tx) > 0.05 || Math.abs(estadoHero.cy - estadoHero.ty) > 0.05) {
                ativo = true;
            }
            hero.style.setProperty('--hero-mx', `${estadoHero.cx.toFixed(2)}px`);
            hero.style.setProperty('--hero-my', `${estadoHero.cy.toFixed(2)}px`);
        }

        cards.forEach((card) => {
            const r = card.el.getBoundingClientRect();
            const visivel = r.bottom > -160 && r.top < vh + 160;

            if (mouseFino) {
                card.cx = lerp(card.cx, card.tx, 0.08);
                card.cy = lerp(card.cy, card.ty, 0.08);
                if (Math.abs(card.cx - card.tx) > 0.002 || Math.abs(card.cy - card.ty) > 0.002) {
                    ativo = true;
                }
            }

            if (!visivel || reduzir || !card.img) return;

            const centro = r.top + r.height / 2;
            const p = limitar((centro - vh / 2) / vh, -1, 1);
            const ty = -p * r.height * 0.055;
            const deslocamentoX = mouseFino ? -card.cx * 15 : 0;
            const deslocamentoY = ty - (mouseFino ? card.cy * 11 : 0);

            card.img.style.translate = `${deslocamentoX.toFixed(1)}px ${deslocamentoY.toFixed(1)}px`;
        });

        if (botao && mouseFino) {
            botaoEstado.cx = lerp(botaoEstado.cx, botaoEstado.tx, 0.12);
            botaoEstado.cy = lerp(botaoEstado.cy, botaoEstado.ty, 0.12);
            if (Math.abs(botaoEstado.cx - botaoEstado.tx) > 0.05 || Math.abs(botaoEstado.cy - botaoEstado.ty) > 0.05) {
                ativo = true;
            }
            botao.style.translate = `${botaoEstado.cx.toFixed(1)}px ${botaoEstado.cy.toFixed(1)}px`;
        }

        return ativo;
    };

    if (motor?.registrarQuadro) {
        motor.registrarQuadro(atualizarHome);
    } else {
        atualizarHome();
    }
})();
