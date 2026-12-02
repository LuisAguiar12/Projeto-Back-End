<?php
require_once __DIR__ . "/data/auth.php";
exigirCliente("conta.php");
require_once __DIR__ . "/data/conexao.php";

$idCliente = (int) $_SESSION["id_cliente"];
$mensagemErro = "";
$mensagemSucesso = is_string($_SESSION["mensagem_conta"] ?? null) ? $_SESSION["mensagem_conta"] : "";
unset($_SESSION["mensagem_conta"]);

if (!isset($_SESSION["token_conta"]) || !is_string($_SESSION["token_conta"])) {
    $_SESSION["token_conta"] = bin2hex(random_bytes(32));
}
$tokenConta = $_SESSION["token_conta"];

$stmtCliente = $conn->prepare("SELECT nome, email FROM clientes WHERE id_cliente = ? AND `tipo_usuário` = 'Cliente' LIMIT 1");
$stmtCliente->bind_param("i", $idCliente);
$stmtCliente->execute();
$cliente = $stmtCliente->get_result()->fetch_assoc();
$stmtCliente->close();

if (!$cliente) {
    http_response_code(404);
    exit("Não foi possível localizar esta conta.");
}

$nome = $cliente["nome"];
$email = $cliente["email"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tokenEnviado = $_POST["token_conta"] ?? "";
    if (!is_string($tokenEnviado) || !hash_equals($tokenConta, $tokenEnviado)) {
        http_response_code(403);
        $mensagemErro = "Sua sessão expirou. Atualize a página e tente novamente.";
    } else {
        $nomeEnviado = $_POST["nome"] ?? "";
        $emailEnviado = $_POST["email"] ?? "";
        $nome = is_string($nomeEnviado) ? trim($nomeEnviado) : "";
        $email = is_string($emailEnviado) ? trim($emailEnviado) : "";

        if ($nome === "" || mb_strlen($nome, "UTF-8") > 100) {
            $mensagemErro = "Informe um nome com até 100 caracteres.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            $mensagemErro = "Informe um e-mail válido com até 100 caracteres.";
        } else {
            try {
                $stmtAtualizar = $conn->prepare("UPDATE clientes SET nome = ?, email = ? WHERE id_cliente = ? AND `tipo_usuário` = 'Cliente'");
                $stmtAtualizar->bind_param("ssi", $nome, $email, $idCliente);
                $stmtAtualizar->execute();
                $stmtAtualizar->close();

                $_SESSION["nome"] = $nome;
                $_SESSION["email"] = $email;
                $_SESSION["mensagem_conta"] = "Seus dados foram atualizados.";
                header("Location: ./conta.php", true, 303);
                exit;
            } catch (mysqli_sql_exception $erro) {
                if ((int) $erro->getCode() === 1062) {
                    $mensagemErro = "Este e-mail já está cadastrado em outra conta.";
                } else {
                    error_log("Falha ao atualizar conta do cliente: " . $erro->getMessage());
                    http_response_code(500);
                    $mensagemErro = "Não foi possível atualizar seus dados agora. Tente novamente.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minha conta | LEWIS</title>
    <link rel="stylesheet" href="./css/header.css">
    <link rel="stylesheet" href="./css/footer.css">
    <link rel="stylesheet" href="./css/conta.css">
    <link rel="stylesheet" href="./css/motion.css">
</head>
<body>
    <?php require __DIR__ . "/view/header.php"; ?>
    <main class="conta-pagina">
        <header class="conta-cabecalho">
            <span>ÁREA DO CLIENTE</span>
            <h1>Minha conta</h1>
            <p>Consulte e atualize seus dados pessoais.</p>
        </header>

        <?php if ($mensagemSucesso !== ""): ?>
            <p class="conta-mensagem conta-mensagem-sucesso" role="status"><?= htmlspecialchars($mensagemSucesso, ENT_QUOTES, "UTF-8") ?></p>
        <?php endif; ?>
        <?php if ($mensagemErro !== ""): ?>
            <p class="conta-mensagem conta-mensagem-erro" role="alert"><?= htmlspecialchars($mensagemErro, ENT_QUOTES, "UTF-8") ?></p>
        <?php endif; ?>

        <section class="conta-cartao" aria-labelledby="conta-titulo">
            <div class="conta-identidade">
                <span class="conta-avatar" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr($nome, 0, 1, "UTF-8"), "UTF-8"), ENT_QUOTES, "UTF-8") ?></span>
                <div>
                    <span>Conta conectada</span>
                    <h2 id="conta-titulo"><?= htmlspecialchars($nome, ENT_QUOTES, "UTF-8") ?></h2>
                    <p><?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?></p>
                </div>
            </div>

            <form class="conta-formulario" method="post" action="./conta.php">
                <input type="hidden" name="token_conta" value="<?= htmlspecialchars($tokenConta, ENT_QUOTES, "UTF-8") ?>">
                <div class="conta-campo">
                    <label for="nome">Nome</label>
                    <input id="nome" name="nome" type="text" value="<?= htmlspecialchars($nome, ENT_QUOTES, "UTF-8") ?>" maxlength="100" autocomplete="name" required>
                </div>
                <div class="conta-campo">
                    <label for="email">E-mail</label>
                    <input id="email" name="email" type="email" value="<?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?>" maxlength="100" autocomplete="email" required>
                </div>
                <button class="conta-salvar" type="submit">Salvar alterações</button>
            </form>

            <form class="conta-sair-formulario" method="post" action="./logout.php">
                <input type="hidden" name="token_conta" value="<?= htmlspecialchars($tokenConta, ENT_QUOTES, "UTF-8") ?>">
                <button class="conta-sair" type="submit">Sair da conta</button>
            </form>
        </section>
    </main>
    <?php require __DIR__ . "/view/footer.php"; ?>
</body>
</html>
