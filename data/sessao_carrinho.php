<?php
require_once __DIR__ . "/conexao.php";

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["chave_carrinho"]) || !is_string($_SESSION["chave_carrinho"])) {
    $_SESSION["chave_carrinho"] = bin2hex(random_bytes(32));
}
if (!isset($_SESSION["token_carrinho"]) || !is_string($_SESSION["token_carrinho"])) {
    $_SESSION["token_carrinho"] = bin2hex(random_bytes(32));
}

$chaveCarrinho = $_SESSION["chave_carrinho"];
$tokenCarrinho = $_SESSION["token_carrinho"];
$quantidadeCarrinho = 0;

$stmtQuantidadeCarrinho = $conn->prepare("SELECT COALESCE(SUM(quantidade), 0) FROM carrinhos_visitantes WHERE chave_sessao = ?");
$stmtQuantidadeCarrinho->bind_param("s", $chaveCarrinho);
$stmtQuantidadeCarrinho->execute();
$stmtQuantidadeCarrinho->bind_result($quantidadeCarrinho);
$stmtQuantidadeCarrinho->fetch();
$stmtQuantidadeCarrinho->close();
$quantidadeCarrinho = (int) $quantidadeCarrinho;
