<?php

require "./data/conexao.php";

$mensagem_erro = "";

// CADASTRAR PRODUTO
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // RECEBER DADOS DO FORMULÁRIO
    $nome = trim($_POST["nome"] ?? "");
    $descricao = trim($_POST["descricao"] ?? "");
    $categoria = (int) ($_POST["categoria"] ?? 0);
    $genero = (int) ($_POST["genero"] ?? 0);
    $tamanho = (int) ($_POST["tamanho"] ?? 0);
    $preco = (float) ($_POST["preco"] ?? 0);
    $quantidade = (int) ($_POST["estoque"] ?? 0);
    $status = $_POST["status"] ?? "";

    // VERIFICAR CAMPOS
    if (
        $nome === "" ||
        $descricao === "" ||
        $categoria <= 0 ||
        $genero <= 0 ||
        $tamanho <= 0 ||
        $preco <= 0 ||
        $quantidade < 0 ||
        !in_array($status, ["Ativo", "Inativo"], true)
    ) {

        if ($nome === "") {
            $mensagem_erro = "O nome está vazio.";
        } elseif ($descricao === "") {
            $mensagem_erro = "A descrição está vazia.";
        } elseif ($categoria <= 0) {
            $mensagem_erro = "Selecione uma categoria.";
        } elseif ($genero <= 0) {
            $mensagem_erro = "Selecione um gênero.";
        } elseif ($tamanho <= 0) {
            $mensagem_erro = "Selecione um tamanho.";
        } elseif ($preco <= 0) {
            $mensagem_erro = "O preço precisa ser maior que zero.";
        } elseif ($quantidade < 0) {
            $mensagem_erro = "A quantidade não pode ser negativa.";
        } elseif (!in_array($status, ["Ativo", "Inativo"], true)) {
            $mensagem_erro = "Selecione o status do produto.";
        }
    } else {

        $imagens_salvas = [];

        try {

            // INICIAR TRANSAÇÃO
            $conn->begin_transaction();

            // 1. CADASTRAR PRODUTO
            $sql = "INSERT INTO produtos
                (nome, descricao, preco, id_categoria, id_genero, status)
                VALUES (?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);

            $stmt->bind_param(
                "ssdiis",
                $nome,
                $descricao,
                $preco,
                $categoria,
                $genero,
                $status
            );

            $stmt->execute();

            // PEGAR ID DO PRODUTO CADASTRADO
            $id_produto = $conn->insert_id;

            // 2. CADASTRAR ESTOQUE
            $sql_estoque = "INSERT INTO estoque
                (id_produto, id_tamanho, quantidade)
                VALUES (?, ?, ?)";

            $stmt_estoque = $conn->prepare($sql_estoque);

            $stmt_estoque->bind_param(
                "iii",
                $id_produto,
                $tamanho,
                $quantidade
            );

            $stmt_estoque->execute();

            // 3. CADASTRAR IMAGENS
            $pasta = "./uploads/produtos/";

            if (!is_dir($pasta)) {
                mkdir($pasta, 0775, true);
            }

            if (isset($_FILES["imagens"])) {

                $sql_imagem = "INSERT INTO produtos_imagens
                    (id_produto, url_imagem)
                    VALUES (?, ?)";

                $stmt_imagem = $conn->prepare($sql_imagem);

                $tipos_permitidos = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/svg+xml" => "svg"
                ];

                $finfo = new finfo(FILEINFO_MIME_TYPE);

                foreach ($_FILES["imagens"]["tmp_name"] as $i => $tmp) {

                    if ($_FILES["imagens"]["error"][$i] === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }

                    if ($_FILES["imagens"]["error"][$i] !== UPLOAD_ERR_OK) {
                        throw new Exception("Erro ao enviar uma imagem.");
                    }

                    $mime = $finfo->file($tmp);

                    if (!isset($tipos_permitidos[$mime])) {
                        throw new Exception("Formato de imagem inválido.");
                    }

                    $extensao = $tipos_permitidos[$mime];

                    $nome_imagem = bin2hex(random_bytes(16)) . "." . $extensao;

                    $caminho = $pasta . $nome_imagem;

                    if (!move_uploaded_file($tmp, $caminho)) {
                        throw new Exception("Não foi possível salvar a imagem.");
                    }

                    $imagens_salvas[] = $caminho;

                    $stmt_imagem->bind_param(
                        "is",
                        $id_produto,
                        $caminho
                    );

                    $stmt_imagem->execute();
                }

                $stmt_imagem->close();
            }

            // CONFIRMAR CADASTRO
            $conn->commit();

            header("Location: produtos.php?cadastro=sucesso");
            exit;
        } catch (Throwable $e) {

            // DESFAZER CADASTRO EM CASO DE ERRO
            $conn->rollback();

            // EXCLUIR IMAGENS QUE JÁ FORAM ENVIADAS
            foreach ($imagens_salvas as $imagem) {
                if (file_exists($imagem)) {
                    unlink($imagem);
                }
            }

            $mensagem_erro = "Erro ao cadastrar produto: " . $e->getMessage();
        }
    }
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
    <title>Editar produto</title>

    <!-- CSS do  e cabeçalho já existentes -->
    <link rel="stylesheet" href="./css/menu-lateral.css">
    <link rel="stylesheet" href="./css/header.css">

    <!-- CSS da página -->
    <link rel="stylesheet" href="./css/adicionar-produtos.css">
    <link rel="shortcut icon" href="./image/icon.png" type="image/x-icon">
</head>

<body>

    <?php include 'view/menu-lateral.php'; ?>

    <?php include 'view/header-adm.php'; ?>

    <main class="pagina-editar">

        <div class="container-editar">

            <!-- TÍTULO -->
            <div class="titulo-editar">
                <h1>Editar produto</h1>
                <img src="./image/bolsa-produtos.png" alt="Produtos">
            </div>

            <form action="" method="POST" enctype="multipart/form-data">

                <div class="conteudo-editar">

                    <!-- COLUNA ESQUERDA -->
                    <div class="coluna-esquerda">

                        <!-- ÁREA DE IMAGEM -->
                        <label for="imagens" class="area-imagem">

                            <input
                                type="file"
                                name="imagens[]"
                                id="imagens"
                                accept=".jpeg,.jpg,.png,.svg"
                                multiple>

                            <svg viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="1.7"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 4h-4l-1.5 2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-3.5L14 4Z" />
                                <circle cx="12" cy="13" r="4" />
                            </svg>

                            <span class="texto-imagem">
                                Arraste as imagens aqui ou<br>
                                clique para selecionar
                            </span>

                            <span class="formato-imagem">
                                Formato: JPEG, PNG ou SVG
                            </span>

                        </label>

                        <!-- DESCRIÇÃO -->
                        <div class="campo-descricao">

                            <label for="descricao">Descrição</label>

                            <textarea
                                name="descricao"
                                id="descricao"
                                placeholder="Descreva o produto..."></textarea>

                        </div>

                    </div>

                    <!-- COLUNA DIREITA -->
                    <div class="coluna-direita">

                        <div class="campo">
                            <label for="nome">Nome do produto</label>
                            <input type="text" name="nome" id="nome">
                        </div>

                        <div class="campo">
                            <label for="categoria">Categoria do produto</label>

                            <select name="categoria" id="categoria">
                                <option value=""></option>
                                <option value="1">Blazer</option>
                                <option value="2">Calça</option>
                                <option value="3">Terno</option>
                                <option value="4">Blusa</option>
                            </select>
                        </div>

                        <div class="campo">
                            <label for="genero">Gênero do produto</label>

                            <select name="genero" id="genero">
                                <option value=""></option>
                                <option value="1">Masculino</option>
                                <option value="2">Feminino</option>
                                <option value="3">Unisex</option>
                            </select>
                        </div>

                        <div class="campo">
                            <label for="tamanho">Tamanho do produto</label>

                            <select name="tamanho" id="tamanho">
                                <option value=""></option>
                                <option value="1">P</option>
                                <option value="2">M</option>
                                <option value="3">G</option>
                                <option value="4">GG</option>
                            </select>
                        </div>

                        <!-- PREÇO E ESTOQUE -->
                        <div class="campos-duplos">

                            <div class="campo">
                                <label for="preco">Preço</label>
                                <input type="number" name="preco"
                                    id="preco" step="0.01">
                            </div>

                            <div class="campo">
                                <label for="estoque">Estoque</label>
                                <input type="number" name="estoque"
                                    id="estoque">
                            </div>

                        </div>

                        <!-- STATUS -->
                        <div class="campo-status">

                            <span>Status:</span>

                            <div class="opcoes-status">

                                <label>
                                    <input type="radio" name="status"
                                        value="Ativo">
                                    Ativo
                                </label>

                                <label>
                                    <input type="radio" name="status"
                                        value="Inativo">
                                    Inativo
                                </label>

                            </div>

                        </div>

                        <!-- BOTÕES -->
                        <div class="botoes-editar">

                            <a href="produtos.php" class="btn-cancelar">
                                Cancelar
                            </a>

                            <button type="submit" class="btn-salvar">
                                Salvar produto
                            </button>

                        </div>

                    </div>

                </div>

            </form>

            <?php if ($mensagem_erro): ?>
                <p><?= $mensagem_erro ?></p>
            <?php endif; ?>

        </div>

    </main>

</body>

</html>