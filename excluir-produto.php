
<?php
require_once __DIR__ . "/data/admin_auth.php";
exigirAdministrador();
require __DIR__ . "/data/conexao.php";

$tokenEnviado = $_POST["token_admin"] ?? "";
$tokenSessao = $_SESSION["token_admin"] ?? "";
if ($_SERVER["REQUEST_METHOD"] !== "POST" || !is_string($tokenSessao) || !is_string($tokenEnviado) || !hash_equals($tokenSessao, $tokenEnviado)) {
    header("Location: produtos.php?erro=acao_invalida", true, 303);
    exit;
}

$id = filter_var($_POST["id"] ?? null, FILTER_VALIDATE_INT);

if ($id === false || $id <= 0) {
    header("Location: produtos.php?erro=id_invalido");
    exit;
}

try {
    $conn->begin_transaction();

    // Excluir imagens do produto
    $sql_imagens = "DELETE FROM produtos_imagens WHERE id_produto = ?";
    $stmt = $conn->prepare($sql_imagens);
    $stmt->bind_param("i", $id);
    $stmt->execute();

    // Excluir estoque do produto
    $sql_estoque = "DELETE FROM estoque WHERE id_produto = ?";
    $stmt = $conn->prepare($sql_estoque);
    $stmt->bind_param("i", $id);
    $stmt->execute();

    // Excluir o produto
    $sql_produto = "DELETE FROM produtos WHERE id_produto = ?";
    $stmt = $conn->prepare($sql_produto);
    $stmt->bind_param("i", $id);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        throw new Exception("Produto não encontrado.");
    }

    $conn->commit();

    header("Location: produtos.php?sucesso=excluido");
    exit;

} catch (Throwable $e) {
    $conn->rollback();
    error_log("Falha ao excluir produto: " . $e->getMessage());

    header("Location: produtos.php?erro=excluir");
    exit;
}
