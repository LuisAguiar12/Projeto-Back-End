
<?php
require "./data/conexao.php";

// Receber os filtros
$pesquisa = trim($_GET["pesquisa"] ?? "");
$categoria = (int) ($_GET["categoria"] ?? 0);
$tamanho = (int) ($_GET["tamanho"] ?? 0);

// Buscar categorias
$sql_categorias = "SELECT * FROM categorias ORDER BY nome";

$categorias = $conn->query($sql_categorias);

// Buscar tamanhos
$sql_tamanhos = "SELECT * FROM tamanhos ORDER BY id_tamanho";
$tamanhos = $conn->query($sql_tamanhos);


// Buscar produtos do estoque
$sql = "SELECT
            p.id_produto,
            p.nome,
            p.descricao,
            p.preco,
            g.nome AS genero,
            c.nome AS categoria,
            t.sigla AS tamanho,
            e.id_estoque,
            e.quantidade,

            (SELECT SUM(e2.quantidade)
             FROM estoque e2
             WHERE e2.id_produto = p.id_produto
            ) AS estoque_total,

            (SELECT pi.url_imagem
             FROM produtos_imagens pi
             WHERE pi.id_produto = p.id_produto
             LIMIT 1
            ) AS imagem

        FROM produtos p

        INNER JOIN categorias c
            ON p.id_categoria = c.id_categoria

        INNER JOIN generos g
            ON p.id_genero = g.id_genero

        INNER JOIN estoque e
            ON p.id_produto = e.id_produto

        INNER JOIN tamanhos t
            ON e.id_tamanho = t.id_tamanho

        WHERE
            (? = 0 OR p.id_categoria = ?)
            AND (? = 0 OR t.id_tamanho = ?)
            AND (? = '' OR p.nome LIKE ?)

        ORDER BY p.nome, t.id_tamanho";

$stmt = $conn->prepare($sql);


$busca = "%" . $pesquisa . "%";

$stmt->bind_param(
    "iiiiss",
    $categoria,
    $categoria,
    $tamanho,
    $tamanho,
    $pesquisa,
    $busca
);

$stmt->execute();

$resultado = $stmt->get_result();
?>
<?php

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
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Estoque - Tela ADM</title>

    <link rel="stylesheet" href="/css/menu-lateral.css">
    <link rel="stylesheet" href="/css/header-adm.css">
    <link rel="stylesheet" href="/css/estoque.css">
    <link rel="stylesheet" href="/css/modal-produto.css">
    <link rel="shortcut icon" href="./image/icon.png" type="image/x-icon">
</head>

<body>

    <?php include 'view/header-adm.php'; ?>
    <?php include 'view/menu-lateral.php'; ?>

    <main>

        <div class="container">

            <div class="titulo">
                <h1>Estoque</h1>
                <img src="./image/Estoque-tela.svg"
                     alt=""
                     class="imagemTitulo">
            </div>

            <!-- FILTROS -->

            <form method="GET" class="filtros">

                <!-- PESQUISA -->
                <input
                    type="text"
                    name="pesquisa"
                    class="input-pesquisa"
                    placeholder="Buscar produtos"
                    value="<?= htmlspecialchars($pesquisa) ?>"
                >

                <!-- CATEGORIAS -->
                <div class="filtro-container">

                    <select name="categoria" id="categoria"
                            onchange="this.form.submit()">

                        <option value="0">Todos os Produtos</option>

                        <?php while ($cat = $categorias->fetch_assoc()): ?>

                            <option
                                value="<?= $cat['id_categoria'] ?>"
                                <?= $categoria == $cat['id_categoria'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($cat['nome']) ?>
                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>

                <!-- TAMANHOS -->
                <div class="filtro-container">

                    <select name="tamanho" id="tamanho"
                            onchange="this.form.submit()">

                        <option value="0">Todos os Tamanhos</option>

                        <?php while ($tam = $tamanhos->fetch_assoc()): ?>

                            <option
                                value="<?= $tam['id_tamanho'] ?>"
                                <?= $tamanho == $tam['id_tamanho'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($tam['sigla']) ?>
                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>


            </form>


            <!-- TABELA -->

            <div class="tabela-container">

                <table class="tabela">

                    <thead>
                        <tr>
                            <th>Imagem</th>
                            <th>Nome</th>
                            <th>Tamanho</th>
                            <th>Estoque</th>
                            <th>Status</th>
                            <th>Ação</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($resultado->num_rows > 0): ?>

                            <?php while ($produto = $resultado->fetch_assoc()): ?>

                                <?php
                                $imagem = !empty($produto["imagem"])
                                    ? $produto["imagem"]
                                    : "./image/produto.png";

                                $status = $produto["quantidade"] > 0
                                    ? "ativo"
                                    : "inativo";
                                ?>

                                <tr>

                                    <!-- IMAGEM -->
                                    <td>
                                        <img
                                            src="<?= htmlspecialchars($imagem) ?>"
                                            alt="Produto"
                                            class="imgTable"
                                        >
                                    </td>

                                    <!-- NOME -->
                                    <td class="cliente">
                                        <?= htmlspecialchars($produto["nome"]) ?>
                                    </td>

                                    <!-- TAMANHO -->
                                    <td class="data">
                                        <?= htmlspecialchars($produto["tamanho"]) ?>
                                    </td>

                                    <!-- ESTOQUE -->
                                    <td class="data">
                                        <?= $produto["quantidade"] ?>
                                    </td>

                                    <!-- STATUS -->
                                    <td>
                                        <?php if ($status == "ativo"): ?>

                                            <span class="status entregue">
                                                ativo
                                            </span>

                                        <?php else: ?>

                                            <span class="status inativo">
                                                sem estoque
                                            </span>

                                        <?php endif; ?>
                                    </td>

                                    <!-- AÇÃO -->
                                    <td>

                                        <button
                                            class="acao"
                                            type="button"
                                            onclick="abrirModal(this)"

                                            data-id="<?= $produto['id_produto'] ?>"
                                            data-nome="<?= htmlspecialchars($produto['nome'], ENT_QUOTES) ?>"
                                            data-descricao="<?= htmlspecialchars($produto['descricao'], ENT_QUOTES) ?>"
                                            data-preco="<?= number_format($produto['preco'], 2, ',', '.') ?>"
                                            data-categoria="<?= htmlspecialchars($produto['categoria'], ENT_QUOTES) ?>"
                                            data-genero="<?= htmlspecialchars($produto['genero'], ENT_QUOTES) ?>"
                                            data-tamanho="<?= htmlspecialchars($produto['tamanho'], ENT_QUOTES) ?>"
                                            data-quantidade="<?= $produto['quantidade'] ?>"
                                            data-total="<?= $produto['estoque_total'] ?>"
                                            data-status="<?= $status ?>"
                                            data-imagem="<?= htmlspecialchars($imagem, ENT_QUOTES) ?>"
                                        >
                                            •••
                                        </button>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6">
                                    Nenhum produto encontrado.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </main>


    <!-- MODAL DO PRODUTO -->

    <div class="modal-overlay" id="modalProduto">

        <div class="modal-container">

            <div class="modal-imagens">

                <div class="imagem-principal">
                    <img
                        src="./image/produto.png"
                        alt="Imagem do produto"
                        id="modalImagem"
                    >
                </div>

            </div>

            <div class="modal-informacoes">

                <h2 id="modalNome">Nome do produto</h2>

                <h1 class="precoM" id="modalPreco">R$ 0,00</h1>

                <h3>
                    Estoque total:
                    <span id="modalEstoqueTotal"></span>
                </h3>

                <hr>

                <div class="detalhes-produto">

                    <p id="modalDescricao"></p>

                    <p id="modalCategoria"></p>

                    <p id="modalGenero"></p>

                    <p id="modalTamanho"></p>

                    <p id="modalQuantidade"></p>

                    <p id="modalStatus"></p>

                </div>

                <div class="modal-botoes">

                    <button class="btn-voltar"
                            type="button"
                            onclick="fecharModal()">

                        <img src="./image/Sair.svg" alt="">
                        Voltar

                    </button>

                    <a href="#" class="btn-editar" id="btnEditar">

                        <img src="./image/Editar.png" alt="">
                        Editar

                    </a>

                    <a href="#"
                       class="btn-excluir"
                       id="btnExcluir"
                       onclick="return confirm('Deseja realmente excluir este produto?')">

                        <img src="./image/Excluir.png" alt="">
                        Excluir

                    </a>

                </div>

            </div>

        </div>

    </div>


    <script>

        function abrirModal(botao) {

            const modal = document.getElementById("modalProduto");

            const id = botao.dataset.id;

            document.getElementById("modalNome").textContent =
                botao.dataset.nome;

            document.getElementById("modalPreco").textContent =
                "R$ " + botao.dataset.preco;

            document.getElementById("modalImagem").src =
                botao.dataset.imagem;

            document.getElementById("modalDescricao").textContent =
                "Descrição: " + botao.dataset.descricao;

            document.getElementById("modalCategoria").textContent =
                "Categoria: " + botao.dataset.categoria;

            document.getElementById("modalGenero").textContent =
                "Gênero: " + botao.dataset.genero;

            document.getElementById("modalTamanho").textContent =
                "Tamanho selecionado: " + botao.dataset.tamanho;

            document.getElementById("modalQuantidade").textContent =
                "Quantidade neste tamanho: " + botao.dataset.quantidade;

            document.getElementById("modalEstoqueTotal").textContent =
                botao.dataset.total;

            document.getElementById("modalStatus").textContent =
                "Status: " + botao.dataset.status;

            document.getElementById("btnEditar").href =
                "editar-produto.php?id=" + id;

            document.getElementById("btnExcluir").href =
                "excluir-produto.php?id=" + id;

            modal.style.display = "flex";

        }

        function fecharModal() {

            document.getElementById("modalProduto").style.display = "none";

        }

    </script>

</body>
</html>

