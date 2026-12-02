ALTER TABLE pedidos_visitantes
    MODIFY endereco_entrega VARCHAR(255) NULL,
    MODIFY cidade VARCHAR(120) NULL,
    MODIFY cep VARCHAR(12) NULL,
    MODIFY status_pagamento ENUM('aguardando', 'confirmado', 'cancelado', 'pago') NOT NULL DEFAULT 'aguardando',
    ADD COLUMN expira_em DATETIME NULL AFTER total,
    ADD COLUMN pago_em DATETIME NULL AFTER expira_em,
    ADD COLUMN token_checkout CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL AFTER pago_em,
    ADD UNIQUE KEY uq_pedidos_visitantes_token_checkout (token_checkout);

UPDATE pedidos_visitantes
SET expira_em = DATE_ADD(criado_em, INTERVAL 20 MINUTE)
WHERE status_pagamento = 'aguardando' AND expira_em IS NULL;

UPDATE pedidos_visitantes
SET pago_em = criado_em
WHERE status_pagamento = 'confirmado' AND pago_em IS NULL;
