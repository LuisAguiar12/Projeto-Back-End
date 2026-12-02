<?php
require_once __DIR__ . "/data/admin_auth.php";
exigirAdministrador();
require __DIR__ . "/data/conexao.php";

function escaparDetalhePedido($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

$idPedido = filter_var($_GET["id"] ?? null, FILTER_VALIDATE_INT);
$origem = $_GET["origem"] ?? "";
$pedido = null;
$itens = [];

if ($idPedido === false || $idPedido < 1 || !is_string($origem) || !in_array($origem, ["cliente", "visitante"], true)) {
    http_response_code(404);
} elseif ($origem === "visitante") {
    $stmtPedido = $conn->prepare("SELECT id_pedido, nome_cliente, email_cliente, total AS valor_total, status_pagamento, criado_em, expira_em FROM pedidos_visitantes WHERE id_pedido = ?");
    $stmtPedido->bind_param("i", $idPedido);
    $stmtPedido->execute();
    $pedido = $stmtPedido->get_result()->fetch_assoc();
    $stmtPedido->close();

    if ($pedido) {
        $stmtItens = $conn->prepare("SELECT nome_produto, tamanho, preco_unitario, quantidade FROM itens_pedido_visitante WHERE id_pedido = ? ORDER BY id_item_pedido");
        $stmtItens->bind_param("i", $idPedido);
        $stmtItens->execute();
        $itens = $stmtItens->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmtItens->close();
    } else {
        http_response_code(404);
    }
} else {
    $stmtPedido = $conn->prepare("SELECT p.id_pedido, c.nome AS nome_cliente, c.email AS email_cliente, p.valor_total, p.status_pedido, p.data_pedido FROM pedidos p INNER JOIN clientes c ON c.id_cliente = p.id_cliente WHERE p.id_pedido = ?");
    $stmtPedido->bind_param("i", $idPedido);
    $stmtPedido->execute();
    $pedido = $stmtPedido->get_result()->fetch_assoc();
    $stmtPedido->close();

    if (!$pedido) {
        http_response_code(404);
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes do pedido | LEWIS</title>
    <link rel="stylesheet" href="./css/menu-lateral.css">
    <link rel="stylesheet" href="./css/header-adm.css">
    <link rel="stylesheet" href="./css/pedidos.css">
</head>
<body>
    <?php include __DIR__ . "/view/menu-lateral.php"; ?>
    <?php include __DIR__ . "/view/header-adm.php"; ?>
    <main>
        <div class="container">
            <a href="./pedidos.php">Voltar aos pedidos</a>
            <?php if ($pedido): ?>
                <?php
                $status = $origem === "visitante"
                    ? (in_array($pedido["status_pagamento"], ["pago", "confirmado"], true) ? "Pago" : ($pedido["status_pagamento"] === "aguardando" ? "Aguardando Pix" : "Cancelado"))
                    : $pedido["status_pedido"];
                $dataPedido = $origem === "visitante" ? $pedido["criado_em"] : $pedido["data_pedido"];
                ?>
                <h1>Pedido #<?= (int) $pedido["id_pedido"] ?></h1>
                <p><strong>Origem:</strong> <?= $origem === "visitante" ? "Compra como visitante" : "Conta de cliente" ?></p>
                <p><strong>Cliente:</strong> <?= escaparDetalhePedido($pedido["nome_cliente"]) ?></p>
                <p><strong>E-mail:</strong> <?= escaparDetalhePedido($pedido["email_cliente"]) ?></p>
                <p><strong>Data:</strong> <?= escaparDetalhePedido(date("d/m/Y H:i", strtotime($dataPedido))) ?></p>
                <p><strong>Status:</strong> <?= escaparDetalhePedido($status) ?></p>
                <p><strong>Total:</strong> R$ <?= number_format((float) $pedido["valor_total"], 2, ",", ".") ?></p>

                <?php if ($origem === "visitante"): ?>
                    <h2>Itens do pedido</h2>
                    <?php if ($itens): ?>
                        <div class="tabela-container">
                            <table class="tabela">
                                <thead>
                                    <tr><th>Produto</th><th>Tamanho</th><th>Quantidade</th><th>Preço</th><th>Subtotal</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($itens as $item): ?>
                                        <tr>
                                            <td><?= escaparDetalhePedido($item["nome_produto"]) ?></td>
                                            <td><?= escaparDetalhePedido($item["tamanho"]) ?></td>
                                            <td><?= (int) $item["quantidade"] ?></td>
                                            <td>R$ <?= number_format((float) $item["preco_unitario"], 2, ",", ".") ?></td>
                                            <td>R$ <?= number_format((float) $item["preco_unitario"] * (int) $item["quantidade"], 2, ",", ".") ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p>Este pedido não possui itens registrados.</p>
                    <?php endif; ?>
                <?php else: ?>
                    <p>Os pedidos legados não armazenam os itens individualmente.</p>
                <?php endif; ?>
            <?php else: ?>
                <h1>Pedido não encontrado</h1>
                <p>Não foi possível localizar este pedido.</p>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
