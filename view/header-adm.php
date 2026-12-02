
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="./css/header-adm.css">
</head>
<body>

    <div class="info-adm">

        <header>
            <input type="search" placeholder="Buscar Produtos">
        </header>

        <div class="info">

            <img src="/image/admin.png" alt="Foto do administrador">

            <div class="nomes">

                <a href="editar-perfil.php">
                    <?= htmlspecialchars($_SESSION["nome"] ?? "Administrador") ?>
                </a>

                <a href="editar-perfil.php">
                    <?= htmlspecialchars($_SESSION["tipo_usuario"] ?? "Administrador") ?>
                </a>

            </div>

        </div>

    </div>

</body>
</html>
