
<?php
require_once __DIR__ . "/data/admin_auth.php";
exigirAdministrador();
require __DIR__ . "/data/conexao.php";

$statusPermitidos = [
    "pago" => "Pago",
    "separacao" => "Em separação",
    "enviado" => "Enviado",
    "entregue" => "Entregue",
    "aguardando" => "Aguardando Pix",
    "cancelado" => "Cancelado",
];
$filtro = $_GET["status"] ?? "todos";
if (!is_string($filtro) || ($filtro !== "todos" && !isset($statusPermitidos[$filtro]))) {
    $filtro = "todos";
}

$contagens = array_fill_keys(array_keys($statusPermitidos), 0);
$sqlPedidosUnificados = "
    SELECT 'cliente' AS origem, p.id_pedido, p.data_pedido, p.valor_total, p.status_pedido, c.nome AS nome_cliente
    FROM pedidos p
    INNER JOIN clientes c ON c.id_cliente = p.id_cliente
    UNION ALL
    SELECT
        'visitante' AS origem,
        pv.id_pedido,
        DATE(pv.criado_em) AS data_pedido,
        pv.total AS valor_total,
        CASE
            WHEN pv.status_pagamento IN ('pago', 'confirmado') THEN 'Pago'
            WHEN pv.status_pagamento = 'aguardando' THEN 'Aguardando Pix'
            ELSE 'Cancelado'
        END AS status_pedido,
        pv.nome_cliente
    FROM pedidos_visitantes pv
";

$resultadoContagem = $conn->query("SELECT status_pedido, COUNT(*) AS total FROM ($sqlPedidosUnificados) AS pedidos_unificados GROUP BY status_pedido");
while ($linha = $resultadoContagem->fetch_assoc()) {
    $status = mb_strtolower(trim($linha["status_pedido"]), "UTF-8");
    $chaveStatus = [
        "pago" => "pago",
        "em separação" => "separacao",
        "em separacao" => "separacao",
        "enviado" => "enviado",
        "entregue" => "entregue",
        "aguardando pix" => "aguardando",
        "cancelado" => "cancelado",
    ][$status] ?? null;
    if ($chaveStatus !== null) {
        $contagens[$chaveStatus] = (int) $linha["total"];
    }
}

$resultadoTotal = $conn->query("SELECT COUNT(*) AS total FROM ($sqlPedidosUnificados) AS pedidos_unificados");
$total_pedidos = (int) $resultadoTotal->fetch_assoc()["total"];
$sqlPedidos = "SELECT * FROM ($sqlPedidosUnificados) AS pedidos_unificados";
if ($filtro !== "todos") {
    $statusBusca = $statusPermitidos[$filtro];
    $stmtPedidos = $conn->prepare($sqlPedidos . " WHERE status_pedido = ? ORDER BY data_pedido DESC, id_pedido DESC");
    $stmtPedidos->bind_param("s", $statusBusca);
    $stmtPedidos->execute();
    $resultado = $stmtPedidos->get_result();
} else {
    $resultado = $conn->query($sqlPedidos . " ORDER BY data_pedido DESC, id_pedido DESC");
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedidos</title>

    <link rel="stylesheet" href="./css/menu-lateral.css">
    <link rel="stylesheet" href="./css/header-adm.css">
    <link rel="stylesheet" href="./css/pedidos.css">
    <link rel="stylesheet" href="./css/modal-produto.css">
</head>

<body>

    <?php include 'view/menu-lateral.php'; ?>
    <?php include 'view/header-adm.php'; ?>

    <main>
        <div class="container">

            <div class="titulo">
                <h1>Pedidos</h1>

                <span>
                    <img src="./image/Pedidos-tela.svg" alt="">
                </span>
            </div>

            <!-- ABAS -->
            <div class="abas">

                <a href="pedidos.php?status=todos"
                   class="aba <?= $filtro == 'todos' ? 'ativa' : '' ?>">
                    Todos (<?= $total_pedidos ?>)
                </a>

                <a href="pedidos.php?status=pago"
                   class="aba <?= $filtro == 'pago' ? 'ativa' : '' ?>">
                    Pago (<?= $contagens["pago"] ?>)
                </a>

                <a href="pedidos.php?status=separacao"
                   class="aba <?= $filtro == 'separacao' ? 'ativa' : '' ?>">
                    Em separação (<?= $contagens["separacao"] ?>)
                </a>

                <a href="pedidos.php?status=enviado"
                   class="aba <?= $filtro == 'enviado' ? 'ativa' : '' ?>">
                    Enviado (<?= $contagens["enviado"] ?>)
                </a>

                <a href="pedidos.php?status=entregue"
                   class="aba <?= $filtro == 'entregue' ? 'ativa' : '' ?>">
                    Entregue (<?= $contagens["entregue"] ?>)
                </a>
                <a href="pedidos.php?status=aguardando"
                   class="aba <?= $filtro == 'aguardando' ? 'ativa' : '' ?>">
                    Aguardando Pix (<?= $contagens["aguardando"] ?>)
                </a>
                <a href="pedidos.php?status=cancelado"
                   class="aba <?= $filtro == 'cancelado' ? 'ativa' : '' ?>">
                    Cancelado (<?= $contagens["cancelado"] ?>)
                </a>

            </div>

            <!-- TABELA -->
            <div class="tabela-container">

                <table class="tabela">

                    <thead>
                        <tr>
                            <th>Nº do pedido</th>
                            <th>Cliente</th>
                            <th>Data</th>
                            <th>Status</th>
                            <th>Preço</th>
                            <th>Ação</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($resultado->num_rows > 0): ?>

                            <?php while ($pedido = $resultado->fetch_assoc()): ?>

                                <?php
                                $status = mb_strtolower(trim($pedido["status_pedido"]));

                                $classe_status = "pendente";

                                if ($status == "pago") {
                                    $classe_status = "pago";
                                } elseif ($status == "em separação" || $status == "em separacao") {
                                    $classe_status = "separacao";
                                } elseif ($status == "enviado") {
                                    $classe_status = "enviado";
                                } elseif ($status == "entregue") {
                                    $classe_status = "entregue";
                                } elseif ($status == "cancelado") {
                                    $classe_status = "cancelado";
                                }
                                ?>

                                <tr>

                                    <td>
                                        #<?= $pedido["id_pedido"] ?>
                                    </td>

                                    <td class="cliente">
                                        <?= htmlspecialchars($pedido["nome_cliente"]) ?>
                                    </td>

                                    <td class="data">
                                        <?= date("d/m/Y", strtotime($pedido["data_pedido"])) ?>
                                    </td>

                                    <td>
                                        <span class="status <?= $classe_status ?>">
                                            <?= htmlspecialchars($pedido["status_pedido"]) ?>
                                        </span>
                                    </td>

                                    <td class="preco">
                                        R$ <?= number_format($pedido["valor_total"], 2, ",", ".") ?>
                                    </td>

                                    <td>
                                        <button
                                            class="acao"
                                            type="button"
                                            onclick="abrirModal(this)"
                                            data-origem="<?= htmlspecialchars($pedido["origem"], ENT_QUOTES, "UTF-8") ?>"
                                            data-id="<?= $pedido['id_pedido'] ?>"
                                            data-cliente="<?= htmlspecialchars($pedido['nome_cliente'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-data="<?= date('d/m/Y', strtotime($pedido['data_pedido'])) ?>"
                                            data-status="<?= htmlspecialchars($pedido['status_pedido'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-preco="<?= number_format($pedido['valor_total'], 2, ',', '.') ?>"
                                        >
                                            •••
                                        </button>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6">
                                    Nenhum pedido encontrado.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>
    </main>

    <!-- MODAL -->
    <div class="modal-overlay" id="modalProduto" role="dialog" aria-modal="true" aria-labelledby="modalTitulo">

        <div class="modal-container">

            <div class="modal-informacoes">

                <h2 id="modalTitulo">Detalhes do pedido</h2>


            <h2 class="precom" id="modalPrecoDestaque">
                R$ 0,00
            </h2>

                <h1 id="modalNumero">Pedido #0</h1>


                <h2 class="preco" id="modalPreco">
                    R$ 0,00
                </h2>

                <hr>

                <div class="detalhes-produto">

                    <p id="modalCliente">Cliente:</p>

                    <p id="modalData">Data:</p>

                    <p id="modalStatus">Status:</p>

                </div>

                <div class="modal-botoes">

                    <button
                        class="btn-voltar"
                        type="button"
                        onclick="fecharModal()"
                    >
                        <img src="./image/Sair.svg" alt="">
                        Voltar
                    </button>

                    <a
                        href="#"
                        class="btn-editar"
                        id="btnDetalhes"
                    >
                        Ver pedido
                    </a>

                </div>

            </div>

        </div>

    </div>

    <script>
        let botaoPedidoAtivo = null;

        function abrirModal(botao) {

            const modal = document.getElementById("modalProduto");
            botaoPedidoAtivo = botao;

            const id = botao.dataset.id;
            const origem = botao.dataset.origem;
            const cliente = botao.dataset.cliente;
            const data = botao.dataset.data;
            const status = botao.dataset.status;
            const preco = botao.dataset.preco;

            document.getElementById("modalNumero").textContent =
                "Pedido #" + id;

            document.getElementById("modalCliente").textContent =
                "Cliente: " + cliente;

            document.getElementById("modalData").textContent =
                "Data: " + data;

            document.getElementById("modalStatus").textContent =
                "Status: " + status;

            document.getElementById("modalPreco").textContent =
                "R$ " + preco;
            document.getElementById("modalPrecoDestaque").textContent =
                "R$ " + preco;

            document.getElementById("btnDetalhes").href =
                "detalhes-pedido.php?origem=" + encodeURIComponent(origem) + "&id=" + encodeURIComponent(id);

            modal.style.display = "flex";
            modal.querySelector(".btn-voltar").focus();
        }

        function fecharModal() {
            document.getElementById("modalProduto").style.display = "none";
            if (botaoPedidoAtivo) botaoPedidoAtivo.focus();
        }

        // Fechar ao clicar fora do modal
        document.getElementById("modalProduto").addEventListener("click", function(event) {
            if (event.target === this) {
                fecharModal();
            }
        });

        // Fechar apertando ESC
        document.addEventListener("keydown", function(event) {
            if (event.key === "Escape") {
                fecharModal();
            }
        });

    </script>

</body>
</html>
