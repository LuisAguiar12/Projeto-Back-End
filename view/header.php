<?php
require_once __DIR__ . "/../data/sessao_favoritos.php";
require_once __DIR__ . "/../data/sessao_carrinho.php";
require_once __DIR__ . "/../data/auth.php";
$clienteConectado = clienteEstaAutenticado();
$nomeConta = is_string($_SESSION["nome"] ?? null) ? $_SESSION["nome"] : "";
?>
<script>
(() => {
    const raiz = document.documentElement;
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;

    try {
        const transicaoEmAndamento = sessionStorage.getItem("lewis-transicao-entrada") === "1";
        const preloaderJaVisto = sessionStorage.getItem("lewis-preloader-visto") === "1";
        if (transicaoEmAndamento || preloaderJaVisto) return;
        sessionStorage.setItem("lewis-preloader-visto", "1");
    } catch {
        // Se o navegador bloquear o armazenamento da sessão, o preloader fecha pelo limite de segurança.
    }

    raiz.classList.add("lewis-preloader-ativo");
    window.setTimeout(() => raiz.classList.remove("lewis-preloader-ativo"), 5000);
})();
</script>
<div class="lewis-preloader" aria-hidden="true">
    <div class="lewis-preloader-conteudo">
        <div class="lewis-preloader-cabecalho">
            <span class="lewis-preloader-marca">LEWIS</span>
            <span class="lewis-preloader-contador"><span data-preloader-contador>00</span><small>%</small></span>
        </div>
        <div class="lewis-preloader-trilho"><span data-preloader-barra></span></div>
        <span class="lewis-preloader-legenda">ALFAIATARIA CONTEMPORÂNEA</span>
    </div>
</div>
<header class="header" id="inicio">
        <nav class="header-navegacao" aria-label="Navegação principal">
            <a class="menu-link" href="./home.php" aria-label="Home"><img class="menu-icone" src="./image/home.svg" alt=""></a>
            <a class="menu-link" href="./catalogo.php" aria-label="Catálogo"><img class="menu-icone menu-icone--catalogo" src="./image/catalog.svg" alt=""></a>
        </nav>

        <a class="header-logo" href="./home.php" aria-label="Lewis - início">
            <img src="./image/Lewis_Logo.svg" alt="Lewis">
        </a>

        <nav class="header-acoes" aria-label="Busca, conta e carrinho">
            <button class="header-busca-toggle" type="button" aria-label="Abrir busca" aria-expanded="false" aria-controls="busca-site"><img src="./image/search.svg" alt=""></button>
            <a class="header-conta" href="<?= $clienteConectado ? "./conta.php" : "./login.php" ?>" aria-label="<?= $clienteConectado ? "Minha conta de " . htmlspecialchars($nomeConta, ENT_QUOTES, "UTF-8") : "Entrar na minha conta" ?>" title="<?= $clienteConectado ? "Minha conta: " . htmlspecialchars($nomeConta, ENT_QUOTES, "UTF-8") : "Entrar na minha conta" ?>"><img src="./image/account-circle.svg" alt=""></a>
            <a class="header-carrinho" href="./carrinho.php" aria-label="Carrinho, <?= $quantidadeCarrinho ?> <?= $quantidadeCarrinho === 1 ? "item" : "itens" ?>">
                <img src="./image/lewis_svg_assets/cart.svg" alt="">
                <?php if ($quantidadeCarrinho > 0): ?><span class="carrinho-contador" aria-hidden="true"><?= $quantidadeCarrinho ?></span><?php endif; ?>
            </a>
            <a class="header-favoritos" href="./favoritos.php" aria-label="Favoritos, <?= count($idsFavoritos) ?> itens favoritados">
                <img src="./image/heart-filled.svg" alt="">
                <?php if (count($idsFavoritos) > 0): ?><span class="favoritos-contador" aria-hidden="true"><?= count($idsFavoritos) ?></span><?php endif; ?>
            </a>
        </nav>
        <form class="busca-site" id="busca-site" action="./catalogo.php" method="get" role="search" hidden>
            <label for="busca-site-input">O que voc&#234; procura?</label>
            <div><input id="busca-site-input" type="search" name="busca" placeholder="Buscar produtos" required><button type="submit">Buscar</button></div>
        </form>
    </header>
