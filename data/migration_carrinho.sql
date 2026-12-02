CREATE TABLE IF NOT EXISTS carrinhos_visitantes (
    id_carrinho INT NOT NULL AUTO_INCREMENT,
    chave_sessao CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    id_produto INT NOT NULL,
    id_tamanho INT NOT NULL,
    quantidade INT UNSIGNED NOT NULL DEFAULT 1,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_carrinho),
    UNIQUE KEY uq_carrinho_sessao_produto_tamanho (chave_sessao, id_produto, id_tamanho),
    KEY idx_carrinho_produto (id_produto),
    KEY idx_carrinho_tamanho (id_tamanho),
    CONSTRAINT fk_carrinho_visitante_produto FOREIGN KEY (id_produto)
        REFERENCES produtos (id_produto) ON DELETE CASCADE,
    CONSTRAINT fk_carrinho_visitante_tamanho FOREIGN KEY (id_tamanho)
        REFERENCES tamanhos (id_tamanho)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

