<?php
require_once __DIR__ . "/data/admin_auth.php";
exigirAdministrador();
require __DIR__ . "/data/conexao.php";

/* =====================================
   1. VENDAS TOTAIS
===================================== */

$sqlVendas = "
    SELECT
        COALESCE((
            SELECT SUM(valor_total)
            FROM pedidos
            WHERE LOWER(TRIM(status_pedido)) IN ('pago', 'em separação', 'enviado', 'entregue')
        ), 0) +
        COALESCE((
            SELECT SUM(total)
            FROM pedidos_visitantes
            WHERE status_pagamento IN ('pago', 'confirmado')
        ), 0) AS total_vendas
";

$resultadoVendas = $conn->query($sqlVendas);
$vendas = $resultadoVendas->fetch_object();

$totalVendas = $vendas->total_vendas;


/* =====================================
   2. TOTAL DE CLIENTES
===================================== */

$sqlClientes = "
    SELECT COUNT(*) AS total_clientes
    FROM clientes
    WHERE tipo_usuário = 'Cliente'
";

$resultadoClientes = $conn->query($sqlClientes);
$clientes = $resultadoClientes->fetch_object();

$totalClientes = $clientes->total_clientes;


/* =====================================
   3. TOTAL DE PEDIDOS
===================================== */

$sqlPedidos = "
    SELECT
        (SELECT COUNT(*) FROM pedidos) +
        (SELECT COUNT(*) FROM pedidos_visitantes) AS total_pedidos
";

$resultadoPedidos = $conn->query($sqlPedidos);
$pedidos = $resultadoPedidos->fetch_object();

$totalPedidos = $pedidos->total_pedidos;

$sqlProdutosVendidos = "
    SELECT COALESCE(SUM(itens.quantidade), 0) AS total
    FROM itens_pedido_visitante itens
    INNER JOIN pedidos_visitantes pedidos
        ON pedidos.id_pedido = itens.id_pedido
    WHERE pedidos.status_pagamento IN ('pago', 'confirmado')
";
$resultadoProdutosVendidos = $conn->query($sqlProdutosVendidos);
$produtosVendidos = (int) $resultadoProdutosVendidos->fetch_object()->total;


/* =====================================
   4. CLIENTES MAIS FREQUENTES
===================================== */

$sqlFrequentes = "
    SELECT
        clientes.id_cliente,
        clientes.nome,
        COUNT(pedidos.id_pedido) AS compras
    FROM clientes
    INNER JOIN pedidos
        ON clientes.id_cliente = pedidos.id_cliente
    WHERE clientes.tipo_usuário = 'Cliente'
    GROUP BY clientes.id_cliente, clientes.nome
    ORDER BY compras DESC
    LIMIT 5
";

$resultadoFrequentes = $conn->query($sqlFrequentes);


/* =====================================
   5. PRODUTOS MAIS RECENTES
===================================== */

$sqlRecentes = "
    SELECT
        id_produto,
        nome
    FROM produtos
    ORDER BY id_produto DESC
    LIMIT 5
";

$resultadoRecentes = $conn->query($sqlRecentes);


/* =====================================
   6. FORMATAÇÃO DAS VENDAS
===================================== */

$totalVendasFormatado = number_format(
    $totalVendas,
    2,
    ',',
    '.'
);
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tela Inicial</title>
    <link rel="stylesheet" href="./css/header-adm.css">
    <link rel="stylesheet" href="./css/menu-lateral.css">
    <link rel="stylesheet" href="./css/tela-inicial.css">
    <link rel="shortcut icon" href="./image/icon.png" type="image/x-icon">
</head>

<body>
    <?php include 'view/header-adm.php'; ?>
    <?php include 'view/menu-lateral.php'; ?>

    <main class="dashboard-content">
        <div class="dashboard">


    <section >
        <h1>Olá, <span><?= htmlspecialchars($_SESSION["nome"] ?? "Administrador") ?>!</span></h1>
        <p>Aqui está um resumo da sua loja.</p>
    </section>



            <section class="dashboard-cards">

                <div class="info-card">
                    <span>VENDAS TOTAIS</span>
                    <h2>R$ <?= $totalVendasFormatado ?></h2>
                </div>

                <div class="info-card">
                    <span>CLIENTES</span>
                    <h2><?= $totalClientes ?></h2>
                </div>

                <div class="info-card">
                    <span>PEDIDOS</span>
                    <h2><?= $totalPedidos ?></h2>
                </div>

                <div class="info-card">
                    <span>ITENS EM PEDIDOS DE VISITANTES</span>
                    <h2><?= $produtosVendidos ?></h2>
                </div>

            </section>


            <section class="dashboard-tables">


                <div class="dashboard-table">

                    <div class="table-header">
                        <h3>Clientes mais frequentes</h3>
                    </div>

                    <div class="conteudo-tabela">
                        <table>
                            <thead>
                                <tr>
                                    <th>POS.</th>
                                    <th>ID</th>
                                    <th>NOME</th>
                                    <th>COMPRAS</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php
                                $posicao = 1;

                                if ($resultadoFrequentes->num_rows > 0):
                                    while ($cliente = $resultadoFrequentes->fetch_object()):
                                ?>

                                        <tr>
                                            <td><?= $posicao ?>.</td>

                                            <td><?= $cliente->id_cliente ?></td>

                                            <td>
                                                <?= htmlspecialchars($cliente->nome) ?>
                                            </td>

                                            <td><?= $cliente->compras ?></td>
                                        </tr>

                                    <?php
                                        $posicao++;
                                    endwhile;
                                else:
                                    ?>

                                    <tr>
                                        <td colspan="4">Nenhum cliente com compras encontrado.</td>
                                    </tr>

                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                </div>


                <div class="dashboard-table">

                    <div class="table-header">
                        <h3>Produtos mais recentes</h3>
                    </div>

                    <div class="conteudo-tabela ">
                        <table>
                            <thead>
                                <tr>
                                    <th>Class.</th>
                                    <th>ID</th>
                                    <th>Nome</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php
                                $posicao = 1;

                                if ($resultadoRecentes->num_rows > 0):
                                    while ($produto = $resultadoRecentes->fetch_object()):
                                ?>

                                        <tr>
                                            <td><?= $posicao ?>.</td>

                                            <td><?= $produto->id_produto ?></td>

                                            <td>
                                                <?= htmlspecialchars($produto->nome) ?>
                                            </td>
                                        </tr>

                                    <?php
                                        $posicao++;
                                    endwhile;
                                else:
                                    ?>

                                    <tr>
                                        <td colspan="3">Nenhum produto cadastrado.</td>
                                    </tr>

                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                </div>

            </section>
        </div>
    </main>

</body>

</html>