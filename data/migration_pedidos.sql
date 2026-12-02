CREATE TABLE IF NOT EXISTS pedidos_visitantes (
    id_pedido BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    chave_sessao CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    nome_cliente VARCHAR(120) NOT NULL,
    email_cliente VARCHAR(190) NOT NULL,
    endereco_entrega VARCHAR(255) NULL,
    cidade VARCHAR(120) NULL,
    cep VARCHAR(12) NULL,
    forma_pagamento ENUM('pix') NOT NULL,
    status_pagamento ENUM('aguardando', 'confirmado', 'cancelado') NOT NULL DEFAULT 'aguardando',
    total DECIMAL(10,2) NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_pedido),
    KEY idx_pedidos_visitantes_sessao (chave_sessao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS itens_pedido_visitante (
    id_item_pedido BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pedido BIGINT UNSIGNED NOT NULL,
    id_produto INT NOT NULL,
    id_tamanho INT NOT NULL,
    nome_produto VARCHAR(180) NOT NULL,
    tamanho VARCHAR(16) NOT NULL,
    preco_unitario DECIMAL(10,2) NOT NULL,
    quantidade INT UNSIGNED NOT NULL,
    PRIMARY KEY (id_item_pedido),
    KEY idx_itens_pedido_visitante_pedido (id_pedido),
    CONSTRAINT fk_itens_pedido_visitante_pedido FOREIGN KEY (id_pedido)
        REFERENCES pedidos_visitantes (id_pedido) ON DELETE CASCADE,
    CONSTRAINT fk_itens_pedido_visitante_produto FOREIGN KEY (id_produto)
        REFERENCES produtos (id_produto),
    CONSTRAINT fk_itens_pedido_visitante_tamanho FOREIGN KEY (id_tamanho)
        REFERENCES tamanhos (id_tamanho)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE pedidos_visitantes MODIFY forma_pagamento ENUM('retirada','pix') NOT NULL;
UPDATE pedidos_visitantes SET forma_pagamento = 'pix';
ALTER TABLE pedidos_visitantes MODIFY endereco_entrega VARCHAR(255) NULL, MODIFY cidade VARCHAR(120) NULL, MODIFY cep VARCHAR(12) NULL, MODIFY forma_pagamento ENUM('pix') NOT NULL;
