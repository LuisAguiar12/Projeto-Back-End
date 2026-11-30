# Projeto-Back-End

## Carrinho

O carrinho de visitante é persistido no MySQL e associado a uma chave aleatória da sessão do navegador. Depois de importar as tabelas principais do banco Lewis, aplique `data/migration_carrinho.sql` para criar `carrinhos_visitantes`. Os itens usam os produtos, tamanhos e estoques existentes no banco.

## Checkout e pedidos

A finaliza??o de compra usa `data/migration_pedidos.sql` para criar as tabelas `pedidos_visitantes` e `itens_pedido_visitante`. Importe esse arquivo ap?s a migra??o do carrinho. O checkout registra os dados de entrega e a forma de pagamento escolhida, valida e baixa o estoque em uma transa??o e preserva o pedido no banco. A loja ainda est? em modo de demonstra??o: sem gateway, nenhuma cobran?a real ? processada; cart?o n?o ? coletado nem armazenado.
