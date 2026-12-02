CREATE TEMPORARY TABLE estoque_linhas_a_manter AS
SELECT MIN(id_estoque) AS id_estoque
FROM estoque
GROUP BY id_produto, id_tamanho;

DELETE estoque
FROM estoque
LEFT JOIN estoque_linhas_a_manter
    ON estoque.id_estoque = estoque_linhas_a_manter.id_estoque
WHERE estoque_linhas_a_manter.id_estoque IS NULL;

DROP TEMPORARY TABLE estoque_linhas_a_manter;

INSERT INTO estoque (id_produto, id_tamanho, quantidade)
SELECT produtos.id_produto, tamanhos.id_tamanho, 0
FROM produtos
CROSS JOIN tamanhos
LEFT JOIN estoque
    ON estoque.id_produto = produtos.id_produto
    AND estoque.id_tamanho = tamanhos.id_tamanho
WHERE estoque.id_estoque IS NULL;

ALTER TABLE estoque
    ADD UNIQUE KEY uq_estoque_produto_tamanho (id_produto, id_tamanho);
