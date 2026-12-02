<?php
$basePath = "/";
$paginaAtual = basename($_SERVER["PHP_SELF"]);
?>

<aside class="header" aria-label="Navegação do administrador">
    <div class="img-header">
        <img src="<?= $basePath ?>image/Logo.svg" alt="Lewis">
    </div>

    <nav class="telas-adm">
        <a class="telas <?= $paginaAtual === "home-adm.php" ? "ativo" : "" ?>" href="<?= $basePath ?>home-adm.php" aria-label="Início" <?= $paginaAtual === "home-adm.php" ? 'aria-current="page"' : "" ?>>
            <img src="<?= $basePath ?>image/Inicio.svg" alt="">
            <span>Início</span>
        </a>
        <a class="telas <?= $paginaAtual === "pedidos.php" || $paginaAtual === "detalhes-pedido.php" ? "ativo" : "" ?>" href="<?= $basePath ?>pedidos.php" aria-label="Pedidos" <?= $paginaAtual === "pedidos.php" || $paginaAtual === "detalhes-pedido.php" ? 'aria-current="page"' : "" ?>>
            <img src="<?= $basePath ?>image/Pedidos.svg" alt="">
            <span>Pedidos</span>
        </a>
        <a class="telas <?= in_array($paginaAtual, ["produtos.php", "adicionar-produto.php", "editar-produto.php"], true) ? "ativo" : "" ?>" href="<?= $basePath ?>produtos.php" aria-label="Produtos" <?= in_array($paginaAtual, ["produtos.php", "adicionar-produto.php", "editar-produto.php"], true) ? 'aria-current="page"' : "" ?>>
            <img src="<?= $basePath ?>image/Produtos.svg" alt="">
            <span>Produtos</span>
        </a>
        <a class="telas <?= $paginaAtual === "clientes.php" ? "ativo" : "" ?>" href="<?= $basePath ?>clientes.php" aria-label="Clientes" <?= $paginaAtual === "clientes.php" ? 'aria-current="page"' : "" ?>>
            <img src="<?= $basePath ?>image/Clientes.svg" alt="">
            <span>Clientes</span>
        </a>
        <a class="telas <?= $paginaAtual === "estoque.php" ? "ativo" : "" ?>" href="<?= $basePath ?>estoque.php" aria-label="Estoque" <?= $paginaAtual === "estoque.php" ? 'aria-current="page"' : "" ?>>
            <img src="<?= $basePath ?>image/Estoque.svg" alt="">
            <span>Estoque</span>
        </a>
    </nav>

    <a class="sair" href="<?= $basePath ?>logout-adm.php" aria-label="Sair">
        <img src="<?= $basePath ?>image/Sair.svg" alt="">
        <span>Sair</span>
    </a>
</aside>
