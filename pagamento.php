<?php
require_once __DIR__ . "/data/auth.php";
require __DIR__ . "/data/sessao_carrinho.php";

if (
    !clienteEstaAutenticado()
    && ($_SESSION["tipo_usuario"] ?? "") !== "Administrador"
    && $_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["comprar_agora"])
) {
    $tokenEnviado = $_POST["token_carrinho"] ?? "";
    $idProdutoPendente = filter_var($_POST["id_produto"] ?? null, FILTER_VALIDATE_INT);
    $idTamanhoPendente = filter_var($_POST["id_tamanho"] ?? null, FILTER_VALIDATE_INT);
    if (
        is_string($tokenEnviado)
        && hash_equals($tokenCarrinho, $tokenEnviado)
        && $idProdutoPendente !== false && $idProdutoPendente > 0
        && $idTamanhoPendente !== false && $idTamanhoPendente > 0
    ) {
        $_SESSION["checkout_direto_pendente"] = [
            "id_produto" => $idProdutoPendente,
            "id_tamanho" => $idTamanhoPendente,
        ];
    }
}

$destinoPagamento = "pagamento.php";
$idPedidoRetorno = filter_var($_GET["pedido"] ?? null, FILTER_VALIDATE_INT);
if ($idPedidoRetorno !== false && $idPedidoRetorno > 0) {
    $destinoPagamento .= "?pedido=" . $idPedidoRetorno;
}
exigirCliente($destinoPagamento);

const PIX_DURACAO_MINUTOS = 20;

function escaparPagamento($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

function tamanhoTextoPagamento($valor)
{
    return preg_match_all('/./us', (string) $valor);
}

function buscarPedidoPagamento($conn, $idPedido, $chaveCarrinho)
{
    $stmt = $conn->prepare("SELECT id_pedido, nome_cliente, email_cliente, total, status_pagamento, expira_em, pago_em, UNIX_TIMESTAMP(expira_em) AS expira_timestamp, UNIX_TIMESTAMP(CURRENT_TIMESTAMP) AS server_timestamp FROM pedidos_visitantes WHERE id_pedido = ? AND chave_sessao = ?");
    $stmt->bind_param("is", $idPedido, $chaveCarrinho);
    $stmt->execute();
    $pedido = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $pedido;
}

function cancelarPedidoExpirado($conn, $idPedido, $chaveCarrinho)
{
    $conn->begin_transaction();
    try {
        $stmtCancelar = $conn->prepare("UPDATE pedidos_visitantes SET status_pagamento = 'cancelado' WHERE id_pedido = ? AND chave_sessao = ? AND status_pagamento = 'aguardando' AND expira_em <= CURRENT_TIMESTAMP");
        $stmtCancelar->bind_param("is", $idPedido, $chaveCarrinho);
        $stmtCancelar->execute();
        $cancelado = $stmtCancelar->affected_rows === 1;
        $stmtCancelar->close();

        if ($cancelado) {
            $stmtItens = $conn->prepare("SELECT id_produto, id_tamanho, quantidade FROM itens_pedido_visitante WHERE id_pedido = ? FOR UPDATE");
            $stmtItens->bind_param("i", $idPedido);
            $stmtItens->execute();
            $itens = $stmtItens->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmtItens->close();

            $stmtReporEstoque = $conn->prepare("UPDATE estoque SET quantidade = quantidade + ? WHERE id_produto = ? AND id_tamanho = ?");
            foreach ($itens as $item) {
                $quantidade = (int) $item["quantidade"];
                $idProduto = (int) $item["id_produto"];
                $idTamanho = (int) $item["id_tamanho"];
                $stmtReporEstoque->bind_param("iii", $quantidade, $idProduto, $idTamanho);
                $stmtReporEstoque->execute();
                if ($stmtReporEstoque->affected_rows !== 1) {
                    throw new RuntimeException("Não foi possível repor o estoque de um pedido expirado.");
                }
            }
            $stmtReporEstoque->close();
        }

        $conn->commit();
        return $cancelado;
    } catch (Throwable $erro) {
        $conn->rollback();
        throw $erro;
    }
}

function redirecionarSucessoPagamento($idPedido)
{
    header("Location: ./pedido-sucesso.php?pedido=" . (int) $idPedido, true, 303);
    exit;
}

$erro = "";
$pedidoPagamento = null;
$idPedidoConsulta = null;
if (
    $_SERVER["REQUEST_METHOD"] !== "POST"
    && isset($_SESSION["checkout_direto_pendente"])
    && is_array($_SESSION["checkout_direto_pendente"])
) {
    $checkoutPendente = $_SESSION["checkout_direto_pendente"];
    unset($_SESSION["checkout_direto_pendente"]);
    $idProdutoPendente = filter_var($checkoutPendente["id_produto"] ?? null, FILTER_VALIDATE_INT);
    $idTamanhoPendente = filter_var($checkoutPendente["id_tamanho"] ?? null, FILTER_VALIDATE_INT);
    if ($idProdutoPendente !== false && $idProdutoPendente > 0 && $idTamanhoPendente !== false && $idTamanhoPendente > 0) {
        $stmtEstoquePendente = $conn->prepare("SELECT e.quantidade FROM estoque e INNER JOIN produtos p ON p.id_produto = e.id_produto WHERE p.status = 'Ativo' AND e.id_produto = ? AND e.id_tamanho = ?");
        $stmtEstoquePendente->bind_param("ii", $idProdutoPendente, $idTamanhoPendente);
        $stmtEstoquePendente->execute();
        $estoquePendente = $stmtEstoquePendente->get_result()->fetch_assoc();
        $stmtEstoquePendente->close();
        if ($estoquePendente && (int) $estoquePendente["quantidade"] > 0) {
            $_SESSION["checkout_direto"] = [
                "id_produto" => $idProdutoPendente,
                "id_tamanho" => $idTamanhoPendente,
            ];
        } else {
            $erro = "Este tamanho está esgotado.";
        }
    } else {
        http_response_code(400);
        $erro = "Não foi possível recuperar a seleção para compra. Volte ao produto e tente novamente.";
    }
}
if (array_key_exists("pedido", $_GET)) {
    $idPedidoConsulta = filter_var($_GET["pedido"], FILTER_VALIDATE_INT);
    if ($idPedidoConsulta === false || $idPedidoConsulta < 1) {
        http_response_code(404);
    } else {
        $pedidoPagamento = buscarPedidoPagamento($conn, $idPedidoConsulta, $chaveCarrinho);
        if (!$pedidoPagamento) {
            http_response_code(404);
        } elseif ($pedidoPagamento["status_pagamento"] === "pago" || $pedidoPagamento["status_pagamento"] === "confirmado") {
            redirecionarSucessoPagamento($idPedidoConsulta);
        } elseif ($pedidoPagamento["status_pagamento"] === "aguardando") {
            cancelarPedidoExpirado($conn, $idPedidoConsulta, $chaveCarrinho);
            $pedidoPagamento = buscarPedidoPagamento($conn, $idPedidoConsulta, $chaveCarrinho);
            if ($pedidoPagamento && ($pedidoPagamento["status_pagamento"] === "pago" || $pedidoPagamento["status_pagamento"] === "confirmado")) {
                redirecionarSucessoPagamento($idPedidoConsulta);
            }
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tokenEnviado = $_POST["token_carrinho"] ?? "";
    if (!is_string($tokenEnviado) || !hash_equals($tokenCarrinho, $tokenEnviado)) {
        http_response_code(403);
        $erro = "Sua sessão expirou. Atualize a página e tente novamente.";
    } else {
        $acao = $_POST["acao"] ?? "";
        try {
            if ($acao === "finalizar_pagamento" || $acao === "expirar_pedido") {
                $idPedido = filter_var($_POST["id_pedido"] ?? null, FILTER_VALIDATE_INT);
                if ($idPedido === false || $idPedido < 1) {
                    throw new DomainException("Pedido inválido.");
                }

                $pedidoAtual = buscarPedidoPagamento($conn, $idPedido, $chaveCarrinho);
                if (!$pedidoAtual) {
                    http_response_code(404);
                    throw new DomainException("Pedido não encontrado.");
                }
                if ($pedidoAtual["status_pagamento"] === "pago" || $pedidoAtual["status_pagamento"] === "confirmado") {
                    redirecionarSucessoPagamento($idPedido);
                }
                if ($pedidoAtual["status_pagamento"] !== "aguardando") {
                    throw new DomainException("Este pedido não está disponível para finalização.");
                }

                if ($acao === "finalizar_pagamento") {
                    $stmtFinalizar = $conn->prepare("UPDATE pedidos_visitantes SET status_pagamento = 'pago', pago_em = CURRENT_TIMESTAMP WHERE id_pedido = ? AND chave_sessao = ? AND status_pagamento = 'aguardando' AND expira_em > CURRENT_TIMESTAMP");
                    $stmtFinalizar->bind_param("is", $idPedido, $chaveCarrinho);
                    $stmtFinalizar->execute();
                    $finalizado = $stmtFinalizar->affected_rows === 1;
                    $stmtFinalizar->close();
                    if (!$finalizado) {
                        cancelarPedidoExpirado($conn, $idPedido, $chaveCarrinho);
                    }
                } else {
                    $finalizado = cancelarPedidoExpirado($conn, $idPedido, $chaveCarrinho);
                }

                if ($finalizado && $acao === "finalizar_pagamento") {
                    redirecionarSucessoPagamento($idPedido);
                }

                $pedidoAtual = buscarPedidoPagamento($conn, $idPedido, $chaveCarrinho);
                if ($pedidoAtual && ($pedidoAtual["status_pagamento"] === "pago" || $pedidoAtual["status_pagamento"] === "confirmado")) {
                    redirecionarSucessoPagamento($idPedido);
                }
                if ($acao === "finalizar_pagamento") {
                    if ($pedidoAtual && $pedidoAtual["status_pagamento"] === "cancelado") {
                        $erro = "O prazo deste pedido terminou e ele foi cancelado. Os itens foram devolvidos ao estoque; volte ao catálogo para tentar novamente.";
                    } else {
                        $erro = "Não foi possível confirmar o pagamento. Atualize a página e tente novamente.";
                    }
                } elseif ($finalizado) {
                    $erro = "O prazo terminou e o pedido foi cancelado.";
                } else {
                    $erro = "O prazo deste pedido ainda não terminou. Aguarde o contador chegar a zero.";
                }
                $idPedidoConsulta = $idPedido;
                $pedidoPagamento = $pedidoAtual;
            } elseif (isset($_POST["comprar_agora"])) {
                $idProduto = filter_var($_POST["id_produto"] ?? null, FILTER_VALIDATE_INT);
                $idTamanho = filter_var($_POST["id_tamanho"] ?? null, FILTER_VALIDATE_INT);
                if (!$idProduto || !$idTamanho) {
                    throw new DomainException("Escolha um tamanho disponível para comprar.");
                }
                $stmtEstoque = $conn->prepare("SELECT e.quantidade FROM estoque e INNER JOIN produtos p ON p.id_produto = e.id_produto WHERE p.status = 'Ativo' AND e.id_produto = ? AND e.id_tamanho = ?");
                $stmtEstoque->bind_param("ii", $idProduto, $idTamanho);
                $stmtEstoque->execute();
                $estoque = $stmtEstoque->get_result()->fetch_assoc();
                $stmtEstoque->close();
                if (!$estoque || (int) $estoque["quantidade"] < 1) {
                    throw new DomainException("Este tamanho está esgotado.");
                }
                $_SESSION["checkout_direto"] = ["id_produto" => $idProduto, "id_tamanho" => $idTamanho];
                header("Location: ./pagamento.php", true, 303);
                exit;
            } elseif ($acao === "criar_pedido") {
                $tokenCheckout = $_POST["token_checkout"] ?? "";
                if (!is_string($tokenCheckout) || !preg_match('/^[a-f0-9]{64}$/', $tokenCheckout)) {
                    throw new DomainException("Atualize a página e tente novamente.");
                }

                $stmtPedidoExistente = $conn->prepare("SELECT id_pedido FROM pedidos_visitantes WHERE chave_sessao = ? AND token_checkout = ?");
                $stmtPedidoExistente->bind_param("ss", $chaveCarrinho, $tokenCheckout);
                $stmtPedidoExistente->execute();
                $pedidoExistente = $stmtPedidoExistente->get_result()->fetch_assoc();
                $stmtPedidoExistente->close();
                if ($pedidoExistente) {
                    unset($_SESSION["token_checkout"]);
                    header("Location: ./pagamento.php?pedido=" . (int) $pedidoExistente["id_pedido"], true, 303);
                    exit;
                }
                if (!isset($_SESSION["token_checkout"]) || !is_string($_SESSION["token_checkout"]) || !hash_equals($_SESSION["token_checkout"], $tokenCheckout)) {
                    http_response_code(403);
                    throw new DomainException("Este checkout já foi enviado. Atualize a página para continuar.");
                }

                $nome = $_POST["nome"] ?? "";
                $email = $_POST["email"] ?? "";
                $forma = $_POST["forma_pagamento"] ?? "";
                $entrega = $_POST["forma_entrega"] ?? "";
                if (!is_string($nome) || !is_string($email) || !is_string($forma) || !is_string($entrega)) {
                    throw new DomainException("Informe seus dados em um formato válido.");
                }
                $nome = trim($nome);
                $nome = preg_replace('/\s+/u', ' ', $nome);
                if (!is_string($nome)) {
                    throw new DomainException("Informe um nome completo válido.");
                }
                $partesNome = preg_split('/\s+/u', $nome, -1, PREG_SPLIT_NO_EMPTY);
                $email = trim($email);
                if (!$partesNome || count($partesNome) < 2 || tamanhoTextoPagamento($nome) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || tamanhoTextoPagamento($email) > 190 || $forma !== "pix" || $entrega !== "retirada") {
                    throw new DomainException("Informe seu nome completo, um e-mail válido e confira as opções de pagamento e retirada.");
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
                if (!$itens) {
                    throw new DomainException("Seu carrinho está vazio.");
                }

                $totalCentavos = 0;
                foreach ($itens as $item) {
                    if ($item["estoque"] === null || (int) $item["quantidade"] > (int) $item["estoque"]) {
                        throw new DomainException("O estoque de " . $item["nome"] . " mudou. Ajuste as quantidades no carrinho.");
                    }
                    $totalCentavos += (int) round((float) $item["preco"] * 100) * (int) $item["quantidade"];
                }
                $total = number_format($totalCentavos / 100, 2, ".", "");
                $duracaoMinutos = PIX_DURACAO_MINUTOS;
                $stmtPedidoNovo = $conn->prepare("INSERT INTO pedidos_visitantes (chave_sessao, nome_cliente, email_cliente, endereco_entrega, cidade, cep, forma_pagamento, total, expira_em, token_checkout) VALUES (?, ?, ?, NULL, NULL, NULL, ?, ?, DATE_ADD(CURRENT_TIMESTAMP, INTERVAL ? MINUTE), ?) ON DUPLICATE KEY UPDATE id_pedido = LAST_INSERT_ID(id_pedido)");
                $stmtPedidoNovo->bind_param("sssssis", $chaveCarrinho, $nome, $email, $forma, $total, $duracaoMinutos, $tokenCheckout);
                $stmtPedidoNovo->execute();
                $idPedido = (int) $conn->insert_id;
                $pedidoCriado = $stmtPedidoNovo->affected_rows === 1;
                $stmtPedidoNovo->close();

                if (!$pedidoCriado) {
                    $conn->commit();
                    unset($_SESSION["token_checkout"]);
                    header("Location: ./pagamento.php?pedido=" . $idPedido, true, 303);
                    exit;
                }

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
                    if ($stmtBaixarEstoque->affected_rows !== 1) {
                        throw new DomainException("Estoque insuficiente para " . $item["nome"] . ". Atualize o carrinho.");
                    }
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
                unset($_SESSION["token_checkout"]);
                header("Location: ./pagamento.php?pedido=" . $idPedido, true, 303);
                exit;
            } else {
                throw new DomainException("Ação de checkout inválida.");
            }
        } catch (DomainException $ex) {
            try {
                $conn->rollback();
            } catch (Throwable $ignorado) {
            }
            if ($erro === "") {
                $erro = $ex->getMessage();
            }
        } catch (Throwable $ex) {
            try {
                $conn->rollback();
            } catch (Throwable $ignorado) {
            }
            error_log("Falha ao concluir pedido: " . $ex->getMessage());
            http_response_code(500);
            $erro = "Não foi possível concluir seu pedido agora. Tente novamente.";
        }
    }
}

$itensCheckout = [];
$totalCheckout = 0;
if (!$pedidoPagamento && (!array_key_exists("pedido", $_GET) || $idPedidoConsulta !== false)) {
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
    foreach ($itensCheckout as $itemCheckout) {
        $totalCheckout += (int) round((float) $itemCheckout["preco"] * 100) * (int) $itemCheckout["quantidade"];
    }
    if ($itensCheckout && (!isset($_SESSION["token_checkout"]) || !is_string($_SESSION["token_checkout"]))) {
        $_SESSION["token_checkout"] = bin2hex(random_bytes(32));
    }
}
$tokenCheckout = isset($_SESSION["token_checkout"]) && is_string($_SESSION["token_checkout"]) ? $_SESSION["token_checkout"] : "";
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagamento | LEWIS</title>
    <link rel="stylesheet" href="./css/header.css">
    <link rel="stylesheet" href="./css/footer.css">
    <link rel="stylesheet" href="./css/produto-favoritos.css">
    <link rel="stylesheet" href="./css/motion.css">
</head>
<body>
<?php require __DIR__ . "/view/header.php"; ?>
<main class="pagamento-pagina">
    <header class="pagamento-cabecalho motion-reveal">
        <span>FINALIZE SUA ESCOLHA</span>
        <h1><?= $pedidoPagamento ? "Pagamento Pix" : "Pagamento" ?></h1>
    </header>
    <?php if ($erro): ?><p class="pagamento-erro" role="alert"><?= escaparPagamento($erro) ?></p><?php endif; ?>

    <?php if ($pedidoPagamento && $pedidoPagamento["status_pagamento"] === "aguardando"): ?>
        <section class="pagamento-pix" aria-label="Pagamento Pix">
            <div class="pagamento-pix-principal">
                <h2>Pedido #<?= (int) $pedidoPagamento["id_pedido"] ?></h2>
                <p>Ol&aacute;, <?= escaparPagamento($pedidoPagamento["nome_cliente"]) ?>. Escaneie o QR Code Pix est&aacute;tico abaixo e informe o valor exibido ao lado.</p>
                <p class="pagamento-pix-valor">R$ <?= number_format((float) $pedidoPagamento["total"], 2, ",", ".") ?></p>
                <div class="pagamento-pix-qr">
                    <img src="./image/qrcode.png" alt="QR Code Pix est&aacute;tico da LEWIS" data-pix-qr>
                </div>
                <div class="pagamento-pix-temporizador">
                    <span>Prazo para finalizar o pedido</span>
                    <strong data-pix-timer data-expires-at="<?= (int) $pedidoPagamento["expira_timestamp"] * 1000 ?>" data-server-now="<?= (int) $pedidoPagamento["server_timestamp"] * 1000 ?>" aria-live="off">--:--</strong>
                </div>
                <button class="botao-copiar-pix" type="button" data-pix-copy hidden>Copiar c&oacute;digo Pix</button>
                <p class="pagamento-pix-feedback" data-pix-copy-message role="status" aria-live="polite"></p>
                <form class="pagamento-expiracao-form" action="./pagamento.php?pedido=<?= (int) $pedidoPagamento["id_pedido"] ?>" method="post" data-pix-expiry-form>
                    <input type="hidden" name="token_carrinho" value="<?= escaparPagamento($tokenCarrinho) ?>">
                    <input type="hidden" name="id_pedido" value="<?= (int) $pedidoPagamento["id_pedido"] ?>">
                    <input type="hidden" name="acao" value="expirar_pedido">
                </form>
                <form class="pagamento-expiracao-form" action="./pagamento.php?pedido=<?= (int) $pedidoPagamento["id_pedido"] ?>" method="post">
                    <input type="hidden" name="token_carrinho" value="<?= escaparPagamento($tokenCarrinho) ?>">
                    <input type="hidden" name="id_pedido" value="<?= (int) $pedidoPagamento["id_pedido"] ?>">
                    <input type="hidden" name="acao" value="finalizar_pagamento">
                    <button class="botao-finalizar-pedido" type="submit">J&aacute; Paguei <span aria-hidden="true">&#8594;</span></button>
                </form>
            </div>
            <aside class="pagamento-pix-resumo" aria-label="Resumo do pedido">
                <span>COMO PAGAR</span>
                <ol class="pagamento-pix-instrucoes">
                    <li>Abra o aplicativo do seu banco e escolha pagar com Pix.</li>
                    <li>Escaneie o QR Code ou copie o c&oacute;digo, se dispon&iacute;vel.</li>
                    <li>Confira e informe o valor total do pedido antes de concluir.</li>
                    <li>Volte a esta p&aacute;gina e selecione “J&aacute; Paguei”.</li>
                </ol>
                <p class="pagamento-pix-aviso">Este fluxo &eacute; uma simula&ccedil;&atilde;o acad&ecirc;mica. N&atilde;o h&aacute; verifica&ccedil;&atilde;o banc&aacute;ria e a finaliza&ccedil;&atilde;o n&atilde;o comprova o recebimento do Pix.</p>
                <p><span>Comprador</span><strong><?= escaparPagamento($pedidoPagamento["nome_cliente"]) ?></strong></p>
                <p><span>Pedido</span><strong>#<?= (int) $pedidoPagamento["id_pedido"] ?></strong></p>
                <p><span>Total</span><strong>R$ <?= number_format((float) $pedidoPagamento["total"], 2, ",", ".") ?></strong></p>
            </aside>
        </section>
        <script src="./js/pagamento.js" defer></script>
    <?php elseif (!$pedidoPagamento && $itensCheckout): ?>
        <div class="pagamento-layout">
            <form class="pagamento-form" action="./pagamento.php" method="post">
                <input type="hidden" name="token_carrinho" value="<?= escaparPagamento($tokenCarrinho) ?>">
                <input type="hidden" name="token_checkout" value="<?= escaparPagamento($tokenCheckout) ?>">
                <input type="hidden" name="acao" value="criar_pedido">
                <fieldset>
                    <legend>Seus dados</legend>
                    <label>Nome completo<input name="nome" autocomplete="name" maxlength="120" minlength="4" required></label>
                    <label>E-mail<input type="email" name="email" autocomplete="email" maxlength="190" required></label>
                </fieldset>
                <fieldset>
                    <legend>Op&ccedil;&atilde;o de entrega e retirada</legend>
                    <label class="pagamento-opcao"><input type="radio" name="forma_entrega" value="retirada" checked required><span>Retirada na loja<small>Dispon&iacute;vel para este projeto demonstrativo.</small></span></label>
                </fieldset>
                <fieldset>
                    <legend>Pagamento</legend>
                    <label class="pagamento-opcao"><input type="radio" name="forma_pagamento" value="pix" checked required><span>Pix<small>Pagamento simulado para fins acad&ecirc;micos.</small></span></label>
                </fieldset>
                <p class="pagamento-nota">O total &eacute; calculado pelo servidor a partir dos produtos e quantidades atuais. Nenhuma cobran&ccedil;a real ser&aacute; processada.</p>
                <button class="botao-finalizar-pedido" type="submit">Continuar para o Pix <span aria-hidden="true">&#8594;</span></button>
            </form>
            <aside class="pagamento-resumo">
                <span>SEU PEDIDO</span>
                <?php foreach ($itensCheckout as $itemCheckout): ?>
                    <p><span><?= escaparPagamento($itemCheckout["nome"]) ?> · <?= escaparPagamento($itemCheckout["sigla"]) ?> × <?= (int) $itemCheckout["quantidade"] ?></span><strong>R$ <?= number_format((float) $itemCheckout["preco"] * (int) $itemCheckout["quantidade"], 2, ",", ".") ?></strong></p>
                <?php endforeach; ?>
                <div class="pagamento-total"><span>Total</span><strong>R$ <?= number_format($totalCheckout / 100, 2, ",", ".") ?></strong></div>
                <a href="./carrinho.php">Voltar ao carrinho</a>
            </aside>
        </div>
    <?php elseif (!$pedidoPagamento): ?>
        <section class="carrinho-vazio">
            <h2><?= array_key_exists("pedido", $_GET) ? "Pedido n&atilde;o encontrado" : "Seu carrinho est&aacute; vazio" ?></h2>
            <p><?= array_key_exists("pedido", $_GET) ? "N&atilde;o foi poss&iacute;vel localizar um pedido associado a esta sess&atilde;o." : "Adicione produtos antes de ir para o pagamento." ?></p>
            <a href="./catalogo.php">Explorar cole&ccedil;&atilde;o <span aria-hidden="true">&#8599;</span></a>
        </section>
    <?php elseif ($pedidoPagamento["status_pagamento"] === "cancelado"): ?>
        <section class="carrinho-vazio">
            <h2>Pedido cancelado</h2>
            <p>Este pedido n&atilde;o pode mais ser pago. Os itens reservados foram devolvidos ao estoque; crie um novo pedido se ainda desejar comprar.</p>
            <a href="./catalogo.php">Voltar ao cat&aacute;logo <span aria-hidden="true">&#8599;</span></a>
        </section>
    <?php else: ?>
        <section class="carrinho-vazio">
            <h2>Pedido indispon&iacute;vel</h2>
            <p>Este pedido n&atilde;o est&aacute; aguardando pagamento.</p>
            <a href="./catalogo.php">Explorar cole&ccedil;&atilde;o</a>
        </section>
    <?php endif; ?>
</main>
<?php require __DIR__ . "/view/footer.php"; ?>
</body>
</html>
