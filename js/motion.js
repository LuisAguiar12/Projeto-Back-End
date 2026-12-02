(() => {
    'use strict';

    const raiz = document.documentElement;
    const corpo = document.body;
    const consultaReducao = window.matchMedia('(prefers-reduced-motion: reduce)');
    const ponteiroFino = window.matchMedia('(hover: hover) and (pointer: fine)');
    let movimentoReduzido = consultaReducao.matches;

    const lerp = (inicio, fim, fator) => inicio + (fim - inicio) * fator;
    const limitar = (valor, minimo, maximo) => Math.min(Math.max(valor, minimo), maximo);

    /* ----------------------------------------------------------
       0. Preloader editorial de primeira visita
       ---------------------------------------------------------- */

    const preloader = document.querySelector('.lewis-preloader');
    let encerrarPreloader = null;

    if (preloader && raiz.classList.contains('lewis-preloader-ativo') && !movimentoReduzido) {
        const contador = preloader.querySelector('[data-preloader-contador]');
        const barra = preloader.querySelector('[data-preloader-barra]');
        const imagens = [...document.images].filter((imagem) => imagem.loading !== 'lazy');
        const inicioPreloader = performance.now();
        let progressoAtual = 0;
        let progressoAlvo = 0.12;
        let carregamentoCompleto = document.readyState === 'complete';
        let rafPreloader = 0;
        let encerrado = false;
        let timerSeguranca = 0;

        const atualizarProgressoImagens = () => {
            if (!imagens.length) {
                progressoAlvo = Math.max(progressoAlvo, 0.82);
                return;
            }

            const concluidas = imagens.filter((imagem) => imagem.complete).length;
            progressoAlvo = Math.max(progressoAlvo, 0.12 + (concluidas / imagens.length) * 0.78);
        };

        const removerPreloader = () => {
            if (encerrado) return;
            encerrado = true;
            if (timerSeguranca) window.clearTimeout(timerSeguranca);
            if (rafPreloader) cancelAnimationFrame(rafPreloader);

            const finalizar = () => {
                raiz.classList.remove('lewis-preloader-ativo');
                preloader.remove();
            };

            preloader.classList.add('is-saindo');
            preloader.addEventListener('transitionend', (evento) => {
                if (evento.propertyName === 'opacity') finalizar();
            }, { once: true });
            window.setTimeout(finalizar, 820);
        };
        encerrarPreloader = removerPreloader;

        const marcarCarregamentoCompleto = () => {
            carregamentoCompleto = true;
            progressoAlvo = 1;
        };

        imagens.forEach((imagem) => {
            if (imagem.complete) return;
            imagem.addEventListener('load', atualizarProgressoImagens, { once: true });
            imagem.addEventListener('error', atualizarProgressoImagens, { once: true });
        });
        atualizarProgressoImagens();

        if (carregamentoCompleto) marcarCarregamentoCompleto();
        else window.addEventListener('load', marcarCarregamentoCompleto, { once: true });

        timerSeguranca = window.setTimeout(marcarCarregamentoCompleto, 3600);

        const animarPreloader = (agora) => {
            progressoAtual = lerp(progressoAtual, progressoAlvo, 0.085);
            if (carregamentoCompleto && agora - inicioPreloader > 760) progressoAtual = Math.max(progressoAtual, 1);

            const porcentagem = Math.min(100, Math.round(progressoAtual * 100));
            if (contador) contador.textContent = String(porcentagem).padStart(2, '0');
            if (barra) barra.style.setProperty('--preloader-progresso', `${porcentagem}%`);

            if (carregamentoCompleto && progressoAtual >= 1 && agora - inicioPreloader >= 760) {
                removerPreloader();
                return;
            }
            rafPreloader = requestAnimationFrame(animarPreloader);
        };

        rafPreloader = requestAnimationFrame(animarPreloader);
    } else {
        preloader?.remove();
        raiz.classList.remove('lewis-preloader-ativo');
    }

    /* ----------------------------------------------------------
       1. Cortina de transição editorial entre páginas
       ---------------------------------------------------------- */

    const CHAVE_TRANSICAO = 'lewis-transicao-entrada';
    let cortina = null;

    if (!movimentoReduzido) {
        cortina = document.createElement('div');
        cortina.className = 'lewis-cortina-pagina';
        cortina.setAttribute('aria-hidden', 'true');
        cortina.innerHTML = '<span class="lewis-cortina-marca"><span>LEWIS</span><i aria-hidden="true"></i></span>';
        corpo.appendChild(cortina);

        if (sessionStorage.getItem(CHAVE_TRANSICAO) === '1') {
            sessionStorage.removeItem(CHAVE_TRANSICAO);
            cortina.classList.add('is-pronta');
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    cortina.classList.remove('is-pronta');
                    cortina.classList.add('is-revelando');
                });
            });
            window.setTimeout(() => {
                cortina.classList.remove('is-revelando');
            }, 720);
        }

        window.addEventListener('pageshow', (evento) => {
            if (!evento.persisted || !cortina) return;
            cortina.classList.remove('is-cobrindo', 'is-pronta', 'is-revelando');
        });

        document.addEventListener('click', (evento) => {
            if (movimentoReduzido || evento.defaultPrevented) return;
            if (evento.button !== 0 || evento.metaKey || evento.ctrlKey || evento.shiftKey || evento.altKey) return;

            const link = evento.target.closest('a[href]');
            if (!link || link.hasAttribute('download') || link.dataset.semTransicao !== undefined) return;
            if (link.target && link.target !== '_self') return;

            const href = link.getAttribute('href') || '';
            if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:') || href.startsWith('javascript:')) return;

            let destino;
            try {
                destino = new URL(link.href, location.href);
            } catch {
                return;
            }

            if (destino.origin !== location.origin) return;
            if (destino.pathname === location.pathname && destino.search === location.search && destino.hash) return;

            evento.preventDefault();
            sessionStorage.setItem(CHAVE_TRANSICAO, '1');
            cortina.classList.remove('is-revelando', 'is-pronta');
            cortina.classList.add('is-cobrindo');

            window.setTimeout(() => {
                location.assign(destino.href);
            }, 420);
        });
    }

    /* ----------------------------------------------------------
       2. Preparação de títulos mascarados, cortinas e revelações
       ---------------------------------------------------------- */

    const prepararTitulos = (escopo = document) => {
        escopo.querySelectorAll('[data-reveal]').forEach((titulo) => {
            if (titulo.dataset.revealPreparado === '1') return;
            titulo.dataset.revealPreparado = '1';

            const linhas = [...titulo.querySelectorAll(':scope > .linha')];
            if (linhas.length > 0) {
                linhas.forEach((linha, indice) => {
                    linha.classList.add('reveal-line');
                    if (linha.firstElementChild) {
                        linha.firstElementChild.dataset.revealInner = '';
                    }
                    linha.style.setProperty('--reveal-delay', indice);
                });
                return;
            }

            if (titulo.closest('.colecoes-cabecalho')) return;

            const mascara = document.createElement('span');
            mascara.className = 'lewis-titulo-mascara';
            const miolo = document.createElement('span');
            while (titulo.firstChild) {
                miolo.appendChild(titulo.firstChild);
            }
            mascara.appendChild(miolo);
            titulo.appendChild(mascara);
        });
    };

    const adicionarRevelacao = (seletor, classe = 'motion-reveal') => {
        document.querySelectorAll(seletor).forEach((elemento) => {
            elemento.classList.add(classe);
        });
    };

    prepararTitulos();

    adicionarRevelacao('.editorial-texto, .catalogo-banner, .catalogo-resumo, .catalogo-filtros, .catalogo-busca, .catalogo-vazio');
    adicionarRevelacao('.produto-detalhe > .produto-voltar, .produto-galeria, .produto-compra, .produto-descricao, .produto-descricao dl div, .produto-nao-encontrado');
    adicionarRevelacao('.favoritos-pagina > h1, .favoritos-introducao, .favoritos-erro, .favoritos-vazio');
    adicionarRevelacao('.pagamento-form fieldset, .pagamento-resumo, .pagamento-sucesso');
    adicionarRevelacao('.carrinho-resumo, .carrinho-vazio');
    adicionarRevelacao('.site-footer');

    document.querySelectorAll('.produtos-grade, .favoritos-grade, .colecoes-grade').forEach((grade) => {
        [...grade.children].forEach((card) => {
            card.classList.add('reveal-up');
        });
    });

    document.querySelectorAll('.produto-galeria, [data-curtain]').forEach((elemento) => {
        elemento.classList.add('image-reveal');
    });

    const elementosRevelacao = () => document.querySelectorAll('.reveal, .reveal-up, .reveal-fade, .motion-reveal, [data-reveal], .image-reveal');

    const revelarElemento = (elemento, atrasoMs = 0) => {
        if (atrasoMs > 0 && !elemento.style.getPropertyValue('--reveal-delay')) {
            elemento.style.setProperty('--reveal-delay', `${atrasoMs}ms`);
        }
        elemento.classList.add('is-visible');
        if (elemento.classList.contains('reveal')) {
            elemento.classList.add('visivel');
        }
        if (elemento.classList.contains('image-reveal') || elemento.hasAttribute('data-curtain')) {
            elemento.classList.add('image-visible');
        }
    };

    let observadorRevelacao = null;

    if (movimentoReduzido || !('IntersectionObserver' in window)) {
        elementosRevelacao().forEach((el) => revelarElemento(el));
    } else {
        observadorRevelacao = new IntersectionObserver((entradas, obs) => {
            let indiceCascata = 0;
            entradas.forEach((entrada) => {
                if (!entrada.isIntersecting) return;

                const el = entrada.target;
                const emGrade = el.parentElement?.matches('.produtos-grade, .favoritos-grade, .colecoes-grade, .beneficios, .carrinho-itens');
                const atraso = emGrade ? Math.min(indiceCascata, 6) * 65 : 0;
                if (emGrade) indiceCascata += 1;

                revelarElemento(el, atraso);
                obs.unobserve(el);
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -28px 0px' });

        elementosRevelacao().forEach((el) => observadorRevelacao.observe(el));
    }

    raiz.classList.add('motion-ready');

    const hero = document.querySelector('.hero');
    if (hero) {
        requestAnimationFrame(() => {
            requestAnimationFrame(() => hero.classList.add('is-animated'));
        });
    }

    /* ----------------------------------------------------------
       3. Motor único de rolagem fluida, velocidade e parallax
       ---------------------------------------------------------- */

    let barraProgresso = document.querySelector('.progresso');
    if (!barraProgresso) {
        barraProgresso = document.createElement('div');
        barraProgresso.className = 'progresso';
        barraProgresso.setAttribute('aria-hidden', 'true');
        corpo.prepend(barraProgresso);
    }

    const header = document.querySelector('.header');
    const heroMidia = document.querySelector('.hero-midia');
    const heroConteudo = document.querySelector('.hero-conteudo');
    const footer = document.querySelector('.site-footer');
    const elementosParallax = [...document.querySelectorAll('.editorial-foto img, .catalogo-banner img, .produto-galeria img')];
    const gradesVelocidade = [...document.querySelectorAll('.produtos-grade, .favoritos-grade')];

    const usarRolagemFluida = ponteiroFino.matches && !movimentoReduzido;
    if (usarRolagemFluida) {
        raiz.classList.add('lewis-rolagem-fluida');
    }

    let rolagemAlvo = window.scrollY;
    let rolagemAtual = window.scrollY;
    let ultimaRolagem = window.scrollY;
    let velocidadeSuave = 0;
    let quadroAtivo = 0;
    let rolandoProgramatico = false;
    const ouvintesQuadro = new Set();

    const solicitarQuadro = () => {
        if (!quadroAtivo) {
            quadroAtivo = requestAnimationFrame(executarQuadro);
        }
    };

    const atualizarEstadoRolagem = (yAtual, velocidade) => {
        const alturaMax = Math.max(1, raiz.scrollHeight - window.innerHeight);
        const progresso = limitar(yAtual / alturaMax, 0, 1);
        barraProgresso.style.setProperty('--p', progresso.toFixed(4));

        if (header) {
            const rolado = yAtual > 36;
            header.classList.toggle('is-scrolled', rolado);
            header.classList.toggle('compacto', rolado);
        }

        if (movimentoReduzido) return;

        const alturaTela = window.innerHeight;

        if (hero && heroMidia && heroConteudo) {
            const alturaHero = hero.offsetHeight || alturaTela;
            if (yAtual < alturaHero * 1.35) {
                heroMidia.style.setProperty('--py', `${(yAtual * 0.22).toFixed(1)}px`);
                heroConteudo.style.setProperty('--hy', `${(yAtual * 0.14).toFixed(1)}px`);
                heroConteudo.style.setProperty('--ho', (1 - limitar(yAtual / (alturaHero * 0.72), 0, 1)).toFixed(3));
            }
        }

        elementosParallax.forEach((el) => {
            const rect = el.getBoundingClientRect();
            if (rect.bottom < -100 || rect.top > alturaTela + 100) return;
            const distancia = (rect.top + rect.height / 2 - alturaTela / 2) / alturaTela;
            const deslocamento = limitar(-distancia * 20, -28, 28);
            el.style.setProperty('--scroll-parallax', `${deslocamento.toFixed(1)}px`);
        });

        if (footer) {
            const rect = footer.getBoundingClientRect();
            if (rect.top < alturaTela + 80 && rect.bottom > -80) {
                const distancia = (rect.top + rect.height / 2 - alturaTela / 2) / alturaTela;
                footer.style.setProperty('--scroll-parallax', `${limitar(-distancia * 14, -18, 18).toFixed(1)}px`);
            }
        }

        const velNormalizada = limitar(velocidade * 0.12, -5, 5);
        gradesVelocidade.forEach((grade) => {
            grade.style.setProperty('--scroll-vel', velNormalizada.toFixed(2));
            grade.style.setProperty('--scroll-skew', `${(-velNormalizada * 0.12).toFixed(2)}deg`);
        });
    };

    function executarQuadro() {
        quadroAtivo = 0;
        let continuar = false;

        if (usarRolagemFluida) {
            const diferenca = rolagemAlvo - rolagemAtual;
            if (Math.abs(diferenca) > 0.35) {
                rolagemAtual = lerp(rolagemAtual, rolagemAlvo, 0.115);
                rolandoProgramatico = true;
                window.scrollTo(0, rolagemAtual);
                rolandoProgramatico = false;
                continuar = true;
            } else if (Math.abs(diferenca) > 0.01) {
                rolagemAtual = rolagemAlvo;
                rolandoProgramatico = true;
                window.scrollTo(0, rolagemAtual);
                rolandoProgramatico = false;
            }
        } else {
            rolagemAtual = window.scrollY;
            rolagemAlvo = rolagemAtual;
        }

        const deltaInstantaneo = rolagemAtual - ultimaRolagem;
        ultimaRolagem = rolagemAtual;
        velocidadeSuave = lerp(velocidadeSuave, deltaInstantaneo, 0.22);

        if (Math.abs(velocidadeSuave) > 0.08) {
            continuar = true;
        } else {
            velocidadeSuave = 0;
        }

        atualizarEstadoRolagem(rolagemAtual, velocidadeSuave);

        ouvintesQuadro.forEach((callback) => {
            if (callback(rolagemAtual, velocidadeSuave) === true) {
                continuar = true;
            }
        });

        if (continuar) {
            solicitarQuadro();
        }
    }

    const temAncoraRolavelInterna = (alvo) => {
        let atual = alvo instanceof Element ? alvo : null;
        while (atual && atual !== corpo) {
            const estilo = window.getComputedStyle(atual);
            const overflowY = estilo.overflowY;
            if ((overflowY === 'auto' || overflowY === 'scroll') && atual.scrollHeight > atual.clientHeight + 2) {
                return true;
            }
            atual = atual.parentElement;
        }
        return false;
    };

    if (usarRolagemFluida) {
        window.addEventListener('wheel', (evento) => {
            if (evento.ctrlKey || evento.defaultPrevented || temAncoraRolavelInterna(evento.target)) return;
            evento.preventDefault();

            let delta = evento.deltaY;
            if (evento.deltaMode === 1) delta *= 32;
            else if (evento.deltaMode === 2) delta *= window.innerHeight;

            const maxScroll = Math.max(0, raiz.scrollHeight - window.innerHeight);
            rolagemAlvo = limitar(rolagemAlvo + delta, 0, maxScroll);
            solicitarQuadro();
        }, { passive: false });
    }

    window.addEventListener('scroll', () => {
        if (!rolandoProgramatico) {
            rolagemAlvo = window.scrollY;
            if (!usarRolagemFluida) rolagemAtual = rolagemAlvo;
            else if (Math.abs(window.scrollY - rolagemAtual) > 3) rolagemAtual = window.scrollY;
        }
        solicitarQuadro();
    }, { passive: true });

    window.addEventListener('resize', () => {
        const maxScroll = Math.max(0, raiz.scrollHeight - window.innerHeight);
        rolagemAlvo = limitar(rolagemAlvo, 0, maxScroll);
        rolagemAtual = limitar(rolagemAtual, 0, maxScroll);
        solicitarQuadro();
    }, { passive: true });

    // Garante sincronização se o script de restauração do footer ajustar o scroll.
    requestAnimationFrame(() => {
        rolagemAlvo = window.scrollY;
        rolagemAtual = window.scrollY;
        ultimaRolagem = window.scrollY;
        atualizarEstadoRolagem(rolagemAtual, 0);
        solicitarQuadro();
    });

    /* ----------------------------------------------------------
       4. Atmosfera em Canvas: fios de seda e poeira dourada
       ---------------------------------------------------------- */

    const iniciarAtmosfera = (container, opcoes = {}) => {
        if (!container || movimentoReduzido) return;

        const canvas = document.createElement('canvas');
        canvas.className = 'lewis-atmosfera';
        canvas.setAttribute('aria-hidden', 'true');
        container.prepend(canvas);

        const ctx = canvas.getContext('2d', { alpha: true });
        if (!ctx) return;

        const qtdParticulas = opcoes.particulas ?? 22;
        const qtdFios = opcoes.fios ?? 3;
        let largura = 0;
        let altura = 0;
        let dpr = 1;
        let visivel = false;
        let rafAtmosfera = 0;
        let tempo = Math.random() * 100;
        let ponteiroX = 0.5;
        let ponteiroY = 0.5;
        let ponteiroSuaveX = 0.5;
        let ponteiroSuaveY = 0.5;

        const particulas = Array.from({ length: qtdParticulas }, () => ({
            x: Math.random(),
            y: Math.random(),
            z: 0.35 + Math.random() * 0.65,
            raio: 0.7 + Math.random() * 1.5,
            vx: (Math.random() - 0.5) * 0.00022,
            vy: -0.00018 - Math.random() * 0.00032,
            fase: Math.random() * Math.PI * 2,
            alfa: 0.16 + Math.random() * 0.36
        }));

        const redimensionar = () => {
            const rect = container.getBoundingClientRect();
            largura = Math.max(1, Math.floor(rect.width));
            altura = Math.max(1, Math.floor(rect.height));
            dpr = Math.min(window.devicePixelRatio || 1, 2);
            canvas.width = largura * dpr;
            canvas.height = altura * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        };

        const desenhar = () => {
            rafAtmosfera = 0;
            if (!visivel || document.hidden || movimentoReduzido) return;

            tempo += 0.012 + Math.min(0.025, Math.abs(velocidadeSuave) * 0.0012);
            ponteiroSuaveX = lerp(ponteiroSuaveX, ponteiroX, 0.04);
            ponteiroSuaveY = lerp(ponteiroSuaveY, ponteiroY, 0.04);

            ctx.clearRect(0, 0, largura, altura);

            // Fios de seda dourados translúcidos
            for (let i = 0; i < qtdFios; i++) {
                const baseY = altura * (0.28 + i * 0.24);
                const amp = 22 + i * 10;
                const deslocPonteiro = (ponteiroSuaveY - 0.5) * (36 + i * 14);

                ctx.beginPath();
                ctx.moveTo(-20, baseY + Math.sin(tempo + i) * amp);

                const passos = 5;
                for (let s = 1; s <= passos; s++) {
                    const px = (largura + 40) * (s / passos) - 20;
                    const cpx = px - (largura / passos) * 0.5;
                    const onda = Math.sin(tempo * 0.85 + s * 0.9 + i * 1.4) * amp;
                    const cpy = baseY + onda + deslocPonteiro * Math.sin((s / passos) * Math.PI);
                    const py = baseY + Math.cos(tempo * 0.75 + s * 1.1 + i) * (amp * 0.7) + deslocPonteiro * 0.45;
                    ctx.quadraticCurveTo(cpx, cpy, px, py);
                }

                ctx.strokeStyle = `rgba(214, 183, 122, ${0.055 + i * 0.02})`;
                ctx.lineWidth = 1;
                ctx.stroke();
            }

            // Poeira dourada em profundidade
            const impulsoScroll = velocidadeSuave * 0.00018;
            particulas.forEach((p) => {
                p.x += p.vx + (ponteiroSuaveX - 0.5) * 0.00028 * p.z;
                p.y += p.vy * p.z - impulsoScroll * p.z;

                if (p.y < -0.04) p.y = 1.04;
                if (p.y > 1.04) p.y = -0.04;
                if (p.x < -0.04) p.x = 1.04;
                if (p.x > 1.04) p.x = -0.04;

                const brilho = 0.55 + 0.45 * Math.sin(tempo * 1.6 + p.fase);
                const xTela = p.x * largura;
                const yTela = p.y * altura;

                ctx.beginPath();
                ctx.arc(xTela, yTela, p.raio * p.z, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(214, 183, 122, ${(p.alfa * brilho).toFixed(3)})`;
                ctx.fill();
            });

            rafAtmosfera = requestAnimationFrame(desenhar);
        };

        const iniciarLoop = () => {
            if (!rafAtmosfera && visivel && !document.hidden && !movimentoReduzido) {
                rafAtmosfera = requestAnimationFrame(desenhar);
            }
        };

        if (ponteiroFino.matches) {
            container.addEventListener('pointermove', (evento) => {
                const rect = container.getBoundingClientRect();
                ponteiroX = limitar((evento.clientX - rect.left) / Math.max(1, rect.width), 0, 1);
                ponteiroY = limitar((evento.clientY - rect.top) / Math.max(1, rect.height), 0, 1);
            }, { passive: true });
        }

        redimensionar();
        window.addEventListener('resize', redimensionar, { passive: true });
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) iniciarLoop();
        });

        if ('IntersectionObserver' in window) {
            const obs = new IntersectionObserver((entradas) => {
                entradas.forEach((entrada) => {
                    visivel = entrada.isIntersecting;
                    if (visivel) iniciarLoop();
                });
            }, { threshold: 0.02 });
            obs.observe(container);
        } else {
            visivel = true;
            iniciarLoop();
        }
    };

    iniciarAtmosfera(document.querySelector('.hero'), { particulas: 24, fios: 3 });
    iniciarAtmosfera(document.querySelector('.editorial-destaque'), { particulas: 16, fios: 2 });
    iniciarAtmosfera(document.querySelector('.site-footer'), { particulas: 12, fios: 2 });

    /* ----------------------------------------------------------
       5. Painel de busca no cabeçalho
       ---------------------------------------------------------- */

    const botaoBusca = document.querySelector('.header-busca-toggle');
    const painelBusca = document.querySelector('#busca-site');
    if (botaoBusca && painelBusca) {
        const definirBuscaAberta = (aberta) => {
            painelBusca.hidden = !aberta;
            botaoBusca.setAttribute('aria-expanded', String(aberta));
            if (aberta) window.setTimeout(() => painelBusca.querySelector('input')?.focus(), 40);
        };
        botaoBusca.addEventListener('click', () => definirBuscaAberta(painelBusca.hidden));
        document.addEventListener('keydown', (evento) => {
            if (evento.key !== 'Escape' || painelBusca.hidden) return;
            definirBuscaAberta(false);
            botaoBusca.focus();
        });
        document.addEventListener('pointerdown', (evento) => {
            if (!painelBusca.hidden && !painelBusca.contains(evento.target) && !botaoBusca.contains(evento.target)) {
                definirBuscaAberta(false);
            }
        });
    }

    /* ----------------------------------------------------------
       6. Controles magnéticos, onda dourada, tilt e lupa
       ---------------------------------------------------------- */

    const alvosMagneticos = document.querySelectorAll('.editorial-cta, .botao-adicionar-carrinho, .botao-comprar-agora, .carrinho-finalizar, .carrinho-continuar, .botao-finalizar-pedido, .carrinho-vazio a, .produto-favorito button, .favorito-remover button, .produto-favoritar button, .catalogo-busca button, .busca-site button, .botao-voltar-catalogo, .produto-voltar, .produto-tamanhos label, .header .menu-link, .header .header-acoes a, .header .header-busca-toggle');

    document.querySelectorAll('[data-image-viewer-open]').forEach((botao) => {
        const visualizador = document.getElementById(botao.getAttribute('aria-controls'));
        if (!visualizador || typeof visualizador.showModal !== 'function') return;

        const fechar = visualizador.querySelector('[data-image-viewer-close]');
        botao.addEventListener('click', () => visualizador.showModal());
        fechar?.addEventListener('click', () => visualizador.close());
        visualizador.addEventListener('click', (evento) => {
            if (evento.target === visualizador) visualizador.close();
        });
    });

    if (ponteiroFino.matches && !movimentoReduzido) {
        alvosMagneticos.forEach((controle) => {
            controle.classList.add('motion-magnetic');
            controle.addEventListener('pointermove', (evento) => {
                const rect = controle.getBoundingClientRect();
                const dx = (evento.clientX - rect.left - rect.width / 2) / rect.width;
                const dy = (evento.clientY - rect.top - rect.height / 2) / rect.height;
                controle.style.setProperty('--mag-x', `${(dx * 6).toFixed(1)}px`);
                controle.style.setProperty('--mag-y', `${(dy * 5).toFixed(1)}px`);
            });
            controle.addEventListener('pointerleave', () => {
                controle.style.setProperty('--mag-x', '0px');
                controle.style.setProperty('--mag-y', '0px');
            });
        });

        // Tilt 3D e luz especular nos cards do catálogo
        document.querySelectorAll('.produto-card').forEach((card) => {
            card.addEventListener('pointermove', (evento) => {
                const rect = card.getBoundingClientRect();
                const px = (evento.clientX - rect.left) / rect.width;
                const py = (evento.clientY - rect.top) / rect.height;
                card.style.setProperty('--mx', `${(px * 100).toFixed(1)}%`);
                card.style.setProperty('--my', `${(py * 100).toFixed(1)}%`);
                card.style.setProperty('--card-tilt-x', `${((px - 0.5) * 4.5).toFixed(2)}deg`);
                card.style.setProperty('--card-tilt-y', `${((0.5 - py) * 4.5).toFixed(2)}deg`);
            });
            card.addEventListener('pointerleave', () => {
                card.style.setProperty('--card-tilt-x', '0deg');
                card.style.setProperty('--card-tilt-y', '0deg');
            });
        });

        // Lupa editorial na página do produto
        const galeriaProduto = document.querySelector('.produto-galeria');
        if (galeriaProduto) {
            galeriaProduto.addEventListener('pointerenter', () => {
                galeriaProduto.classList.add('is-lupa');
            });
            galeriaProduto.addEventListener('pointermove', (evento) => {
                const rect = galeriaProduto.getBoundingClientRect();
                const px = limitar(((evento.clientX - rect.left) / rect.width) * 100, 5, 95);
                const py = limitar(((evento.clientY - rect.top) / rect.height) * 100, 5, 95);
                galeriaProduto.style.setProperty('--lupa-x', `${px.toFixed(1)}%`);
                galeriaProduto.style.setProperty('--lupa-y', `${py.toFixed(1)}%`);
            });
            galeriaProduto.addEventListener('pointerleave', () => {
                galeriaProduto.classList.remove('is-lupa');
                galeriaProduto.style.setProperty('--lupa-x', '50%');
                galeriaProduto.style.setProperty('--lupa-y', '50%');
            });
        }
    }

    const dispararFaiscas = (origemX, origemY) => {
        if (movimentoReduzido) return;
        for (let i = 0; i < 8; i++) {
            const angulo = (Math.PI * 2 * i) / 8 + (Math.random() - 0.5) * 0.35;
            const distancia = 18 + Math.random() * 20;
            const faisca = document.createElement('span');
            faisca.className = 'lewis-faisca';
            faisca.style.left = `${origemX}px`;
            faisca.style.top = `${origemY}px`;
            faisca.style.setProperty('--fx', `${(Math.cos(angulo) * distancia).toFixed(1)}px`);
            faisca.style.setProperty('--fy', `${(Math.sin(angulo) * distancia).toFixed(1)}px`);
            corpo.appendChild(faisca);
            faisca.addEventListener('animationend', () => faisca.remove(), { once: true });
        }
    };

    document.addEventListener('pointerdown', (evento) => {
        if (movimentoReduzido) return;

        const controle = evento.target.closest('button, .botao-voltar-catalogo, .produto-voltar, .filtro, .card-colecao');
        if (controle) {
            const rect = controle.getBoundingClientRect();
            controle.classList.add('motion-interactive');
            const onda = document.createElement('span');
            onda.className = 'motion-ripple';
            onda.style.left = `${evento.clientX - rect.left}px`;
            onda.style.top = `${evento.clientY - rect.top}px`;
            controle.appendChild(onda);
            onda.addEventListener('animationend', () => onda.remove(), { once: true });
        }

        const botaoFavorito = evento.target.closest('.produto-favorito button, .produto-favoritar button');
        if (botaoFavorito) {
            const rect = botaoFavorito.getBoundingClientRect();
            dispararFaiscas(rect.left + rect.width / 2, rect.top + rect.height / 2);
        }
    });

    /* ----------------------------------------------------------
       7. Cursor duplo editorial com deformação por velocidade
       ---------------------------------------------------------- */

    if (ponteiroFino.matches && !movimentoReduzido) {
        const ponto = document.createElement('div');
        ponto.className = 'motion-cursor-ponto';
        ponto.setAttribute('aria-hidden', 'true');

        const anel = document.createElement('div');
        anel.className = 'motion-cursor';
        anel.setAttribute('aria-hidden', 'true');

        corpo.append(anel, ponto);
        corpo.classList.add('motion-cursor-ready');

        let mouseX = -60;
        let mouseY = -60;
        let anelX = mouseX;
        let anelY = mouseY;
        let quadroCursor = 0;
        let modoEtiqueta = false;

        const desenharCursor = () => {
            anelX = lerp(anelX, mouseX, 0.17);
            anelY = lerp(anelY, mouseY, 0.17);

            const dx = mouseX - anelX;
            const dy = mouseY - anelY;
            const velocidade = Math.hypot(dx, dy);

            ponto.style.transform = `translate3d(${mouseX}px, ${mouseY}px, 0) translate(-50%, -50%)`;

            if (!modoEtiqueta && velocidade > 0.6) {
                const angulo = Math.atan2(dy, dx) * (180 / Math.PI);
                const estiramento = Math.min(velocidade * 0.015, 0.32);
                anel.style.transform = `translate3d(${anelX}px, ${anelY}px, 0) translate(-50%, -50%) rotate(${angulo.toFixed(1)}deg) scale(${(1 + estiramento).toFixed(3)}, ${(1 - estiramento * 0.45).toFixed(3)})`;
            } else {
                anel.style.transform = `translate3d(${anelX}px, ${anelY}px, 0) translate(-50%, -50%)`;
            }

            if (Math.abs(dx) > 0.35 || Math.abs(dy) > 0.35) {
                quadroCursor = requestAnimationFrame(desenharCursor);
            } else {
                quadroCursor = 0;
            }
        };

        const moverCursor = (evento) => {
            anel.classList.add('is-seen');
            ponto.classList.add('is-seen');
            mouseX = evento.clientX;
            mouseY = evento.clientY;
            if (!quadroCursor) {
                quadroCursor = requestAnimationFrame(desenharCursor);
            }
        };

        const obterEtiquetaCursor = (alvo) => {
            if (!alvo) return '';
            const comEtiqueta = alvo.closest('[data-cursor]');
            if (comEtiqueta) return comEtiqueta.dataset.cursor || '';
            if (alvo.closest('.produto-card')) return 'VER PEÇA';
            if (alvo.closest('.card-colecao')) return 'EXPLORAR';
            if (alvo.closest('.produto-galeria')) return 'INSPECIONAR';
            if (alvo.closest('.header-carrinho')) return 'CARRINHO';
            if (alvo.closest('.header-favoritos')) return 'FAVORITOS';
            return '';
        };

        document.addEventListener('pointermove', moverCursor, { passive: true });

        document.addEventListener('pointerover', (evento) => {
            const alvo = evento.target.closest('a, button, input, label, .produto-galeria');
            const etiqueta = obterEtiquetaCursor(evento.target);
            modoEtiqueta = Boolean(etiqueta);

            anel.classList.toggle('is-active', Boolean(alvo) && !modoEtiqueta);
            anel.classList.toggle('is-etiqueta', modoEtiqueta);
            ponto.classList.toggle('is-etiqueta', modoEtiqueta);
            anel.dataset.label = etiqueta;
        });

        document.addEventListener('pointerdown', () => {
            anel.classList.add('is-pressionado');
        });
        document.addEventListener('pointerup', () => {
            anel.classList.remove('is-pressionado');
        });

        document.addEventListener('mouseleave', () => {
            anel.classList.remove('is-seen', 'is-active', 'is-etiqueta', 'is-pressionado');
            ponto.classList.remove('is-seen', 'is-etiqueta');
        });
    }

    /* ----------------------------------------------------------
       8. Preview flutuante dos produtos no catálogo
       ---------------------------------------------------------- */

    const gradeCatalogo = document.querySelector('.produtos-grade');
    if (gradeCatalogo && ponteiroFino.matches && !movimentoReduzido) {
        const preview = document.createElement('div');
        preview.className = 'lewis-preview-flutuante';
        preview.setAttribute('aria-hidden', 'true');
        preview.innerHTML = '<img alt=""><span class="lewis-preview-legenda"></span>';
        corpo.appendChild(preview);

        const imagemPreview = preview.querySelector('img');
        const legendaPreview = preview.querySelector('.lewis-preview-legenda');
        const sobreFavorito = (evento) => document.elementFromPoint(evento.clientX, evento.clientY)?.closest('.produto-favorito');
        let previewAtivo = false;
        let previewQuadro = 0;
        let cursorX = -1000;
        let cursorY = -1000;
        let previewX = cursorX;
        let previewY = cursorY;
        let previewPosicionado = false;

        const posicionarPreview = () => {
            previewQuadro = 0;
            previewX = lerp(previewX, cursorX, 0.18);
            previewY = lerp(previewY, cursorY, 0.18);
            preview.style.setProperty('--preview-x', `${previewX.toFixed(1)}px`);
            preview.style.setProperty('--preview-y', `${previewY.toFixed(1)}px`);

            if (previewAtivo && (Math.abs(previewX - cursorX) > 0.35 || Math.abs(previewY - cursorY) > 0.35)) {
                previewQuadro = requestAnimationFrame(posicionarPreview);
            }
        };

        const moverPreview = (evento) => {
            const larguraPreview = preview.getBoundingClientRect().width || Math.min(224, window.innerWidth * 0.38);
            const alturaPreview = larguraPreview / 0.76;
            const margem = 18;
            const folga = 28;
            const aDireita = evento.clientX + larguraPreview + folga + margem < window.innerWidth;

            cursorX = aDireita ? evento.clientX + folga : evento.clientX - larguraPreview - folga;
            cursorY = limitar(evento.clientY - alturaPreview * 0.46, margem, Math.max(margem, window.innerHeight - alturaPreview - margem));
            if (!previewPosicionado) {
                previewX = cursorX;
                previewY = cursorY;
                previewPosicionado = true;
            }

            if (!previewQuadro) previewQuadro = requestAnimationFrame(posicionarPreview);
        };

        gradeCatalogo.querySelectorAll('.produto-card').forEach((card) => {
            card.addEventListener('pointerenter', (evento) => {
                if (sobreFavorito(evento)) return;
                const imagem = card.querySelector('.produto-imagem img');
                if (!imagem) return;

                imagemPreview.src = imagem.currentSrc || imagem.src;
                legendaPreview.textContent = card.querySelector('.produto-identificacao h2')?.textContent.trim() || '';
                previewAtivo = true;
                preview.classList.add('is-visible');
                moverPreview(evento);
            });

            card.addEventListener('pointermove', (evento) => {
                if (sobreFavorito(evento)) {
                    previewAtivo = false;
                    previewPosicionado = false;
                    preview.classList.remove('is-visible');
                    return;
                }
                if (!previewAtivo) {
                    const imagem = card.querySelector('.produto-imagem img');
                    if (!imagem) return;
                    imagemPreview.src = imagem.currentSrc || imagem.src;
                    legendaPreview.textContent = card.querySelector('.produto-identificacao h2')?.textContent.trim() || '';
                    previewAtivo = true;
                    preview.classList.add('is-visible');
                }
                moverPreview(evento);
            }, { passive: true });

            card.addEventListener('pointerleave', () => {
                previewAtivo = false;
                previewPosicionado = false;
                preview.classList.remove('is-visible');
            });
        });
    }

    /* ----------------------------------------------------------
       9. Âncoras suaves e galeria com troca fluida
       ---------------------------------------------------------- */

    document.addEventListener('click', (evento) => {
        const link = evento.target.closest('a[href*="#"]');
        if (!link || evento.defaultPrevented || evento.button !== 0 || evento.metaKey || evento.ctrlKey || evento.shiftKey || evento.altKey) return;

        let url;
        try {
            url = new URL(link.href, location.href);
        } catch {
            return;
        }
        if (url.pathname !== location.pathname || url.search !== location.search || !url.hash) return;

        const destino = document.getElementById(decodeURIComponent(url.hash.slice(1)));
        if (!destino) return;

        evento.preventDefault();
        if (usarRolagemFluida) {
            const topo = Math.max(0, destino.getBoundingClientRect().top + window.scrollY - 82);
            rolagemAlvo = Math.min(topo, Math.max(0, raiz.scrollHeight - window.innerHeight));
            solicitarQuadro();
        } else {
            destino.scrollIntoView({ behavior: movimentoReduzido ? 'auto' : 'smooth', block: 'start' });
        }
        history.replaceState(null, '', url.hash);
    });

    document.addEventListener('click', (evento) => {
        const miniatura = evento.target.closest('[data-gallery-src]');
        if (!miniatura) return;
        const galeria = document.querySelector('.produto-galeria img');
        if (!galeria || !miniatura.dataset.gallerySrc || galeria.src === new URL(miniatura.dataset.gallerySrc, location.href).href) return;

        const proximoSrc = miniatura.dataset.gallerySrc;
        galeria.classList.add('is-changing');
        window.setTimeout(() => {
            galeria.src = proximoSrc;
            galeria.addEventListener('load', () => galeria.classList.remove('is-changing'), { once: true });
            galeria.addEventListener('error', () => galeria.classList.remove('is-changing'), { once: true });
        }, movimentoReduzido ? 0 : 160);
    });

    consultaReducao.addEventListener?.('change', (evento) => {
        movimentoReduzido = evento.matches;
        if (movimentoReduzido) {
            raiz.classList.remove('lewis-rolagem-fluida');
            encerrarPreloader?.();
            elementosRevelacao().forEach((el) => revelarElemento(el));
        }
    });

    window.LewisMotion = {
        lerp,
        limitar,
        movimentoReduzido: () => movimentoReduzido,
        ponteiroFino: () => ponteiroFino.matches && !movimentoReduzido,
        prepararTitulos,
        solicitarQuadro,
        registrarQuadro: (fn) => {
            ouvintesQuadro.add(fn);
            solicitarQuadro();
        }
    };
})();
