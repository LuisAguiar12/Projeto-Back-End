
<?php
require "./data/conexao.php";

// Receber o filtro de status
$filtro = $_GET["status"] ?? "todos";

// Status permitidos
$status_permitidos = [
    "pago" => "Pago",
    "separacao" => "Em separação",
    "enviado" => "Enviado",
    "entregue" => "Entregue"
];

// Inicializar contadores
$contagens = [
    "pago" => 0,
    "separacao" => 0,
    "enviado" => 0,
    "entregue" => 0
];

// Buscar quantidade de pedidos por status
$sql_contagem = "SELECT status_pedido, COUNT(*) AS total
                 FROM pedidos
                 GROUP BY status_pedido";

$resultado_contagem = $conn->query($sql_contagem);

if (!$resultado_contagem) {
    die("Erro ao contar pedidos: " . $conn->error);
}

// Preencher contadores
while ($linha = $resultado_contagem->fetch_assoc()) {
    $status = mb_strtolower(trim($linha["status_pedido"]));

    if ($status == "pago") {
        $contagens["pago"] += $linha["total"];
    } elseif ($status == "em separação" || $status == "em separacao") {
        $contagens["separacao"] += $linha["total"];
    } elseif ($status == "enviado") {
        $contagens["enviado"] += $linha["total"];
    } elseif ($status == "entregue") {
        $contagens["entregue"] += $linha["total"];
    }
}

// Buscar total de pedidos
$sql_total = "SELECT COUNT(*) AS total FROM pedidos";
$resultado_total = $conn->query($sql_total);

if (!$resultado_total) {
    die("Erro ao buscar total: " . $conn->error);
}

$total_pedidos = $resultado_total->fetch_assoc()["total"];

// Buscar pedidos e nomes dos clientes
$sql = "SELECT
            p.id_pedido,
            p.data_pedido,
            p.valor_total,
            p.status_pedido,
            c.nome AS nome_cliente
        FROM pedidos p
        INNER JOIN clientes c
            ON p.id_cliente = c.id_cliente";

// Aplicar filtro
if ($filtro != "todos" && isset($status_permitidos[$filtro])) {
    $status_busca = $status_permitidos[$filtro];

    $sql .= " WHERE p.status_pedido = ?";
    $sql .= " ORDER BY p.id_pedido DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $status_busca);
    $stmt->execute();

    $resultado = $stmt->get_result();

} else {
    $sql .= " ORDER BY p.id_pedido DESC";
    $resultado = $conn->query($sql);
}

if (!$resultado) {
    die("Erro ao buscar pedidos: " . $conn->error);
}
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
    <title>Pedidos</title>

    <link rel="stylesheet" href="./css/menu-lateral.css">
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
    <div class="modal-overlay" id="modalProduto">

        <div class="modal-container">

            <div class="modal-informacoes">

                <h2>Detalhes do pedido</h2>

<<<<<<< HEAD
            <h2 class="precom" id="modalPreco">
                R$ 0,00
            </h2>
=======
                <h1 id="modalNumero">Pedido #0</h1>
>>>>>>> 49b35045171d166881d8aa5598a2f901ebeb47ce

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

        function abrirModal(botao) {

            const modal = document.getElementById("modalProduto");

            const id = botao.dataset.id;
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

            document.getElementById("btnDetalhes").href =
                "detalhes-pedido.php?id=" + id;

            modal.style.display = "flex";
        }

        function fecharModal() {
            document.getElementById("modalProduto").style.display = "none";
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
