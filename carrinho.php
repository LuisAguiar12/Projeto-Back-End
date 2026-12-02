<?php
require_once __DIR__ . "/data/auth.php";
require __DIR__ . "/data/sessao_carrinho.php";

$dadosCarrinho = $_POST;
$reprocessarAdicao = false;
if (
    !clienteEstaAutenticado()
    && ($_SESSION["tipo_usuario"] ?? "") !== "Administrador"
    && $_SERVER["REQUEST_METHOD"] === "POST"
    && ($_POST["acao"] ?? "") === "adicionar"
) {
    $tokenEnviado = $_POST["token_carrinho"] ?? "";
    $idProdutoPendente = filter_var($_POST["id_produto"] ?? null, FILTER_VALIDATE_INT);
    $idTamanhoPendente = filter_var($_POST["id_tamanho"] ?? null, FILTER_VALIDATE_INT);
    $quantidadePendente = filter_var($_POST["quantidade"] ?? 1, FILTER_VALIDATE_INT);
    if (
        is_string($tokenEnviado)
        && hash_equals($tokenCarrinho, $tokenEnviado)
        && $idProdutoPendente !== false && $idProdutoPendente > 0
        && $idTamanhoPendente !== false && $idTamanhoPendente > 0
        && $quantidadePendente !== false && $quantidadePendente > 0 && $quantidadePendente <= 100
    ) {
        $_SESSION["adicao_carrinho_pendente"] = [
            "token_carrinho" => $tokenEnviado,
            "acao" => "adicionar",
            "id_produto" => $idProdutoPendente,
            "id_tamanho" => $idTamanhoPendente,
            "quantidade" => $quantidadePendente,
        ];
    }
}

exigirCliente("carrinho.php");
if (
    $_SERVER["REQUEST_METHOD"] !== "POST"
    && isset($_SESSION["adicao_carrinho_pendente"])
    && is_array($_SESSION["adicao_carrinho_pendente"])
) {
    $dadosCarrinho = $_SESSION["adicao_carrinho_pendente"];
    unset($_SESSION["adicao_carrinho_pendente"]);
    $reprocessarAdicao = true;
}

function escaparCarrinho($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

$mensagemErro = "";
$mensagemStatus = [
    "adicionado" => "Produto adicionado ao carrinho.",
    "atualizado" => "Quantidade atualizada.",
    "removido" => "Produto removido do carrinho.",
    "limpo" => "Carrinho esvaziado.",
][(string) ($_GET["status"] ?? "")] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST" || $reprocessarAdicao) {
    $tokenEnviado = $dadosCarrinho["token_carrinho"] ?? "";
    if (!is_string($tokenEnviado) || !hash_equals($tokenCarrinho, $tokenEnviado)) {
        http_response_code(403);
        $mensagemErro = "N\u{00E3}o foi poss\u{00ED}vel confirmar esta a\u{00E7}\u{00E3}o. Atualize a p\u{00E1}gina e tente novamente.";
    } else {
        $acao = $dadosCarrinho["acao"] ?? "";
        try {
            if ($acao === "adicionar") {
                $idProduto = filter_var($dadosCarrinho["id_produto"] ?? null, FILTER_VALIDATE_INT);
                $idTamanho = filter_var($dadosCarrinho["id_tamanho"] ?? null, FILTER_VALIDATE_INT);
                $quantidade = filter_var($dadosCarrinho["quantidade"] ?? 1, FILTER_VALIDATE_INT);
                if ($idProduto === false || $idProduto < 1 || $idTamanho === false || $idTamanho < 1 || $quantidade === false || $quantidade < 1 || $quantidade > 100) {
                    throw new DomainException("Escolha um produto, tamanho e quantidade v\u{00E1}lidos.");
                }

                $conn->begin_transaction();
                $stmtEstoque = $conn->prepare("SELECT e.quantidade FROM estoque e INNER JOIN produtos p ON p.id_produto = e.id_produto WHERE p.status = 'Ativo' AND e.id_produto = ? AND e.id_tamanho = ? FOR UPDATE");
                $stmtEstoque->bind_param("ii", $idProduto, $idTamanho);
                $stmtEstoque->execute();
                $resultadoEstoque = $stmtEstoque->get_result();
                $estoque = $resultadoEstoque->fetch_assoc();
                $stmtEstoque->close();
                if (!$estoque || (int) $estoque["quantidade"] < 1) {
                    throw new DomainException("Este tamanho est\u{00E1} esgotado.");
                }

                $stmtItem = $conn->prepare("SELECT id_carrinho, quantidade FROM carrinhos_visitantes WHERE chave_sessao = ? AND id_produto = ? AND id_tamanho = ? FOR UPDATE");
                $stmtItem->bind_param("sii", $chaveCarrinho, $idProduto, $idTamanho);
                $stmtItem->execute();
                $itemAtual = $stmtItem->get_result()->fetch_assoc();
                $stmtItem->close();
                $novaQuantidade = (int) ($itemAtual["quantidade"] ?? 0) + $quantidade;
                if ($novaQuantidade > (int) $estoque["quantidade"]) {
                    throw new DomainException("A quantidade solicitada ultrapassa o estoque dispon\u{00ED}vel para esse tamanho.");
                }

                if ($itemAtual) {
                    $idCarrinhoAtual = (int) $itemAtual["id_carrinho"];
                    $stmtSalvar = $conn->prepare("UPDATE carrinhos_visitantes SET quantidade = ? WHERE id_carrinho = ? AND chave_sessao = ?");
                    $stmtSalvar->bind_param("iis", $novaQuantidade, $idCarrinhoAtual, $chaveCarrinho);
                } else {
                    $stmtSalvar = $conn->prepare("INSERT INTO carrinhos_visitantes (chave_sessao, id_produto, id_tamanho, quantidade) VALUES (?, ?, ?, ?)");
                    $stmtSalvar->bind_param("siii", $chaveCarrinho, $idProduto, $idTamanho, $novaQuantidade);
                }
                $stmtSalvar->execute();
                $stmtSalvar->close();
                $conn->commit();
                header("Location: ./carrinho.php?status=adicionado", true, 303);
                exit;
            }

            if ($acao === "atualizar") {
                $idCarrinho = filter_var($dadosCarrinho["id_carrinho"] ?? null, FILTER_VALIDATE_INT);
                $quantidade = filter_var($dadosCarrinho["quantidade"] ?? null, FILTER_VALIDATE_INT);
                if ($idCarrinho === false || $idCarrinho < 1 || $quantidade === false || $quantidade < 1 || $quantidade > 100) {
                    throw new DomainException("Informe uma quantidade v\u{00E1}lida.");
                }
                $conn->begin_transaction();
                $stmtItem = $conn->prepare("SELECT id_produto, id_tamanho FROM carrinhos_visitantes WHERE id_carrinho = ? AND chave_sessao = ? FOR UPDATE");
                $stmtItem->bind_param("is", $idCarrinho, $chaveCarrinho);
                $stmtItem->execute();
                $item = $stmtItem->get_result()->fetch_assoc();
                $stmtItem->close();
                if (!$item) throw new DomainException("Esse produto n\u{00E3}o est\u{00E1} no seu carrinho.");

                $idProdutoItem = (int) $item["id_produto"];
                $idTamanhoItem = (int) $item["id_tamanho"];
                $stmtEstoque = $conn->prepare("SELECT quantidade FROM estoque WHERE id_produto = ? AND id_tamanho = ? FOR UPDATE");
                $stmtEstoque->bind_param("ii", $idProdutoItem, $idTamanhoItem);
                $stmtEstoque->execute();
                $estoqueItem = $stmtEstoque->get_result()->fetch_assoc();
                $stmtEstoque->close();
                if (!$estoqueItem || $quantidade > (int) $estoqueItem["quantidade"]) {
                    throw new DomainException("A quantidade solicitada ultrapassa o estoque dispon\u{00ED}vel.");
                }
                $stmtSalvar = $conn->prepare("UPDATE carrinhos_visitantes SET quantidade = ? WHERE id_carrinho = ? AND chave_sessao = ?");
                $stmtSalvar->bind_param("iis", $quantidade, $idCarrinho, $chaveCarrinho);
                $stmtSalvar->execute();
                $stmtSalvar->close();
                $conn->commit();
                header("Location: ./carrinho.php?status=atualizado", true, 303);
                exit;
            }

            if ($acao === "remover") {
                $idCarrinho = filter_var($dadosCarrinho["id_carrinho"] ?? null, FILTER_VALIDATE_INT);
                if ($idCarrinho === false || $idCarrinho < 1) throw new DomainException("Produto inv\u{00E1}lido.");
                $stmtRemover = $conn->prepare("DELETE FROM carrinhos_visitantes WHERE id_carrinho = ? AND chave_sessao = ?");
                $stmtRemover->bind_param("is", $idCarrinho, $chaveCarrinho);
                $stmtRemover->execute();
                $stmtRemover->close();
                header("Location: ./carrinho.php?status=removido", true, 303);
                exit;
            }

            if ($acao === "limpar") {
                $stmtLimpar = $conn->prepare("DELETE FROM carrinhos_visitantes WHERE chave_sessao = ?");
                $stmtLimpar->bind_param("s", $chaveCarrinho);
                $stmtLimpar->execute();
                $stmtLimpar->close();
                header("Location: ./carrinho.php?status=limpo", true, 303);
                exit;
            }

            throw new DomainException("A\u{00E7}\u{00E3}o de carrinho inv\u{00E1}lida.");
        } catch (DomainException $erro) {
            try { $conn->rollback(); } catch (Throwable $ignorado) {}
            $mensagemErro = $erro->getMessage();
        } catch (Throwable $erro) {
            try { $conn->rollback(); } catch (Throwable $ignorado) {}
            error_log("Falha ao atualizar carrinho: " . $erro->getMessage());
            http_response_code(500);
            $mensagemErro = "Nao foi possivel atualizar o carrinho agora. Tente novamente.";
        }
    }
}

$sqlItens = "SELECT c.id_carrinho, c.id_produto, c.id_tamanho, c.quantidade, p.nome, p.preco, t.sigla, e.quantidade AS estoque, (SELECT pi.url_imagem FROM produtos_imagens pi WHERE pi.id_produto = p.id_produto ORDER BY pi.id_produtos_imagem LIMIT 1) AS imagem FROM carrinhos_visitantes c JOIN produtos p ON p.id_produto = c.id_produto JOIN tamanhos t ON t.id_tamanho = c.id_tamanho LEFT JOIN estoque e ON e.id_produto = c.id_produto AND e.id_tamanho = c.id_tamanho WHERE c.chave_sessao = ? ORDER BY c.atualizado_em DESC, c.id_carrinho DESC";
$stmtItens = $conn->prepare($sqlItens);
$stmtItens->bind_param("s", $chaveCarrinho);
$stmtItens->execute();
$resultadoItens = $stmtItens->get_result();
$itensCarrinho = [];
$totalCentavos = 0;
while ($linha = $resultadoItens->fetch_assoc()) {
    $linha["subtotal_centavos"] = (int) round((float) $linha["preco"] * 100) * (int) $linha["quantidade"];
    $totalCentavos += $linha["subtotal_centavos"];
    $itensCarrinho[] = $linha;
}
$stmtItens->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrinho | LEWIS</title>
    <link rel="stylesheet" href="./css/header.css">
    <link rel="stylesheet" href="./css/footer.css">
    <link rel="stylesheet" href="./css/produto-favoritos.css">
    <link rel="stylesheet" href="./css/motion.css">
</head>
<body>
    <?php require __DIR__ . "/view/header.php"; ?>
    <main class="carrinho-pagina">
        <header class="carrinho-cabecalho motion-reveal">
            <span>SUA SELE&Ccedil;&Atilde;O LEWIS</span>
            <h1 data-reveal>Seu carrinho</h1>
            <p><?= count($itensCarrinho) ?> <?= count($itensCarrinho) === 1 ? "produto" : "produtos" ?> / <?= $quantidadeCarrinho ?> <?= $quantidadeCarrinho === 1 ? "unidade" : "unidades" ?></p>
        </header>

        <?php if ($mensagemStatus !== ""): ?><p class="carrinho-aviso" role="status"><?= escaparCarrinho($mensagemStatus) ?></p><?php endif; ?>
        <?php if ($mensagemErro !== ""): ?><p class="carrinho-erro" role="alert"><?= escaparCarrinho($mensagemErro) ?></p><?php endif; ?>

        <?php if ($itensCarrinho): ?>
            <div class="carrinho-layout">
                <section class="carrinho-itens" aria-label="Itens do carrinho">
                    <?php foreach ($itensCarrinho as $item): ?>
                        <article class="carrinho-item reveal-up">
                            <a class="carrinho-item-imagem" href="./produto.php?id=<?= (int) $item["id_produto"] ?>">
                                <?php if (!empty($item["imagem"])): ?>
                                    <img src="<?= escaparCarrinho($item["imagem"]) ?>" alt="<?= escaparCarrinho($item["nome"]) ?>" loading="lazy">
                                <?php else: ?>
                                    <span class="produto-sem-imagem">Imagem indisponível</span>
                                <?php endif; ?>
                            </a>
                            <div class="carrinho-item-info">
                                <span class="carrinho-item-tamanho">TAMANHO <?= escaparCarrinho($item["sigla"]) ?></span>
                                <a class="carrinho-item-nome" href="./produto.php?id=<?= (int) $item["id_produto"] ?>"><?= escaparCarrinho($item["nome"]) ?></a>
                                <span class="carrinho-item-preco">R$ <?= number_format((float) $item["preco"], 2, ",", ".") ?> / unidade</span>
                                <?php if ((int) $item["estoque"] < (int) $item["quantidade"]): ?>
                                    <span class="carrinho-item-alerta">Estoque atual: <?= (int) $item["estoque"] ?></span>
                                <?php endif; ?>
                                <div class="carrinho-item-acoes">
                                    <form class="carrinho-quantidade" action="./carrinho.php" method="post">
                                        <input type="hidden" name="token_carrinho" value="<?= escaparCarrinho($tokenCarrinho) ?>">
                                        <input type="hidden" name="acao" value="atualizar">
                                        <input type="hidden" name="id_carrinho" value="<?= (int) $item["id_carrinho"] ?>">
                                        <label for="quantidade-<?= (int) $item["id_carrinho"] ?>">Qtd.</label>
                                        <input id="quantidade-<?= (int) $item["id_carrinho"] ?>" type="number" name="quantidade" min="1" max="<?= max(1, (int) $item["estoque"]) ?>" value="<?= (int) $item["quantidade"] ?>" required>
                                        <button type="submit">Atualizar</button>
                                    </form>
                                    <form action="./carrinho.php" method="post">
                                        <input type="hidden" name="token_carrinho" value="<?= escaparCarrinho($tokenCarrinho) ?>">
                                        <input type="hidden" name="acao" value="remover">
                                        <input type="hidden" name="id_carrinho" value="<?= (int) $item["id_carrinho"] ?>">
                                        <button class="carrinho-remover" type="submit">Remover</button>
                                    </form>
                                </div>
                            </div>
                            <strong class="carrinho-item-subtotal">R$ <?= number_format($item["subtotal_centavos"] / 100, 2, ",", ".") ?></strong>
                        </article>
                    <?php endforeach; ?>
                    <form class="carrinho-limpar-form" action="./carrinho.php" method="post">
                        <input type="hidden" name="token_carrinho" value="<?= escaparCarrinho($tokenCarrinho) ?>">
                        <input type="hidden" name="acao" value="limpar">
                        <button type="submit">Esvaziar carrinho</button>
                    </form>
                </section>

                <aside class="carrinho-resumo" aria-label="Resumo do pedido">
                    <span>RESUMO</span>
                    <h2>Total parcial</h2>
                    <p><span>Produtos</span><strong>R$ <?= number_format($totalCentavos / 100, 2, ",", ".") ?></strong></p>
                    <small>Revise os tamanhos e as quantidades antes de continuar comprando.</small>
                    <a class="carrinho-finalizar" href="./pagamento.php">Ir para pagamento <span aria-hidden="true">&#8594;</span></a>
                    <a class="carrinho-continuar" href="./catalogo.php">Continuar comprando <span aria-hidden="true">&#8594;</span></a>
                </aside>
            </div>
        <?php else: ?>
            <section class="carrinho-vazio">
                <span class="carrinho-vazio-icone" aria-hidden="true">&#8212;</span>
                <h2>Seu carrinho est&aacute; vazio</h2>
                <p>Encontre uma pe&ccedil;a que combine com a sua pr&oacute;xima hist&oacute;ria.</p>
                <a class="botao-voltar-catalogo" href="./catalogo.php">Explorar cat&aacute;logo</a>
            </section>
        <?php endif; ?>
    </main>
    <?php require __DIR__ . "/view/footer.php"; ?>
</body>
</html>
