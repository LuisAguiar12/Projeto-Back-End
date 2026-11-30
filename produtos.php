<?php

require "data/conexao.php";

$sql = "SELECT
    produtos.id_produto,
    produtos.nome,
    produtos.preco,
    produtos.status,
    categorias.nome AS categoria,
    generos.nome AS genero,
    COALESCE(estoque_total.estoque_total, 0) AS estoque_total,
    (
        SELECT url_imagem
        FROM produtos_imagens
        WHERE produtos_imagens.id_produto = produtos.id_produto
        LIMIT 1
    ) AS imagem

FROM produtos

INNER JOIN categorias
    ON produtos.id_categoria = categorias.id_categoria

INNER JOIN generos
    ON produtos.id_genero = generos.id_genero

LEFT JOIN (
    SELECT id_produto, SUM(quantidade) AS estoque_total
    FROM estoque
    GROUP BY id_produto
) AS estoque_total
    ON produtos.id_produto = estoque_total.id_produto

ORDER BY produtos.id_produto DESC";

$resultado = $conn->query($sql);

if (!$resultado) {
    die("Erro na consulta: " . $conn->error);
}

?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produtos</title>
    <link rel="stylesheet" href="./css/menu-lateral.css">
    <link rel="stylesheet" href="./css/pedidos.css">
    <link rel="stylesheet" href="./css/produtos.css">
    <link rel="stylesheet" href="css/modal-produto.css">
    <link rel="shortcut icon" href="./image/icon.png" type="image/x-icon">
</head>

<body>
    <?php
    include 'view/menu-lateral.php';
    ?>
    <?php
    include 'view/header-adm.php';
    ?>

    <main>
        <div class="container">

            <div class="titulo">
                <h1>Produtos</h1>
                <img src="./image/bolsa-produtos.png" alt="" class="imagemTitulo">
            </div>

            <!-- ABAS -->

            <div class="filtros">

                <!-- FILTRO DE CATEGORIAS -->
                <div class="filtro-container">
                    <select name="categoria" id="categoria">
                        <option value="">Todas as Categorias</option>
                        <option value="blazer">Blazer</option>
                        <option value="calça">Calça</option>
                        <option value="terno">Terno</option>
                        <option value="blusa">Blusa</option>
                    </select>
                </div>

                <!-- FILTRO DE GÊNEROS -->
                <div class="filtro-container">
                    <select name="genero" id="genero">
                        <option value="">Todos os gêneros</option>
                        <option value="masculino">Masculino</option>
                        <option value="feminino">Feminino</option>
                        <option value="unisex">Unisex</option>
                    </select>
                </div>

                <!-- FILTRO DE STATUS -->
                <div class="filtro-container">
                    <select name="status" id="status">
                        <option value="">Todos os status</option>
                        <option value="ativo">Ativo</option>
                        <option value="inativo">Inativo</option>
                    </select>
                </div>

                <div>
                    <a href="./adicionar-produto.php" class="btn-adicionar">
                        <span class="icone-mais">+</span>
                        <span>Adicionar produto</span>
                    </a>
                </div>

            </div>


            <!-- TABELA -->
            <div class="tabela-container">

                <table class="tabela">

                    <thead>
                        <tr>
                            <th>Imagem</th>
                            <th>Nome</th>
                            <th>Categoria</th>
                            <th>Genero</th>
                            <th>Preço</th>
                            <th>Estoque</th>
                            <th>Status</th>
                            <th>Ação</th>
                        </tr>
                    </thead>

                    <tbody>
                    <tbody>

                        <?php if ($resultado->num_rows > 0): ?>

                            <?php while ($produto = $resultado->fetch_object()): ?>

                                <?php
                                $statusProduto = strtolower(trim($produto->status));
                                ?>

                                <tr
                                    data-categoria="<?= htmlspecialchars($produto->categoria) ?>"
                                    data-genero="<?= htmlspecialchars($produto->genero) ?>"
                                    data-status="<?= htmlspecialchars($statusProduto) ?>">

                                    <td>
                                        <?php if (!empty($produto->imagem)): ?>
                                            <img
                                                src="<?= htmlspecialchars($produto->imagem) ?>"
                                                alt="<?= htmlspecialchars($produto->nome) ?>"
                                                class="imgTable">
                                        <?php else: ?>
                                            <span>Sem imagem</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="cliente">
                                        <?= htmlspecialchars($produto->nome) ?>
                                    </td>

                                    <td class="data">
                                        <?= htmlspecialchars($produto->categoria) ?>
                                    </td>

                                    <td class="data">
                                        <?= htmlspecialchars($produto->genero) ?>
                                    </td>

                                    <td class="data">
                                        R$ <?= number_format($produto->preco, 2, ',', '.') ?>
                                    </td>

                                    <td class="data">
                                        <?= $produto->estoque_total ?>
                                    </td>

                                    <td>
                                        <span>
                                          <?= htmlspecialchars($produto->status) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <button
                                            class="acao btn-acao"
                                            type="button"
                                            onclick="abrirModal()">
                                            •••
                                        </button>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="8">Nenhum produto cadastrado.</td>
                            </tr>

                        <?php endif; ?>

                    </tbody>
    </main>

    <!-- MODAL -->
    <div class="modal-overlay" id="modalProduto">

        <div class="modal-container">

            <!-- LADO ESQUERDO: IMAGENS -->
            <div class="modal-imagens">

                <div class="imagem-principal">
                    <img src="image/produto.png" alt="Imagem do produto">
                </div>

                <div class="miniaturas">
                    <img src="image/produto.png" alt="Miniatura 1">
                    <img src="image/produto2.png" alt="Miniatura 2">
                    <img src="image/produto3.png" alt="Miniatura 3">
                </div>

            </div>

            <!-- LADO DIREITO: INFORMAÇÕES -->
            <div class="modal-informacoes">

                <h2>Nome do produto</h2>

                <h1 class="precoM">R$ 500,00</h1>

                <h3>Estoque: 30</h3>

                <hr>

                <div class="detalhes-produto">
                    <p>Descrição: Descrição breve do produto...</p>
                    <p>Categoria: Calças</p>
                    <p>Gênero: Feminino</p>
                    <p>Status: Ativo</p>
                </div>

                <!-- BOTÕES -->
                <div class="modal-botoes">

                    <button class="btn-voltar" onclick="fecharModal()">
                        <img src="./image/Sair.svg" alt=""> Voltar
                    </button>

                    <a href="editar-produto.php?id=1" class="btn-editar">
                        <img src="./image/Editar.png" alt=""> Editar
                    </a>

                    <a href="excluir-produto.php?id=1"
                        class="btn-excluir"
                        onclick="return confirm('Deseja realmente excluir este produto?')">
                        <img src="./image/Excluir.png" alt=""> Excluir
                    </a>

                </div>

            </div>

        </div>

    </div>
    <script src="./js/produtos.js"></script>
</body>

</html>