<?php

require_once __DIR__ . "/data/auth.php";
iniciarSessaoAutenticacao();

require_once "./data/conexao.php";

$retornoLogin = sanitizarDestinoAposLogin($_POST["retorno"] ?? $_GET["retorno"] ?? "home.php");
$mensagem_erro = "";
$mensagem_sucesso = is_string($_SESSION["mensagem_cadastro"] ?? null)
    ? $_SESSION["mensagem_cadastro"]
    : "";
unset($_SESSION["mensagem_cadastro"]);

if (clienteEstaAutenticado()) {
    header("Location: ./" . $retornoLogin);
    exit();
}

if (($_SESSION["tipo_usuario"] ?? "") === "Administrador") {
    header("Location: ./home-adm.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $emailEnviado = $_POST["email"] ?? "";
    $senhaEnviada = $_POST["senha"] ?? "";
    $email = is_string($emailEnviado) ? trim($emailEnviado) : "";
    $senha = is_string($senhaEnviada) ? $senhaEnviada : "";

    if ($email === "" || $senha === "") {
        $mensagem_erro = "Informe seu e-mail e sua senha.";
    } else {
        try {
            $stmt = $conn->prepare("SELECT * FROM clientes WHERE email = ? LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $cliente = $resultado->fetch_assoc();
            $stmt->close();

            $senhaValida = false;
            $senhaJaHash = false;

            if ($cliente) {
                $senhaArmazenada = (string) $cliente["senha"];
                $senhaJaHash = password_get_info($senhaArmazenada)["algo"] !== null;
                $senhaValida = $senhaJaHash
                    ? password_verify($senha, $senhaArmazenada)
                    : hash_equals($senhaArmazenada, $senha);
            }

            if (!$senhaValida) {
                $mensagem_erro = "E-mail ou senha incorretos!";
            } elseif (!in_array($cliente["tipo_usuário"], ["Cliente", "Administrador"], true)) {
                $mensagem_erro = "Esta conta não pode acessar a loja.";
            } else {
                if (!$senhaJaHash || password_needs_rehash($senhaArmazenada, PASSWORD_DEFAULT)) {
                    $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
                    $idCliente = (int) $cliente["id_cliente"];

                    try {
                        $stmtHash = $conn->prepare("UPDATE clientes SET senha = ? WHERE id_cliente = ?");
                        $stmtHash->bind_param("si", $senhaHash, $idCliente);
                        $stmtHash->execute();
                        $stmtHash->close();
                    } catch (mysqli_sql_exception $erroHash) {
                        error_log("Falha ao atualizar hash de senha: " . $erroHash->getMessage());
                    }
                }

                session_regenerate_id(true);

                unset($_SESSION["id_cliente"], $_SESSION["nome"], $_SESSION["email"], $_SESSION["tipo_usuario"]);
                $_SESSION["id_cliente"] = $cliente["id_cliente"];
                $_SESSION["nome"] = $cliente["nome"];
                $_SESSION["email"] = $cliente["email"];
                $_SESSION["tipo_usuario"] = $cliente["tipo_usuário"];

                if ($cliente["tipo_usuário"] === "Administrador") {
                    header("Location: home-adm.php");
                    exit();
                }

                header("Location: ./" . $retornoLogin);
                exit();
            }
        } catch (mysqli_sql_exception $erro) {
            error_log("Falha ao autenticar cliente: " . $erro->getMessage());
            http_response_code(500);
            $mensagem_erro = "Não foi possível fazer login agora. Tente novamente.";
        }
    }
}
?>



<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login</title>

    <link rel="stylesheet" href="css/login.css">
    <link rel="shortcut icon" href="./image/icon.png" type="image/x-icon">
</head>

<body>
    <main class="container-login">
        <a href="home.php"><img src="image/icon-back.png" alt="" class="back"></a>

        <!-- LADO ESQUERDO -->
        <section class="lado-esquerdo">
            <div class="logo">
                <img src="image/LogoLogin.png" alt="">
            </div>
        </section>


        <!-- LADO DIREITO -->
        <section class="lado-direito">


            <form class="formulario" method="POST" action="login.php">
                <input type="hidden" name="retorno" value="<?= htmlspecialchars($retornoLogin, ENT_QUOTES, "UTF-8") ?>">
                <?php if ($mensagem_sucesso !== ""): ?>
                    <p class="feedback feedback-sucesso" role="status">
                        <?= htmlspecialchars($mensagem_sucesso, ENT_QUOTES, "UTF-8") ?>
                    </p>
                <?php endif; ?>
                <?php if ($mensagem_erro !== ""): ?>
                    <p class="feedback feedback-erro" role="alert">
                        <?= htmlspecialchars($mensagem_erro, ENT_QUOTES, "UTF-8") ?>
                    </p>
                <?php endif; ?>

                <!-- CAMPO EMAIL -->
                <div class="grupo-input">
                    <label for="email">E-mail</label>

                    <input type="email" id="email" name="email" placeholder="SeuEmail@gmail.com" autocomplete="email" required>
                </div>

                <!-- CAMPO SENHA -->
                <div class="grupo-input">
                    <label for="senha">Senha</label>

                    <input type="password" id="senha" name="senha" placeholder="Sua senha" autocomplete="current-password" required>
                </div>

                <!-- ESQUECEU A SENHA -->
                <div class="esqueceu-senha">
                    <a href="#">Esqueceu sua senha?</a>
                </div>

                <!-- BOTÃO ENTRAR -->
                <button type="submit" class="btn-entrar">
                    Entrar
                </button>

                <!-- CADASTRO -->
                <div class="cadastro">
                    <p>
                        Não possui uma conta?
                        <a href="cadastrar.php">Cadastrar-se.</a>
                    </p>
                </div>

            </form>


        </section>

    </main>

</body>

</html>