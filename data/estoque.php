<?php

function buscarTamanhosEstoque($conn)
{
    $resultado = $conn->query("SELECT id_tamanho, sigla FROM tamanhos ORDER BY id_tamanho");
    $tamanhos = $resultado->fetch_all(MYSQLI_ASSOC);

    if (!$tamanhos) {
        throw new RuntimeException("Nenhum tamanho está cadastrado.");
    }

    return $tamanhos;
}

function validarQuantidadesEstoque($valores, $tamanhos)
{
    if (!is_array($valores)) {
        throw new DomainException("Informe o estoque de cada tamanho.");
    }

    $quantidades = [];
    foreach ($tamanhos as $tamanho) {
        $idTamanho = (int) $tamanho["id_tamanho"];
        if (!array_key_exists($idTamanho, $valores) || !is_scalar($valores[$idTamanho])) {
            throw new DomainException("Informe o estoque de cada tamanho.");
        }

        $quantidade = filter_var($valores[$idTamanho], FILTER_VALIDATE_INT);
        if ($quantidade === false || $quantidade < 0) {
            throw new DomainException("As quantidades de estoque devem ser números inteiros não negativos.");
        }

        $quantidades[$idTamanho] = $quantidade;
    }

    return $quantidades;
}

function salvarQuantidadesEstoque($conn, $idProduto, $quantidades)
{
    $stmt = $conn->prepare(
        "INSERT INTO estoque (id_produto, id_tamanho, quantidade)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE quantidade = VALUES(quantidade)"
    );

    foreach ($quantidades as $idTamanho => $quantidade) {
        $idTamanho = (int) $idTamanho;
        $quantidade = (int) $quantidade;
        $stmt->bind_param("iii", $idProduto, $idTamanho, $quantidade);
        $stmt->execute();
    }

    $stmt->close();
}
