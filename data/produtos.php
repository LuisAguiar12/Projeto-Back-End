<?php
require_once __DIR__ . "/conexao.php";

$sqlProdutos = "
    SELECT
        p.id_produto,
        p.nome,
        p.descricao,
        p.preco,
        p.id_genero,
        p.id_categoria,
        g.nome AS genero,
        c.nome AS categoria,
        (
            SELECT pi.url_imagem
            FROM produtos_imagens pi
            WHERE pi.id_produto = p.id_produto
            ORDER BY pi.id_produtos_imagem
            LIMIT 1
        ) AS imagem
    FROM produtos p
    INNER JOIN generos g ON g.id_genero = p.id_genero
    INNER JOIN categorias c ON c.id_categoria = p.id_categoria
    WHERE p.status = 'Ativo'
    ORDER BY p.id_produto
";

$resultadoProdutos = $conn->query($sqlProdutos);
$produtos = [];
while ($produto = $resultadoProdutos->fetch_assoc()) {
    $produto["id_produto"] = (int) $produto["id_produto"];
    $produto["id_genero"] = (int) $produto["id_genero"];
    $produto["id_categoria"] = (int) $produto["id_categoria"];
    $produtos[] = (object) $produto;
}
