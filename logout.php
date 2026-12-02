<?php
require_once __DIR__ . "/data/auth.php";
exigirCliente("conta.php");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ./conta.php");
    exit;
}

$tokenEnviado = $_POST["token_conta"] ?? "";
if (!is_string($tokenEnviado) || !is_string($_SESSION["token_conta"] ?? null) || !hash_equals($_SESSION["token_conta"], $tokenEnviado)) {
    http_response_code(403);
    exit("Não foi possível confirmar o encerramento da sessão. Volte à sua conta e tente novamente.");
}

$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $parametrosCookie = session_get_cookie_params();
    setcookie(session_name(), "", [
        "expires" => time() - 42000,
        "path" => $parametrosCookie["path"],
        "domain" => $parametrosCookie["domain"],
        "secure" => $parametrosCookie["secure"],
        "httponly" => $parametrosCookie["httponly"],
        "samesite" => $parametrosCookie["samesite"] ?? "Lax",
    ]);
}

session_destroy();
header("Location: ./login.php");
exit;
