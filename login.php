<?php

session_start();

require_once "./data/conexao.php";

$mensagem_erro = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"]);
    $senha = trim($_POST["senha"]);

    // Busca o cliente pelo e-mail e senha
    $sql = "SELECT * FROM clientes WHERE email = ? AND senha = ?";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param("ss", $email, $senha);

    $stmt->execute();

    $resultado = $stmt->get_result();

    if ($resultado->num_rows > 0) {

    $cliente = $resultado->fetch_assoc();

    session_regenerate_id(true);

    $_SESSION["id_cliente"] = $cliente["id_cliente"];
    $_SESSION["nome"] = $cliente["nome"];
    $_SESSION["email"] = $cliente["email"];
    $_SESSION["tipo_usuario"] = $cliente["tipo_usuário"];

    // Verifica o tipo de usuário
    if ($cliente["tipo_usuário"] === "Administrador") {

        header("Location: home-adm.php");
        exit();

    } else {

        header("Location: home.php");
        exit();

    }

} else {

    $mensagem_erro = "E-mail ou senha incorretos!";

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
<?php if (!empty($mensagem_erro)): ?>
    <p class="erro">
        <?= htmlspecialchars($mensagem_erro) ?>
    </p>
<?php endif; ?>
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

                <!-- CAMPO EMAIL -->
                <div class="grupo-input">
                    <label for="email">E-mail</label>

                    <input type="email" id="email" name="email" placeholder="SeuEmail@gmail.com">
                </div>

                <!-- CAMPO SENHA -->
                <div class="grupo-input">
                    <label for="senha">Senha</label>

                    <input type="password" id="senha" name="senha" placeholder="Sua senha">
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