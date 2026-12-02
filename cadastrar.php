<?php

session_start();

require_once __DIR__ . "/data/conexao.php";

$mensagem_erro = "";
$nome = "";
$email = "";
$telefone = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nomeEnviado = $_POST["nome"] ?? "";
    $emailEnviado = $_POST["email"] ?? "";
    $senhaEnviada = $_POST["senha"] ?? "";
    $telefoneEnviado = $_POST["telefone"] ?? "";

    $nome = is_string($nomeEnviado) ? trim($nomeEnviado) : "";
    $email = is_string($emailEnviado) ? trim($emailEnviado) : "";
    $senha = is_string($senhaEnviada) ? $senhaEnviada : "";
    $telefone = is_string($telefoneEnviado) ? trim($telefoneEnviado) : "";

    if ($nome === "" || mb_strlen($nome, "UTF-8") > 100) {
        $mensagem_erro = "Informe um nome com até 100 caracteres.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $mensagem_erro = "Informe um e-mail válido com até 100 caracteres.";
    } elseif (mb_strlen($senha, "UTF-8") < 8 || strlen($senha) > 72) {
        $mensagem_erro = "A senha deve ter pelo menos 8 caracteres e no máximo 72 bytes.";
    } elseif ($telefone === "" || mb_strlen($telefone, "UTF-8") > 20) {
        $mensagem_erro = "Informe um telefone com até 20 caracteres.";
    } else {
        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
        $tipoUsuario = "Cliente";

        try {
            $stmt = $conn->prepare(
                "INSERT INTO clientes (nome, email, senha, telefone, `tipo_usuário`)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("sssss", $nome, $email, $senhaHash, $telefone, $tipoUsuario);
            $stmt->execute();
            $stmt->close();

            $_SESSION["mensagem_cadastro"] = "Conta criada com sucesso. Faça login para continuar.";
            header("Location: login.php");
            exit();
        } catch (mysqli_sql_exception $erro) {
            if ((int) $erro->getCode() === 1062) {
                $mensagem_erro = "Já existe uma conta cadastrada com esse e-mail.";
            } else {
                error_log("Falha ao cadastrar cliente: " . $erro->getMessage());
                http_response_code(500);
                $mensagem_erro = "Não foi possível criar a conta agora. Tente novamente.";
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
    <title>Cadastro | Lewis</title>
    <link rel="stylesheet" href="css/cadastrar.css">
    <link rel="shortcut icon" href="./image/icon.png" type="image/x-icon">
</head>

<body>
    <main class="container-login">
        <a href="home.php" aria-label="Voltar para o início">
            <img src="image/icon-back.png" alt="" class="back">
        </a>

        <section class="lado-esquerdo" aria-label="Lewis">
            <div class="logo">
                <img src="image/LogoLogin.png" alt="Lewis">
            </div>
        </section>

        <section class="lado-direito" aria-label="Criar conta">
            <form class="formulario" method="POST" action="cadastrar.php">
                <?php if ($mensagem_erro !== ""): ?>
                    <p class="feedback feedback-erro" role="alert">
                        <?= htmlspecialchars($mensagem_erro, ENT_QUOTES, "UTF-8") ?>
                    </p>
                <?php endif; ?>

                <div class="grupo-input">
                    <label for="nome">Nome</label>
                    <input
                        type="text"
                        id="nome"
                        name="nome"
                        value="<?= htmlspecialchars($nome, ENT_QUOTES, "UTF-8") ?>"
                        maxlength="100"
                        autocomplete="name"
                        placeholder="Seu nome"
                        required>
                </div>

                <div class="grupo-input">
                    <label for="email">E-mail</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?>"
                        maxlength="100"
                        autocomplete="email"
                        placeholder="SeuEmail@gmail.com"
                        required>
                </div>

                <div class="grupo-input">
                    <label for="senha">Senha</label>
                    <input
                        type="password"
                        id="senha"
                        name="senha"
                        minlength="8"
                        maxlength="72"
                        autocomplete="new-password"
                        placeholder="Mínimo de 8 caracteres"
                        required>
                </div>

                <div class="grupo-input">
                    <label for="telefone">Telefone</label>
                    <input
                        type="tel"
                        id="telefone"
                        name="telefone"
                        value="<?= htmlspecialchars($telefone, ENT_QUOTES, "UTF-8") ?>"
                        maxlength="20"
                        autocomplete="tel"
                        placeholder="(xx) xxxxx-xxxx"
                        required>
                </div>

                <button type="submit" class="btn-entrar">
                    Cadastrar-se
                </button>

                <div class="cadastro">
                    <p>
                        Já possui uma conta?
                        <a href="login.php">Login.</a>
                    </p>
                </div>
            </form>
        </section>
    </main>
</body>

</html>
