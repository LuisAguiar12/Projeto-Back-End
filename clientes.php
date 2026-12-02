<<<<<<< HEAD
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
=======

<?php
require "./data/conexao.php";

$mensagem = "";
$tipo_mensagem = "";

// Processar edição ou exclusão
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $acao = $_POST["acao"] ?? "";
    $id = (int) ($_POST["id_cliente"] ?? 0);

    if ($id <= 0) {
        header("Location: clientes.php?erro=id");
        exit;
    }

    try {
        if ($acao === "editar") {
            $nome = trim($_POST["nome"] ?? "");
            $email = trim($_POST["email"] ?? "");
            $telefone = trim($_POST["telefone"] ?? "");

            if ($nome === "" || $email === "" || $telefone === "") {
                header("Location: clientes.php?erro=campos");
                exit;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                header("Location: clientes.php?erro=email");
                exit;
            }

            $sql = "UPDATE clientes
                    SET nome = ?, email = ?, telefone = ?
                    WHERE id_cliente = ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssi", $nome, $email, $telefone, $id);
            $stmt->execute();

            header("Location: clientes.php?sucesso=editado");
            exit;
        }

        if ($acao === "excluir") {
            $sql = "DELETE FROM clientes WHERE id_cliente = ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();

            if ($stmt->affected_rows === 0) {
                header("Location: clientes.php?erro=nao_encontrado");
                exit;
            }

            header("Location: clientes.php?sucesso=excluido");
            exit;
        }
    } catch (mysqli_sql_exception $e) {
        if ($acao === "editar" && $e->getCode() == 1062) {
            header("Location: clientes.php?erro=email_existente");
            exit;
        }

        header("Location: clientes.php?erro=operacao");
        exit;
    }
}

// Mensagens
if (isset($_GET["sucesso"])) {
    if ($_GET["sucesso"] === "editado") {
        $mensagem = "Cliente atualizado com sucesso!";
        $tipo_mensagem = "sucesso";
    } elseif ($_GET["sucesso"] === "excluido") {
        $mensagem = "Cliente excluído com sucesso!";
        $tipo_mensagem = "sucesso";
    }
}

if (isset($_GET["erro"])) {
    $mensagens_erro = [
        "id" => "Cliente inválido.",
        "campos" => "Preencha todos os campos.",
        "email" => "Informe um e-mail válido.",
        "email_existente" => "Este e-mail já está cadastrado.",
        "nao_encontrado" => "Cliente não encontrado.",
        "operacao" => "Não foi possível realizar a operação."
    ];

    $mensagem = $mensagens_erro[$_GET["erro"]] ?? "Ocorreu um erro.";
    $tipo_mensagem = "erro";
}

// Buscar clientes
$sql = "SELECT
            clientes.id_cliente,
            clientes.nome,
            clientes.email,
            clientes.telefone,
            COUNT(pedidos.id_pedido) AS total_compras
        FROM clientes
        LEFT JOIN pedidos
            ON clientes.id_cliente = pedidos.id_cliente
        GROUP BY
            clientes.id_cliente,
            clientes.nome,
            clientes.email,
            clientes.telefone
        ORDER BY clientes.id_cliente DESC";

$resultado = $conn->query($sql);
?>

>>>>>>> 49b35045171d166881d8aa5598a2f901ebeb47ce
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Clientes</title>

    <link rel="stylesheet" href="./css/menu-lateral.css">
    <link rel="stylesheet" href="./css/header-adm.css">
    <link rel="stylesheet" href="./css/clientes.css">

    <link rel="shortcut icon" href="./image/icon.png" type="image/x-icon">
</head>

<body>

    <?php include "view/header-adm.php"; ?>
    <?php include "view/menu-lateral.php"; ?>

    <div class="conteudo">

        <main class="pagina-clientes">

            <div class="titulo">
                <div class="titulo-texto">
                    <h1>Clientes</h1>
                    <img src="./image/Clientes-tela.svg" alt="">
                </div>

                <p>Gerencie os clientes cadastrados na sua loja.</p>
            </div>

            <?php if ($mensagem !== ""): ?>
                <div class="mensagem <?= $tipo_mensagem ?>">
                    <?= htmlspecialchars($mensagem, ENT_QUOTES, "UTF-8") ?>
                </div>
            <?php endif; ?>

            <section class="filtros">

                <div class="filtro-container">
                    <input
                        type="text"
                        id="buscarCliente"
                        placeholder="Buscar cliente...">
                </div>

                <div class="filtro-container select-container">
                    <select id="filtroCompras">
                        <option value="todos">Todos os clientes</option>
                        <option value="com">Com compras</option>
                        <option value="sem">Sem compras</option>
                    </select>
                </div>

                <button type="button" class="btn-limpar" id="limparFiltros">
                    Limpar filtros
                </button>

            </section>

            <div class="tabela-container">

                <table class="tabela">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>NOME</th>
                            <th>E-MAIL</th>
                            <th>TELEFONE</th>
                            <th>COMPRAS</th>
                            <th>AÇÃO</th>
                        </tr>
                    </thead>

                    <tbody id="corpoTabela">

                        <?php while ($cliente = $resultado->fetch_object()): ?>

                            <tr
                                data-nome="<?= htmlspecialchars($cliente->nome, ENT_QUOTES, "UTF-8") ?>"
                                data-email="<?= htmlspecialchars($cliente->email, ENT_QUOTES, "UTF-8") ?>"
                                data-telefone="<?= htmlspecialchars($cliente->telefone, ENT_QUOTES, "UTF-8") ?>"
                                data-compras="<?= (int) $cliente->total_compras ?>">

                                <td>
                                    <?= (int) $cliente->id_cliente ?>
                                </td>

                                <td class="nome-cliente">
                                    <?= htmlspecialchars($cliente->nome, ENT_QUOTES, "UTF-8") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($cliente->email, ENT_QUOTES, "UTF-8") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($cliente->telefone, ENT_QUOTES, "UTF-8") ?>
                                </td>

                                <td>
                                    <span class="quantidade-compras">
                                        <?= (int) $cliente->total_compras ?>
                                    </span>
                                </td>

                                <td>
                                    <button
                                        type="button"
                                        class="acao"
                                        onclick="abrirModal(this)"
                                        data-id="<?= (int) $cliente->id_cliente ?>"
                                        data-nome="<?= htmlspecialchars($cliente->nome, ENT_QUOTES, "UTF-8") ?>"
                                        data-email="<?= htmlspecialchars($cliente->email, ENT_QUOTES, "UTF-8") ?>"
                                        data-telefone="<?= htmlspecialchars($cliente->telefone, ENT_QUOTES, "UTF-8") ?>"
                                        data-compras="<?= (int) $cliente->total_compras ?>">

                                        <i class="fa-solid fa-ellipsis"></i>

                                        •••
                                    </button>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                        <tr id="nenhumResultado" style="display: none;">
                            <td colspan="6" class="sem-resultados">
                                Nenhum cliente encontrado.
                            </td>
                        </tr>

                    </tbody>

                </table>

            </div>

            <p class="total-clientes" id="totalClientes"></p>

        </main>

    </div>

    <!-- Modal do cliente -->
    <div class="modal-overlay" id="modalCliente">

        <div class="modal-container">

            <button
                class="fechar-modal"
                type="button"
                onclick="fecharModal()">
                &times;
            </button>

            <div class="modal-cabecalho">
                <h2 id="modalTitulo">Detalhes do cliente</h2>
                <p>Confira ou atualize as informações cadastradas.</p>
            </div>

            <!-- Visualização dos detalhes -->
            <div id="visualizacaoCliente">

                <div class="informacao">
                    <span>ID do cliente</span>
                    <strong id="modalId"></strong>
                </div>

                <div class="informacao">
                    <span>Nome</span>
                    <strong id="modalNome"></strong>
                </div>

                <div class="informacao">
                    <span>E-mail</span>
                    <strong id="modalEmail"></strong>
                </div>

                <div class="informacao">
                    <span>Telefone</span>
                    <strong id="modalTelefone"></strong>
                </div>

                <div class="informacao">
                    <span>Total de compras</span>
                    <strong id="modalCompras"></strong>
                </div>

                <div class="modal-botoes">

                    <button
                        type="button"
                        class="btn-editar"
                        onclick="mostrarEdicao()">
                        Editar cliente
                    </button>

                    <button
                        type="button"
                        class="btn-excluir"
                        onclick="excluirCliente()">
                        Excluir cliente
                    </button>

                </div>

            </div>

            <!-- Formulário de edição -->
            <form
                method="POST"
                id="formEditar"
                class="form-editar"
                style="display: none;">

                <input type="hidden" name="acao" value="editar">
                <input type="hidden" name="id_cliente" id="editarId">

                <div class="campo-modal">
                    <label for="editarNome">Nome</label>
                    <input type="text" name="nome" id="editarNome" required>
                </div>

                <div class="campo-modal">
                    <label for="editarEmail">E-mail</label>
                    <input type="email" name="email" id="editarEmail" required>
                </div>

                <div class="campo-modal">
                    <label for="editarTelefone">Telefone</label>
                    <input type="text" name="telefone" id="editarTelefone" required>
                </div>

                <div class="modal-botoes">

                    <button
                        type="button"
                        class="btn-cancelar"
                        onclick="voltarVisualizacao()">
                        Cancelar
                    </button>

                    <button type="submit" class="btn-editar">
                        Salvar alterações
                    </button>

                </div>

            </form>

            <!-- Formulário de exclusão -->
            <form method="POST" id="formExcluir" style="display: none;">
                <input type="hidden" name="acao" value="excluir">
                <input type="hidden" name="id_cliente" id="excluirId">
            </form>

        </div>

    </div>

    <script>
        // Referência única ao modal
        const modal = document.getElementById("modalCliente");

        // Abrir modal e preencher os dados do cliente selecionado
        function abrirModal(botao) {

            const id = botao.dataset.id;
            const nome = botao.dataset.nome;
            const email = botao.dataset.email;
            const telefone = botao.dataset.telefone;
            const compras = botao.dataset.compras;

            // Preencher detalhes
            document.getElementById("modalId").textContent = id;
            document.getElementById("modalNome").textContent = nome;
            document.getElementById("modalEmail").textContent = email;
            document.getElementById("modalTelefone").textContent = telefone;
            document.getElementById("modalCompras").textContent = compras;

            // Preencher formulário de edição
            document.getElementById("editarId").value = id;
            document.getElementById("editarNome").value = nome;
            document.getElementById("editarEmail").value = email;
            document.getElementById("editarTelefone").value = telefone;

            // Preencher formulário de exclusão
            document.getElementById("excluirId").value = id;

            // Sempre iniciar mostrando os detalhes
            document.getElementById("visualizacaoCliente").style.display = "block";
            document.getElementById("formEditar").style.display = "none";
            document.getElementById("modalTitulo").textContent = "Detalhes do cliente";

            // Abrir modal
            modal.classList.add("ativo");
        }

        // Fechar modal
        function fecharModal() {
            modal.classList.remove("ativo");
        }

        // Mostrar formulário de edição
        function mostrarEdicao() {
            document.getElementById("visualizacaoCliente").style.display = "none";
            document.getElementById("formEditar").style.display = "block";
            document.getElementById("modalTitulo").textContent = "Editar cliente";
        }

        // Voltar para os detalhes
        function voltarVisualizacao() {
            document.getElementById("visualizacaoCliente").style.display = "block";
            document.getElementById("formEditar").style.display = "none";
            document.getElementById("modalTitulo").textContent = "Detalhes do cliente";
        }

        // Excluir cliente
        function excluirCliente() {
            if (confirm("Tem certeza que deseja excluir este cliente?")) {
                document.getElementById("formExcluir").submit();
            }
        }

        // Fechar clicando fora do modal
        modal.addEventListener("click", function(event) {
            if (event.target === modal) {
                fecharModal();
            }
        });

        // Fechar pressionando ESC
        document.addEventListener("keydown", function(event) {
            if (event.key === "Escape") {
                fecharModal();
            }
        });

        // Filtros
        const buscarCliente = document.getElementById("buscarCliente");
        const filtroCompras = document.getElementById("filtroCompras");
        const limparFiltros = document.getElementById("limparFiltros");
        const linhas = document.querySelectorAll("#corpoTabela tr[data-nome]");
        const nenhumResultado = document.getElementById("nenhumResultado");
        const totalClientes = document.getElementById("totalClientes");

        function aplicarFiltros() {

            const busca = buscarCliente.value.toLowerCase().trim();
            const compras = filtroCompras.value;

            let quantidadeVisivel = 0;

            linhas.forEach(function(linha) {

                const nome = linha.dataset.nome.toLowerCase();
                const email = linha.dataset.email.toLowerCase();
                const telefone = linha.dataset.telefone.toLowerCase();
                const totalCompras = Number(linha.dataset.compras);

                const correspondeBusca =
                    nome.includes(busca) ||
                    email.includes(busca) ||
                    telefone.includes(busca);

                let correspondeCompras = true;

                if (compras === "com") {
                    correspondeCompras = totalCompras > 0;
                } else if (compras === "sem") {
                    correspondeCompras = totalCompras === 0;
                }

                const mostrar = correspondeBusca && correspondeCompras;

                linha.style.display = mostrar ? "" : "none";

                if (mostrar) {
                    quantidadeVisivel++;
                }
            });

            nenhumResultado.style.display =
                quantidadeVisivel === 0 ? "" : "none";

            totalClientes.textContent =
                quantidadeVisivel + (
                    quantidadeVisivel === 1
                        ? " cliente encontrado"
                        : " clientes encontrados"
                );
        }

        buscarCliente.addEventListener("input", aplicarFiltros);
        filtroCompras.addEventListener("change", aplicarFiltros);

        limparFiltros.addEventListener("click", function() {
            buscarCliente.value = "";
            filtroCompras.value = "todos";
            aplicarFiltros();
        });

        // Aplicar filtros ao carregar a página
        aplicarFiltros();
    </script>

</body>
</html>
