
<?php

require "./data/conexao.php";

$id = (int) ($_GET["id"] ?? 0);

if ($id <= 0) {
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

} catch (Exception $e) {
    $conn->rollback();

    header("Location: produtos.php?erro=excluir");
    exit;
}
