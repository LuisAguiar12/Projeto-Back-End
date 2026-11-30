<?php
require __DIR__ . "/data/produtos.php";
require __DIR__ . "/data/sessao_carrinho.php";

function escaparPagamento($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

function tamanhoTextoPagamento($valor)
{
    return preg_match_all('/./us', (string) $valor);
}

$erro = "";
$pedidoConcluido = null;
$idPedidoConsulta = filter_var($_GET["pedido"] ?? null, FILTER_VALIDATE_INT);
if ($idPedidoConsulta !== false && $idPedidoConsulta > 0) {
    $stmtPedido = $conn->prepare("SELECT id_pedido, total, forma_pagamento, status_pagamento, criado_em FROM pedidos_visitantes WHERE id_pedido = ? AND chave_sessao = ?");
    $stmtPedido->bind_param("is", $idPedidoConsulta, $chaveCarrinho);
    $stmtPedido->execute();
    $pedidoConcluido = $stmtPedido->get_result()->fetch_assoc();
    $stmtPedido->close();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tokenEnviado = $_POST["token_carrinho"] ?? "";
    if (!is_string($tokenEnviado) || !hash_equals($tokenCarrinho, $tokenEnviado)) {
        http_response_code(403);
        $erro = "Sua sessão expirou. Atualize a página e tente novamente.";
    } else {
        try {
            if (isset($_POST["comprar_agora"])) {
                $idProduto = filter_var($_POST["id_produto"] ?? null, FILTER_VALIDATE_INT);
                $idTamanho = filter_var($_POST["id_tamanho"] ?? null, FILTER_VALIDATE_INT);
                if (!$idProduto || !$idTamanho) throw new DomainException("Escolha um tamanho dispon?vel para comprar.");
                $stmtEstoque = $conn->prepare("SELECT quantidade FROM estoque WHERE id_produto = ? AND id_tamanho = ?");
                $stmtEstoque->bind_param("ii", $idProduto, $idTamanho);
                $stmtEstoque->execute();
                $estoque = $stmtEstoque->get_result()->fetch_assoc();
                $stmtEstoque->close();
                if (!$estoque || (int) $estoque["quantidade"] < 1) throw new DomainException("Este tamanho est? esgotado.");
                $_SESSION["checkout_direto"] = ["id_produto" => $idProduto, "id_tamanho" => $idTamanho];
                header("Location: ./pagamento.php", true, 303);
                exit;
            }

            $nome = trim((string) ($_POST["nome"] ?? ""));
            $email = trim((string) ($_POST["email"] ?? ""));
            $endereco = trim((string) ($_POST["endereco"] ?? ""));
            $cidade = trim((string) ($_POST["cidade"] ?? ""));
            $cep = trim((string) ($_POST["cep"] ?? ""));
            $forma = (string) ($_POST["forma_pagamento"] ?? "");
            if (tamanhoTextoPagamento($nome) < 2 || tamanhoTextoPagamento($nome) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || tamanhoTextoPagamento($email) > 190 || tamanhoTextoPagamento($endereco) < 5 || tamanhoTextoPagamento($endereco) > 255 || tamanhoTextoPagamento($cidade) < 2 || tamanhoTextoPagamento($cidade) > 120 || !preg_match('/^[0-9.\- ]{8,12}$/', $cep) || !in_array($forma, ["pix", "cartao", "boleto"], true)) {
                throw new DomainException("Confira seus dados de entrega e escolha uma forma de pagamento.");
            }

            $conn->begin_transaction();
            $checkoutDireto = isset($_SESSION["checkout_direto"])
                && is_array($_SESSION["checkout_direto"])
                && isset($_SESSION["checkout_direto"]["id_produto"], $_SESSION["checkout_direto"]["id_tamanho"]);
            if ($checkoutDireto) {
                $idProdutoDireto = (int) $_SESSION["checkout_direto"]["id_produto"];
                $idTamanhoDireto = (int) $_SESSION["checkout_direto"]["id_tamanho"];
                $stmtItens = $conn->prepare("SELECT 0 AS id_carrinho, p.id_produto, t.id_tamanho, 1 AS quantidade, p.nome, p.preco, t.sigla, e.quantidade AS estoque FROM produtos p JOIN tamanhos t ON t.id_tamanho = ? LEFT JOIN estoque e ON e.id_produto = p.id_produto AND e.id_tamanho = t.id_tamanho WHERE p.id_produto = ? FOR UPDATE");
                $stmtItens->bind_param("ii", $idTamanhoDireto, $idProdutoDireto);
            } else {
                $stmtItens = $conn->prepare("SELECT c.id_carrinho, c.id_produto, c.id_tamanho, c.quantidade, p.nome, p.preco, t.sigla, e.quantidade AS estoque FROM carrinhos_visitantes c JOIN produtos p ON p.id_produto = c.id_produto JOIN tamanhos t ON t.id_tamanho = c.id_tamanho LEFT JOIN estoque e ON e.id_produto = c.id_produto AND e.id_tamanho = c.id_tamanho WHERE c.chave_sessao = ? ORDER BY c.id_produto, c.id_tamanho FOR UPDATE");
                $stmtItens->bind_param("s", $chaveCarrinho);
            }
            $stmtItens->execute();
            $itens = $stmtItens->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmtItens->close();
            if (!$itens) throw new DomainException("Seu carrinho está vazio.");

            $totalCentavos = 0;
            foreach ($itens as $item) {
                if ($item["estoque"] === null || (int) $item["quantidade"] > (int) $item["estoque"]) {
                    throw new DomainException("O estoque de " . $item["nome"] . " mudou. Ajuste as quantidades no carrinho.");
                }
                $totalCentavos += (int) round((float) $item["preco"] * 100) * (int) $item["quantidade"];
            }
            $total = number_format($totalCentavos / 100, 2, ".", "");
            $stmtPedidoNovo = $conn->prepare("INSERT INTO pedidos_visitantes (chave_sessao, nome_cliente, email_cliente, endereco_entrega, cidade, cep, forma_pagamento, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtPedidoNovo->bind_param("ssssssss", $chaveCarrinho, $nome, $email, $endereco, $cidade, $cep, $forma, $total);
            $stmtPedidoNovo->execute();
            $idPedido = $conn->insert_id;
            $stmtPedidoNovo->close();

            $stmtItemPedido = $conn->prepare("INSERT INTO itens_pedido_visitante (id_pedido, id_produto, id_tamanho, nome_produto, tamanho, preco_unitario, quantidade) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmtBaixarEstoque = $conn->prepare("UPDATE estoque SET quantidade = quantidade - ? WHERE id_produto = ? AND id_tamanho = ? AND quantidade >= ?");
            foreach ($itens as $item) {
                $idProd = (int) $item["id_produto"];
                $idTam = (int) $item["id_tamanho"];
                $qtd = (int) $item["quantidade"];
                $preco = number_format((float) $item["preco"], 2, ".", "");
                $stmtItemPedido->bind_param("iiisssi", $idPedido, $idProd, $idTam, $item["nome"], $item["sigla"], $preco, $qtd);
                $stmtItemPedido->execute();
                $stmtBaixarEstoque->bind_param("iiii", $qtd, $idProd, $idTam, $qtd);
                $stmtBaixarEstoque->execute();
                if ($stmtBaixarEstoque->affected_rows !== 1) throw new DomainException("Estoque insuficiente para " . $item["nome"] . ". Atualize o carrinho.");
            }
            $stmtItemPedido->close();
            $stmtBaixarEstoque->close();
            if ($checkoutDireto) {
                unset($_SESSION["checkout_direto"]);
            } else {
                $stmtLimpar = $conn->prepare("DELETE FROM carrinhos_visitantes WHERE chave_sessao = ?");
                $stmtLimpar->bind_param("s", $chaveCarrinho);
                $stmtLimpar->execute();
                $stmtLimpar->close();
            }
            $conn->commit();
            header("Location: ./pagamento.php?pedido=" . $idPedido, true, 303);
            exit;
        } catch (DomainException $ex) {
            try { $conn->rollback(); } catch (Throwable $ignorado) {}
            $erro = $ex->getMessage();
        } catch (Throwable $ex) {
            try { $conn->rollback(); } catch (Throwable $ignorado) {}
            error_log("Falha ao concluir pedido: " . $ex->getMessage());
            http_response_code(500);
            $erro = "Não foi possível concluir seu pedido agora. Tente novamente.";
        }
    }
}

$itensCheckout = [];
$totalCheckout = 0;
if (!$pedidoConcluido) {
    $checkoutDireto = isset($_SESSION["checkout_direto"])
        && is_array($_SESSION["checkout_direto"])
        && isset($_SESSION["checkout_direto"]["id_produto"], $_SESSION["checkout_direto"]["id_tamanho"]);
    if ($checkoutDireto) {
        $idProdutoDireto = (int) $_SESSION["checkout_direto"]["id_produto"];
        $idTamanhoDireto = (int) $_SESSION["checkout_direto"]["id_tamanho"];
        $stmtResumo = $conn->prepare("SELECT p.id_produto, 1 AS quantidade, p.nome, p.preco, t.sigla, e.quantidade AS estoque FROM produtos p JOIN tamanhos t ON t.id_tamanho = ? LEFT JOIN estoque e ON e.id_produto = p.id_produto AND e.id_tamanho = t.id_tamanho WHERE p.id_produto = ?");
        $stmtResumo->bind_param("ii", $idTamanhoDireto, $idProdutoDireto);
    } else {
        $stmtResumo = $conn->prepare("SELECT c.id_produto, c.quantidade, p.nome, p.preco, t.sigla, e.quantidade AS estoque FROM carrinhos_visitantes c JOIN produtos p ON p.id_produto = c.id_produto JOIN tamanhos t ON t.id_tamanho = c.id_tamanho LEFT JOIN estoque e ON e.id_produto = c.id_produto AND e.id_tamanho = c.id_tamanho WHERE c.chave_sessao = ? ORDER BY c.id_carrinho");
        $stmtResumo->bind_param("s", $chaveCarrinho);
    }
    $stmtResumo->execute();
    $itensCheckout = $stmtResumo->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmtResumo->close();
    foreach ($itensCheckout as $itemCheckout) $totalCheckout += (int) round((float) $itemCheckout["preco"] * 100) * (int) $itemCheckout["quantidade"];
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagamento | LEWIS</title>
    <link rel="stylesheet" href="./css/header.css"><link rel="stylesheet" href="./css/style.css"><link rel="stylesheet" href="./css/footer.css"><link rel="stylesheet" href="./css/produto-favoritos.css"><link rel="stylesheet" href="./css/motion.css">
</head>
<body>
<?php require __DIR__ . "/view/header.php"; ?>
<main class="pagamento-pagina">
    <header class="pagamento-cabecalho motion-reveal"><span>FINALIZE SUA ESCOLHA</span><h1><?= $pedidoConcluido ? "Pedido recebido" : "Pagamento" ?></h1></header>
    <?php if ($pedidoConcluido): ?>
        <section class="pagamento-sucesso"><span class="pagamento-selo" aria-hidden="true">&#10003;</span><h2>Obrigado pela sua compra.</h2><p>Pedido #<?= (int) $pedidoConcluido["id_pedido"] ?> registrado em nosso sistema.</p><p>Total: <strong>R$ <?= number_format((float) $pedidoConcluido["total"], 2, ",", ".") ?></strong></p><p>Forma escolhida: <?= ["pix" => "PIX", "cartao" => "Cartão (simulação)", "boleto" => "Boleto (simulação)"][$pedidoConcluido["forma_pagamento"]] ?> · Pagamento <?= $pedidoConcluido["status_pagamento"] === "aguardando" ? "aguardando integração" : escaparPagamento($pedidoConcluido["status_pagamento"]) ?>.</p><a href="./catalogo.php">Voltar ao catálogo</a></section>
    <?php elseif ($itensCheckout): ?>
        <?php if ($erro): ?><p class="carrinho-erro" role="alert"><?= escaparPagamento($erro) ?></p><?php endif; ?>
        <div class="pagamento-layout">
            <form class="pagamento-form" action="./pagamento.php" method="post">
                <input type="hidden" name="token_carrinho" value="<?= escaparPagamento($tokenCarrinho) ?>">
                <fieldset><legend>Dados para entrega</legend><label>Nome completo<input name="nome" autocomplete="name" maxlength="120" required></label><label>E-mail<input type="email" name="email" autocomplete="email" maxlength="190" required></label><label>Endereço e número<input name="endereco" autocomplete="street-address" maxlength="255" required></label><div class="pagamento-campos-duplos"><label>Cidade<input name="cidade" autocomplete="address-level2" maxlength="120" required></label><label>CEP<input name="cep" autocomplete="postal-code" inputmode="numeric" pattern="[0-9.\\- ]{8,12}" maxlength="12" required></label></div></fieldset>
                <fieldset><legend>Forma de pagamento</legend><label class="pagamento-opcao"><input type="radio" name="forma_pagamento" value="pix" required><span>PIX<small>Pagamento demonstrativo</small></span></label><label class="pagamento-opcao"><input type="radio" name="forma_pagamento" value="cartao"><span>Cartão<small>Sem captura ou armazenamento de dados</small></span></label><label class="pagamento-opcao"><input type="radio" name="forma_pagamento" value="boleto"><span>Boleto<small>Pagamento demonstrativo</small></span></label></fieldset>
                <p class="pagamento-nota">Esta loja está em modo de demonstração. O pedido e o estoque serão registrados, mas nenhuma cobrança real será feita.</p>
                <button class="botao-finalizar-pedido" type="submit">Confirmar pedido <span aria-hidden="true">&#8594;</span></button>
            </form>
            <aside class="pagamento-resumo"><span>SEU PEDIDO</span><?php foreach ($itensCheckout as $itemCheckout): ?><p><span><?= escaparPagamento($itemCheckout["nome"]) ?> · <?= escaparPagamento($itemCheckout["sigla"]) ?> × <?= (int) $itemCheckout["quantidade"] ?></span><strong>R$ <?= number_format((float) $itemCheckout["preco"] * (int) $itemCheckout["quantidade"], 2, ",", ".") ?></strong></p><?php endforeach; ?><div class="pagamento-total"><span>Total</span><strong>R$ <?= number_format($totalCheckout / 100, 2, ",", ".") ?></strong></div><a href="./carrinho.php">Voltar ao carrinho</a></aside>
        </div>
    <?php else: ?>
        <section class="carrinho-vazio"><h2>Seu carrinho está vazio</h2><p>Adicione produtos antes de ir para o pagamento.</p><a href="./catalogo.php">Explorar coleção <span aria-hidden="true">&#8599;</span></a></section>
    <?php endif; ?>
</main>
<?php require __DIR__ . "/view/footer.php"; ?>
</body></html>
