<?php

require "data/conexao.php";

$sql = "SELECT
    produtos.id_produto,
    produtos.nome,
    produtos.descricao,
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

// BUSCAR TODAS AS IMAGENS DOS PRODUTOS
$sql_imagens = "SELECT id_produto, url_imagem
                FROM produtos_imagens";

$resultado_imagens = $conn->query($sql_imagens);

$imagens_produtos = [];

while ($imagem = $resultado_imagens->fetch_assoc()) {

    $imagens_produtos[$imagem["id_produto"]][] = $imagem["url_imagem"];
}

if (!$resultado) {
    die("Erro na consulta: " . $conn->error);
}

?>
<?php

<<<<<<< HEAD
session_start();

if (!isset($_SESSION["id_cliente"])) {

    header("Location: login.php");
    exit();

}

if ($_SESSION["tipo_usuario"] !== "Administrador") {

    header("Location: home-adm.php");
    exit();

}

?>
=======
<?php if (isset($_GET["sucesso"]) && $_GET["sucesso"] === "excluido"): ?>
    <div class="mensagem-sucesso">
        Produto excluído com sucesso!
    </div>
<?php endif; ?>

<?php if (isset($_GET["erro"])): ?>
    <div class="mensagem-erro">
        Não foi possível excluir o produto.
    </div>
<?php endif; ?>

>>>>>>> 49b35045171d166881d8aa5598a2f901ebeb47ce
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

                                            onclick="abrirModal(this)"

                                            data-id="<?= $produto->id_produto ?>"
                                            data-nome="<?= htmlspecialchars($produto->nome, ENT_QUOTES, 'UTF-8') ?>"
                                            data-descricao="<?= htmlspecialchars($produto->descricao, ENT_QUOTES, 'UTF-8') ?>"
                                            data-preco="<?= number_format($produto->preco, 2, ',', '.') ?>"
                                            data-estoque="<?= $produto->estoque_total ?>"
                                            data-categoria="<?= htmlspecialchars($produto->categoria, ENT_QUOTES, 'UTF-8') ?>"
                                            data-genero="<?= htmlspecialchars($produto->genero, ENT_QUOTES, 'UTF-8') ?>"
                                            data-status="<?= htmlspecialchars($produto->status, ENT_QUOTES, 'UTF-8') ?>"

                                            data-imagens="<?= htmlspecialchars(
                                                                json_encode($imagens_produtos[$produto->id_produto] ?? []),
                                                                ENT_QUOTES,
                                                                'UTF-8'
                                                            ) ?>">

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

    <!-- MODAL -->
    <div class="modal-overlay" id="modalProduto">

        <div class="modal-container">

            <!-- LADO ESQUERDO: IMAGENS -->
            <div class="modal-imagens">

                <div class="imagem-principal">
                    <img
                        src=""
                        alt="Imagem do produto"
                        id="imagemPrincipal">
                </div>

                <div class="miniaturas" id="miniaturas">
                    <!-- Imagens carregadas pelo JavaScript -->
                </div>

            </div>

            <!-- LADO DIREITO: INFORMAÇÕES -->
            <div class="modal-informacoes">

                <h2 id="modalNome">Nome do produto</h2>

                <h1 class="precoM" id="modalPreco">R$ 0,00</h1>

                <h3 id="modalEstoque">Estoque: 0</h3>

                <hr>

                <div class="detalhes-produto">

                    <p id="modalDescricao">Descrição:</p>

                    <p id="modalCategoria">Categoria:</p>

                    <p id="modalGenero">Gênero:</p>

                    <p id="modalStatus">Status:</p>

                </div>

                <!-- BOTÕES -->
                <div class="modal-botoes">

                    <button
                        class="btn-voltar"
                        type="button"
                        onclick="fecharModal()">

                        <img src="./image/Sair.svg" alt="">
                        Voltar

                    </button>

                    <a href="#" class="btn-editar" id="btnEditar">

                        <img src="./image/Editar.png" alt="">
                        Editar

                    </a>

                    <a href="#" id="btnExcluir" class="btn-excluir"
                        onclick="return confirmarExclusao(event)">
                        Excluir produto
                    </a>

                </div>

            </div>

        </div>

    </div>

    <script src="./js/produtos.js"></script>
</body>

</html>