<?php

session_start();

require "./data/conexao.php";

if (!isset($_SESSION["id_cliente"])) {
    header("Location: login.php");
    exit();
}

// Verifica se é administrador
if ($_SESSION["tipo_usuario"] !== "Administrador") {
    header("Location: home-adm.php");
    exit();
}

$id = $_SESSION["id_cliente"];
$mensagem = "";

// VERIFICA SE DEVE MOSTRAR O MODAL
$mostrarModal = !empty($_SESSION["sucesso_edicao"]);

unset($_SESSION["sucesso_edicao"]);

// Atualizar os dados quando clicar em Salvar
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nome = trim($_POST["nome"]);
    $email = trim($_POST["email"]);

    if (empty($nome) || empty($email)) {

        $mensagem = "Preencha todos os campos.";

    } else {

        $sql = "SELECT id_cliente FROM clientes
                WHERE email = ? AND id_cliente != ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $email, $id);
        $stmt->execute();

        $resultado = $stmt->get_result();

        if ($resultado->num_rows > 0) {

            $mensagem = "Esse email já está cadastrado.";
            $stmt->close();

        } else {

            $stmt->close();

            $sql = "UPDATE clientes
                    SET nome = ?, email = ?
                    WHERE id_cliente = ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $nome, $email, $id);

            if ($stmt->execute()) {

                $_SESSION["nome"] = $nome;
                $_SESSION["email"] = $email;

                $_SESSION["sucesso_edicao"] = true;

                header("Location: editar-perfil.php");
                exit();

            } else {

                $mensagem = "Erro ao atualizar os dados.";

            }

            $stmt->close();
        }
    }
}

// Busca os dados atuais
$sql = "SELECT nome, email FROM clientes WHERE id_cliente = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();

$resultado = $stmt->get_result();
$usuario = $resultado->fetch_assoc();

if (!$usuario) {
    die("Usuário não encontrado.");
}

$stmt->close();

?>


<?php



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
    <title>Editar Tela - ADM</title>
    <link rel="stylesheet" href="css/editar-perfil.css">
    <link rel="stylesheet" href="css/menu-lateral.css">
    <link rel="stylesheet" href="css/header-adm.css">
    <link rel="stylesheet" href="css/modal-editar.css">

</head>

<body>
    <?php include 'view/header-adm.php'; ?>
    <?php include 'view/menu-lateral.php'; ?>
    <div class="titulo">
        <span class="icone-usuario"><img src="./image/Editar-perfil.svg" alt="Editar Perfil"></span>
        <h1>Editar Perfil</h1>
    </div>
    <main class="container">

        <section class="foto-perfil">
            <h2>Foto de Perfil</h2>

            <div class="foto">
                <span><img src="./image/Vector.svg" alt=""></span>
                <label for="imagem" class="camera-pequena"><svg class="camera" aria-hidden="true" data-prefix="fal"
                        data-icon="camera" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"
                        class="svg-inline--fa fa-camera fa-w-16 fa-7x">
                        <path fill="currentColor"
                            d="M324.3 64c3.3 0 6.3 2.1 7.5 5.2l22.1 58.8H464c8.8 0 16 7.2 16 16v288c0 8.8-7.2 16-16 16H48c-8.8 0-16-7.2-16-16V144c0-8.8 7.2-16 16-16h110.2l20.1-53.6c2.3-6.2 8.3-10.4 15-10.4h131m0-32h-131c-20 0-37.9 12.4-44.9 31.1L136 96H48c-26.5 0-48 21.5-48 48v288c0 26.5 21.5 48 48 48h416c26.5 0 48-21.5 48-48V144c0-26.5-21.5-48-48-48h-88l-14.3-38c-5.8-15.7-20.7-26-37.4-26zM256 408c-66.2 0-120-53.8-120-120s53.8-120 120-120 120 53.8 120 120-53.8 120-120 120zm0-208c-48.5 0-88 39.5-88 88s39.5 88 88 88 88-39.5 88-88-39.5-88-88-88z"
                            class=""></path>
                    </svg></label>
            </div>

            <input type="file" id="imagem" hidden>

            <label for="imagem" class="botao-foto">
                <svg aria-hidden="true" data-prefix="fal" data-icon="camera" role="img"
                    xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"
                    class="svg-inline--fa fa-camera fa-w-16 fa-7x">
                    <path fill="currentColor"
                        d="M324.3 64c3.3 0 6.3 2.1 7.5 5.2l22.1 58.8H464c8.8 0 16 7.2 16 16v288c0 8.8-7.2 16-16 16H48c-8.8 0-16-7.2-16-16V144c0-8.8 7.2-16 16-16h110.2l20.1-53.6c2.3-6.2 8.3-10.4 15-10.4h131m0-32h-131c-20 0-37.9 12.4-44.9 31.1L136 96H48c-26.5 0-48 21.5-48 48v288c0 26.5 21.5 48 48 48h416c26.5 0 48-21.5 48-48V144c0-26.5-21.5-48-48-48h-88l-14.3-38c-5.8-15.7-20.7-26-37.4-26zM256 408c-66.2 0-120-53.8-120-120s53.8-120 120-120 120 53.8 120 120-53.8 120-120 120zm0-208c-48.5 0-88 39.5-88 88s39.5 88 88 88 88-39.5 88-88-39.5-88-88-88z"
                        class=""></path>
                </svg> Alterar Foto
            </label>
        </section>

        <section class="informacoes">
            <h2>Informações Pessoais</h2>

            <form method="POST">

                <div class="campos">

                    <div class="campo">
                        <label for="nome">Nome</label>
                        <input type="text" id="nome" name="nome" value="<?= htmlspecialchars($usuario["nome"]) ?>"
                            required>
                    </div>

                    <div class="campo">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($usuario["email"]) ?>"
                            required>
                    </div>

                    <div class="campo">
                        <label for="cargo">Cargo</label>
                        <input type="text" id="cargo" value="<?= htmlspecialchars($_SESSION["tipo_usuario"]) ?>"
                            disabled>
                    </div>

                </div>

                <?php if (!empty($mensagem)): ?>
                    <p><?= htmlspecialchars($mensagem) ?></p>
                <?php endif; ?>

                <div class="botoes">

                    <button type="button" class="cancelar" onclick="window.location.href='home-adm.php'">
                        Cancelar
                    </button>

                    <button type="submit" class="salvar">
                        Salvar Alteração
                    </button>

                </div>

            </form>
        </section>

    </main>
    <div class="modal-overlay" id="modalSucesso">

        <div class="modal">

            <div class="icone-sucesso">
                ✓
            </div>

            <h2>Alterações salvas!</h2>

            <p>Seus dados foram atualizados com sucesso.</p>

            <button onclick="fecharModal()">Fechar</button>

        </div>

    </div>
   <script>
   const mostrarModal = <?= json_encode($mostrarModal) ?>;

const modal = document.getElementById("modalSucesso");

if (mostrarModal) {
    modal.style.display = "flex";
}

function fecharModal() {
    modal.style.display = "none";
}

document.addEventListener("keydown", function(event) {
    if (event.key === "Escape") {
        fecharModal();
    }
});
</script>
</body>

</html>