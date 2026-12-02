
<?php
require_once __DIR__ . "/data/admin_auth.php";
exigirAdministrador();
require __DIR__ . "/data/conexao.php";
require_once __DIR__ . "/data/estoque.php";

$id = (int) ($_GET["id"] ?? 0);
$mensagem_erro = "";
$imagens_salvas = [];
$tamanhosEstoque = buscarTamanhosEstoque($conn);
$valoresEstoqueFormulario = is_array($_POST["estoque"] ?? null) ? $_POST["estoque"] : [];

// BUSCAR PRODUTO
$sql = "SELECT * FROM produtos WHERE id_produto = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();

$produto = $stmt->get_result()->fetch_assoc();

if (!$produto) {
    die("Produto não encontrado!");
}

// BUSCAR ESTOQUE POR TAMANHO
$sql = "SELECT id_tamanho, quantidade FROM estoque WHERE id_produto = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();

$estoquePorTamanho = [];
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $linhaEstoque) {
    $estoquePorTamanho[(int) $linhaEstoque["id_tamanho"]] = (int) $linhaEstoque["quantidade"];
}

// BUSCAR IMAGENS
$sql = "SELECT url_imagem FROM produtos_imagens
        WHERE id_produto = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();

$imagens = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);


// ATUALIZAR PRODUTO
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nome = trim($_POST["nome"] ?? "");
    $descricao = trim($_POST["descricao"] ?? "");
    $categoria = (int) ($_POST["categoria"] ?? 0);
    $genero = (int) ($_POST["genero"] ?? 0);
    $preco = (float) ($_POST["preco"] ?? 0);
    $status = $_POST["status"] ?? "";
    $quantidadesEstoque = [];
    try {
        $quantidadesEstoque = validarQuantidadesEstoque($_POST["estoque"] ?? null, $tamanhosEstoque);
    } catch (DomainException $erroEstoque) {
        $mensagem_erro = $erroEstoque->getMessage();
    }

    if (
        $mensagem_erro !== "" ||
        $nome === "" ||
        $descricao === "" ||
        $categoria <= 0 ||
        $genero <= 0 ||
        $preco <= 0 ||
        !in_array($status, ["Ativo", "Inativo"], true)
    ) {
        if ($mensagem_erro === "") {
            $mensagem_erro = "Preencha todos os campos corretamente.";
        }

    } else {

        try {

            $conn->begin_transaction();

            // 1. ATUALIZAR PRODUTO
            $sql = "UPDATE produtos SET
                    nome = ?,
                    descricao = ?,
                    preco = ?,
                    id_categoria = ?,
                    id_genero = ?,
                    status = ?
                    WHERE id_produto = ?";

            $stmt = $conn->prepare($sql);

            $stmt->bind_param(
                "ssdiisi",
                $nome,
                $descricao,
                $preco,
                $categoria,
                $genero,
                $status,
                $id
            );

            $stmt->execute();


            // 2. ATUALIZAR ESTOQUE POR TAMANHO
            salvarQuantidadesEstoque($conn, $id, $quantidadesEstoque);


            // 3. ADICIONAR NOVAS IMAGENS
            $pasta = "./uploads/produtos/";

            if (!is_dir($pasta)) {
                mkdir($pasta, 0775, true);
            }

            if (isset($_FILES["imagens"])) {

                $tipos_permitidos = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/svg+xml" => "svg"
                ];

                $finfo = new finfo(FILEINFO_MIME_TYPE);

                $sql = "INSERT INTO produtos_imagens
                        (id_produto, url_imagem)
                        VALUES (?, ?)";

                $stmt = $conn->prepare($sql);

                foreach ($_FILES["imagens"]["tmp_name"] as $i => $tmp) {

                    if ($_FILES["imagens"]["error"][$i] === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }

                    if ($_FILES["imagens"]["error"][$i] !== UPLOAD_ERR_OK) {
                        throw new Exception("Erro ao enviar imagem.");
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

                    $stmt->bind_param("is", $id, $caminho);
                    $stmt->execute();
                }
            }

            $conn->commit();

            header("Location: produtos.php?edicao=sucesso");
            exit;

        } catch (Throwable $e) {

            $conn->rollback();

            foreach ($imagens_salvas as $imagem) {
                if (file_exists($imagem)) {
                    unlink($imagem);
                }
            }

            $mensagem_erro = "Erro ao atualizar produto: " . $e->getMessage();
        }
    }

    // Atualizar valores exibidos após o POST
    $produto["nome"] = $nome;
    $produto["descricao"] = $descricao;
    $produto["preco"] = $preco;
    $produto["id_categoria"] = $categoria;
    $produto["id_genero"] = $genero;
    $produto["status"] = $status;

    $estoquePorTamanho = $valoresEstoqueFormulario;
}

?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Editar produto</title>

    <link rel="stylesheet" href="./css/menu-lateral.css">
    <link rel="stylesheet" href="./css/header-adm.css">
    <link rel="stylesheet" href="./css/editar-produtos.css">

    <link rel="shortcut icon" href="./image/icon.png" type="image/x-icon">
</head>

<body>

    <?php include 'view/menu-lateral.php'; ?>
    <?php include 'view/header-adm.php'; ?>

    <main class="pagina-editar">

        <div class="container-editar">

            <div class="titulo-editar">
                <h1>Editar produto</h1>
                <img src="./image/bolsa-produtos.png" alt="Produtos">
            </div>

            <?php if ($mensagem_erro): ?>
                <p class="mensagem-erro">
                    <?= htmlspecialchars($mensagem_erro) ?>
                </p>
            <?php endif; ?>

            <form action="" method="POST" enctype="multipart/form-data">

                <div class="conteudo-editar">

                    <!-- COLUNA ESQUERDA -->
                    <div class="coluna-esquerda">

                        <!-- IMAGENS -->
                        <div class="area-imagens">

                            <div class="imagens-atuais">

                                <?php if (count($imagens) > 0): ?>

                                    <?php foreach ($imagens as $imagem): ?>

                                        <img
                                            src="<?= htmlspecialchars($imagem["url_imagem"]) ?>"
                                            alt="Imagem do produto">

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <p>Nenhuma imagem cadastrada.</p>

                                <?php endif; ?>

                            </div>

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
                                    Adicionar novas imagens
                                </span>

                                <span class="formato-imagem">
                                    JPEG, PNG ou SVG
                                </span>

                            </label>

                        </div>

                        <!-- DESCRIÇÃO -->
                        <div class="campo-descricao">

                            <label for="descricao">Descrição</label>

                            <textarea
                                name="descricao"
                                id="descricao"
                                placeholder="Descreva o produto..."
                                required><?= htmlspecialchars($produto["descricao"], ENT_QUOTES, "UTF-8") ?></textarea>

                        </div>

                    </div>


                    <!-- COLUNA DIREITA -->
                    <div class="coluna-direita">

                        <div class="campo">

                            <label for="nome">Nome do produto</label>

                            <input
                                type="text"
                                name="nome"
                                id="nome"
                                value="                                <?= htmlspecialchars($produto["nome"], ENT_QUOTES, "UTF-8") ?>"
                                required>

                        </div>


                        <div class="campo">

                            <label for="categoria">Categoria do produto</label>

                            <select name="categoria" id="categoria" required>

                                <option value="">Selecione</option>

                                <option value="1" <?= $produto["id_categoria"] == 1 ? "selected" : "" ?>>Blazer</option>

                                <option value="2" <?= $produto["id_categoria"] == 2 ? "selected" : "" ?>>Calça</option>

                                <option value="3" <?= $produto["id_categoria"] == 3 ? "selected" : "" ?>>Terno</option>

                                <option value="4" <?= $produto["id_categoria"] == 4 ? "selected" : "" ?>>Blusa</option>

                            </select>

                        </div>


                        <div class="campo">

                            <label for="genero">Gênero do produto</label>

                            <select name="genero" id="genero" required>

                                <option value="">Selecione</option>

                                <option value="1" <?= $produto["id_genero"] == 1 ? "selected" : "" ?>>Masculino</option>

                                <option value="2" <?= $produto["id_genero"] == 2 ? "selected" : "" ?>>Feminino</option>

                                <option value="3" <?= $produto["id_genero"] == 3 ? "selected" : "" ?>>Unisex</option>

                            </select>

                        </div>


                        <div class="campo">
                            <label for="preco">Preço</label>
                            <input
                                type="number"
                                name="preco"
                                id="preco"
                                step="0.01"
                                min="0.01"
                                value="<?= htmlspecialchars((string) $produto["preco"], ENT_QUOTES, "UTF-8") ?>"
                                required>
                        </div>

                        <div class="campo campo-estoque-variantes">
                            <span>Estoque por tamanho</span>
                            <div class="estoque-variantes">
                                <?php foreach ($tamanhosEstoque as $tamanho): ?>
                                    <?php
                                    $idTamanho = (int) $tamanho["id_tamanho"];
                                    $valorEstoque = $valoresEstoqueFormulario[$idTamanho] ?? ($estoquePorTamanho[$idTamanho] ?? 0);
                                    if (!is_scalar($valorEstoque)) $valorEstoque = 0;
                                    ?>
                                    <label for="estoque-<?= $idTamanho ?>">
                                        <?= htmlspecialchars($tamanho["sigla"], ENT_QUOTES, "UTF-8") ?>
                                        <input
                                            type="number"
                                            name="estoque[<?= $idTamanho ?>]"
                                            id="estoque-<?= $idTamanho ?>"
                                            min="0"
                                            step="1"
                                            value="<?= htmlspecialchars((string) $valorEstoque, ENT_QUOTES, "UTF-8") ?>"
                                            required>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>


                        <!-- STATUS -->
                        <div class="campo-status">

                            <span>Status:</span>

                            <div class="opcoes-status">

                                <label>

                                    <input
                                        type="radio"
                                        name="status"
                                        value="Ativo"
                                        <?= $produto["status"] === "Ativo" ? "checked" : "" ?>>

                                    Ativo

                                </label>

                                <label>

                                    <input
                                        type="radio"
                                        name="status"
                                        value="Inativo"
                                        <?= $produto["status"] === "Inativo" ? "checked" : "" ?>>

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
                                Salvar alterações
                            </button>

                        </div>

                    </div>

                </div>

            </form>

        </div>

    </main>

</body>
</html>
