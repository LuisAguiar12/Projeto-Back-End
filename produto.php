<?php
require __DIR__ . "/data/produtos.php";
require __DIR__ . "/data/sessao_favoritos.php";
require __DIR__ . "/data/sessao_carrinho.php";

$idProduto = filter_var($_GET["id"] ?? null, FILTER_VALIDATE_INT);
$produto = null;
foreach ($produtos as $item) {
    if ($idProduto !== false && $item->id_produto === $idProduto) {
        $produto = $item;
        break;
    }
}

if ($produto === null) {
    http_response_code(404);
}

$estoquePorTamanho = [];
if ($produto !== null) {
    $stmtEstoque = $conn->prepare("SELECT t.id_tamanho, t.sigla, e.quantidade FROM tamanhos t LEFT JOIN estoque e ON e.id_tamanho = t.id_tamanho AND e.id_produto = ? ORDER BY t.id_tamanho");
    $stmtEstoque->bind_param("i", $idProduto);
    $stmtEstoque->execute();
    $resultadoEstoque = $stmtEstoque->get_result();
    while ($linhaEstoque = $resultadoEstoque->fetch_assoc()) {
        $estoquePorTamanho[] = $linhaEstoque;
    }
    $stmtEstoque->close();
}

function escaparProduto($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

$favorito = $produto !== null && in_array($produto->id_produto, $idsFavoritos, true);
$imagem = $produto !== null ? $produto->imagem : null;
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $produto ? escaparProduto($produto->nome) . " | LEWIS" : "Produto não encontrado | LEWIS" ?></title>
    <link rel="stylesheet" href="./css/header.css">
    <link rel="stylesheet" href="./css/footer.css">
    <link rel="stylesheet" href="./css/produto-favoritos.css">
    <link rel="stylesheet" href="./css/motion.css">
</head>

<body>
    <?php require __DIR__ . "/view/header.php"; ?>

    <main>
        <?php if ($produto === null): ?>
            <section class="produto-nao-encontrado">
                <h1>Produto não encontrado</h1>
                <p>Este produto não está disponível no catálogo.</p>
                <a class="botao-voltar-catalogo" href="./catalogo.php">Voltar ao catálogo</a>
            </section>
        <?php else: ?>
            <div class="produto-detalhe">
                <a class="produto-voltar" href="./catalogo.php" aria-label="Voltar ao catálogo">← Voltar ao catálogo</a>

                <?php if ($imagem !== null && $imagem !== ""): ?>
                    <button
                        class="produto-galeria"
                        type="button"
                        data-curtain
                        data-image-viewer-open
                        aria-label="Ampliar imagem de <?= escaparProduto($produto->nome) ?>"
                        aria-haspopup="dialog"
                        aria-controls="visualizador-produto">
                        <img
                            src="<?= escaparProduto($imagem) ?>"
                            alt="<?= escaparProduto($produto->nome) ?>"
                            fetchpriority="high">
                    </button>
                    <dialog
                        class="produto-visualizador"
                        id="visualizador-produto"
                        data-image-viewer
                        aria-label="Imagem ampliada de <?= escaparProduto($produto->nome) ?>">
                        <button class="produto-visualizador-fechar" type="button" data-image-viewer-close autofocus aria-label="Fechar imagem ampliada">×</button>
                        <img src="<?= escaparProduto($imagem) ?>" alt="<?= escaparProduto($produto->nome) ?>">
                    </dialog>
                <?php else: ?>
                    <div class="produto-galeria produto-sem-imagem" data-curtain>Imagem indisponível</div>
                <?php endif; ?>

                <section class="produto-compra" aria-labelledby="produto-nome">
                    <h1 id="produto-nome" data-reveal><?= escaparProduto($produto->nome) ?></h1>
                    <span class="produto-genero"><?= escaparProduto($produto->genero) ?></span>
                    <p class="produto-valor">R$ <?= number_format((float) $produto->preco, 2, ",", ".") ?></p>

                    <form class="produto-adicionar-carrinho" action="./carrinho.php" method="post">
                        <input type="hidden" name="token_carrinho" value="<?= escaparProduto($tokenCarrinho) ?>">
                        <input type="hidden" name="acao" value="adicionar">
                        <input type="hidden" name="id_produto" value="<?= (int) $produto->id_produto ?>">
                        <fieldset class="produto-tamanhos">
                            <legend>Tamanho</legend>
                            <?php foreach ($estoquePorTamanho as $itemTamanho): ?>
                                <?php $disponivel = (int) ($itemTamanho["quantidade"] ?? 0) > 0; ?>
                                <label class="<?= $disponivel ? "" : "tamanho-esgotado" ?>">
                                    <input type="radio" name="id_tamanho" value="<?= (int) $itemTamanho["id_tamanho"] ?>" <?= $disponivel ? "required" : "disabled" ?>>
                                    <span><?= escaparProduto($itemTamanho["sigla"]) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </fieldset>
                        <button class="botao-adicionar-carrinho" type="submit">Adicionar ao carrinho <span aria-hidden="true">&#8594;</span></button>
                        <button class="botao-comprar-agora" type="submit" formaction="./pagamento.php" formmethod="post" name="comprar_agora" value="1">Comprar agora <span aria-hidden="true">&#8599;</span></button>
                    </form>

                    <form class="produto-favoritar" action="./favoritos.php" method="post">
                        <input type="hidden" name="token_favoritos" value="<?= escaparProduto($tokenFavoritos) ?>">
                        <input type="hidden" name="acao" value="alternar">
                        <input type="hidden" name="id_produto" value="<?= (int) $produto->id_produto ?>">
                        <input type="hidden" name="return_to" value="./produto.php?id=<?= (int) $produto->id_produto ?>">
                        <button type="submit" class="<?= $favorito ? "favorito-ativo" : "" ?>">
                            <?= $favorito ? "♥ Remover dos favoritos" : "♡ Adicionar aos favoritos" ?>
                        </button>
                    </form>
                </section>

                <aside class="produto-descricao">
                    <h2>Descrição</h2>
                    <p><?= escaparProduto($produto->descricao) ?></p>
                    <dl>
                        <div>
                            <dt>Categoria</dt>
                            <dd><?= escaparProduto($produto->categoria) ?></dd>
                        </div>
                        <div>
                            <dt>Referência</dt>
                            <dd>#<?= (int) $produto->id_produto ?></dd>
                        </div>
                    </dl>
                </aside>
            </div>
        <?php endif; ?>
    </main>

    <?php require __DIR__ . "/view/footer.php"; ?>
</body>

</html>
