<?php
require_once __DIR__ . "/data/auth.php";
$idPedidoRetorno = filter_var($_GET["pedido"] ?? null, FILTER_VALIDATE_INT);
$destinoSucesso = $idPedidoRetorno !== false && $idPedidoRetorno > 0
    ? "pedido-sucesso.php?pedido=" . $idPedidoRetorno
    : "carrinho.php";
exigirCliente($destinoSucesso);
require __DIR__ . "/data/sessao_carrinho.php";

function escaparSucessoPedido($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

$idPedido = filter_var($_GET["pedido"] ?? null, FILTER_VALIDATE_INT);
if ($idPedido === false || $idPedido < 1) {
    http_response_code(404);
    $pedido = null;
} else {
    $stmtPedido = $conn->prepare("SELECT id_pedido, nome_cliente, total, status_pagamento FROM pedidos_visitantes WHERE id_pedido = ? AND chave_sessao = ?");
    $stmtPedido->bind_param("is", $idPedido, $chaveCarrinho);
    $stmtPedido->execute();
    $pedido = $stmtPedido->get_result()->fetch_assoc();
    $stmtPedido->close();

    if (!$pedido) {
        http_response_code(404);
    } elseif (!in_array($pedido["status_pagamento"], ["pago", "confirmado"], true)) {
        header("Location: ./pagamento.php?pedido=" . (int) $pedido["id_pedido"], true, 303);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedido finalizado | LEWIS</title>
    <link rel="stylesheet" href="./css/header.css">
    <link rel="stylesheet" href="./css/footer.css">
    <link rel="stylesheet" href="./css/produto-favoritos.css">
    <link rel="stylesheet" href="./css/motion.css">
</head>
<body>
    <?php require __DIR__ . "/view/header.php"; ?>
    <main class="pagamento-pagina">
        <header class="pagamento-cabecalho motion-reveal">
            <span>LEWIS · SELEÇÃO CONCLUÍDA</span>
            <h1>Pedido finalizado</h1>
        </header>
        <?php if ($pedido): ?>
            <section class="pagamento-sucesso" aria-labelledby="pedido-finalizado">
                <span class="pagamento-selo" aria-hidden="true">&#10003;</span>
                <h2 id="pedido-finalizado">Obrigado, <?= escaparSucessoPedido($pedido["nome_cliente"]) ?>.</h2>
                <p>Seu pedido <strong>#<?= (int) $pedido["id_pedido"] ?></strong> foi finalizado.</p>
                <p>Total: <strong>R$ <?= number_format((float) $pedido["total"], 2, ",", ".") ?></strong></p>
                <p class="pagamento-aviso-simulacao">Esta é uma confirmação acadêmica simulada. Ela não confirma o recebimento de uma transferência Pix.</p>
                <a href="./catalogo.php">Voltar ao catálogo</a>
            </section>
        <?php else: ?>
            <section class="carrinho-vazio">
                <h2>Pedido não encontrado</h2>
                <p>Não foi possível localizar um pedido associado a esta sessão.</p>
                <a href="./catalogo.php">Explorar coleção</a>
            </section>
        <?php endif; ?>
    </main>
    <?php require __DIR__ . "/view/footer.php"; ?>
</body>
</html>
