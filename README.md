# Projeto-Back-End

## Carrinho

O carrinho de visitante é persistido no MySQL e associado a uma chave aleatória da sessão do navegador. Depois de importar as tabelas principais do banco Lewis, aplique `data/migration_carrinho.sql` para criar `carrinhos_visitantes`. Os itens usam os produtos, tamanhos e estoques existentes no banco.

## Checkout e pedidos

A finaliza??o de compra usa `data/migration_pedidos.sql` para criar as tabelas `pedidos_visitantes` e `itens_pedido_visitante`. Importe esse arquivo ap?s a migra??o do carrinho. O checkout registra os dados de entrega e a forma de pagamento escolhida, valida e baixa o estoque em uma transa??o e preserva o pedido no banco. A loja ainda est? em modo de demonstra??o: sem gateway, nenhuma cobran?a real ? processada; cart?o n?o ? coletado nem armazenado.

## Pagamento Pix demonstrativo

Depois das migrações do carrinho e dos pedidos, execute `data/migration_pagamento_pix.sql` uma única vez para adicionar prazo, estado de finalização e proteção contra pedidos repetidos. O prazo inicial é de 20 minutos e fica salvo no pedido. O QR estático original em `image/qrcode.png` não contém valor; confira o total do pedido separadamente.

O botão “Já Paguei” e o término do prazo finalizam o pedido como `pago` apenas para a simulação acadêmica. A expiração é processada com a página aberta ou no próximo acesso ao pedido; esta aplicação não configura um scheduler para processamento em segundo plano. Essa finalização não confirma o recebimento bancário de um Pix.
