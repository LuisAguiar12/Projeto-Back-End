<?php

function exigirAdministrador()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (!isset($_SESSION["id_cliente"])) {
        header("Location: login.php");
        exit;
    }

    if (($_SESSION["tipo_usuario"] ?? "") !== "Administrador") {
        header("Location: home-adm.php");
        exit;
    }
}
