<?php

function iniciarSessaoAutenticacao()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function clienteEstaAutenticado()
{
    iniciarSessaoAutenticacao();

    return filter_var($_SESSION["id_cliente"] ?? null, FILTER_VALIDATE_INT) !== false
        && (int) $_SESSION["id_cliente"] > 0
        && ($_SESSION["tipo_usuario"] ?? "") === "Cliente";
}

function sanitizarDestinoAposLogin($destino)
{
    if (!is_string($destino)) {
        return "conta.php";
    }

    if (in_array($destino, ["conta.php", "carrinho.php", "pagamento.php"], true)) {
        return $destino;
    }

    if (preg_match('/^(?:pagamento|pedido-sucesso)\.php\?pedido=([1-9][0-9]*)$/D', $destino)) {
        return $destino;
    }

    return "conta.php";
}

function exigirCliente($destinoAposLogin = "conta.php")
{
    iniciarSessaoAutenticacao();

    if (clienteEstaAutenticado()) {
        return;
    }

    if (($_SESSION["tipo_usuario"] ?? "") === "Administrador") {
        header("Location: ./home-adm.php");
        exit;
    }

    $destino = sanitizarDestinoAposLogin($destinoAposLogin);
    header("Location: ./login.php?retorno=" . rawurlencode($destino));
    exit;
}
