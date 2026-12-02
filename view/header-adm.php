<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$pesquisaAdmin = $_GET["pesquisa"] ?? "";
if (!is_string($pesquisaAdmin)) {
    $pesquisaAdmin = "";
}
?>

<div class="info-adm">
    <form class="admin-busca" action="/produtos.php" method="get" role="search">
        <label class="visualmente-oculto" for="busca-admin">Buscar produtos</label>
        <input id="busca-admin" type="search" name="pesquisa" value="<?= htmlspecialchars($pesquisaAdmin, ENT_QUOTES, "UTF-8") ?>" placeholder="Buscar produtos">
        <button type="submit">Buscar</button>
    </form>

    <div class="info">
        <img src="/image/admin.png" alt="Foto do administrador">
        <div class="nomes">
            <a href="editar-perfil.php"><?= htmlspecialchars($_SESSION["nome"] ?? "Administrador", ENT_QUOTES, "UTF-8") ?></a>
            <a href="editar-perfil.php"><?= htmlspecialchars($_SESSION["tipo_usuario"] ?? "Administrador", ENT_QUOTES, "UTF-8") ?></a>
        </div>
    </div>
</div>
