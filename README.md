# Lewis

<p align="center">
  <strong>Uma experiência de compra moderna, elegante e intuitiva.</strong>
</p>

<p align="center">
  Projeto de desenvolvimento web de uma loja virtual, com foco em design premium, experiência do usuário e funcionalidades de comércio eletrônico.
</p>

---

## Sobre o projeto

O **Lewis** é um projeto de desenvolvimento web que busca oferecer uma experiência de navegação e compra moderna, combinando uma identidade visual sofisticada com uma interface intuitiva e responsiva.

O projeto contempla a apresentação de produtos, navegação pelo catálogo, gerenciamento do carrinho e um fluxo de finalização de compra com pagamento via Pix.

## Funcionalidades

- [x] Interface visual com identidade própria.
- [x] Layout responsivo.
- [ ] Navegação entre páginas e seções.
- [ ] Catálogo de produtos.
- [ ] Carrinho de compras.
- [ ] Formulário de identificação do comprador.
- [ ] Página de pagamento via Pix.
- [ ] Exibição de QR Code Pix.
- [ ] Temporizador para finalização do pedido.
- [ ] Simulação de conclusão da compra.
- [x] Área autenticada para consultar e atualizar os próprios dados da conta.
- [x] Login obrigatório para acessar o carrinho e o pagamento.

> **Observação:** os itens devem ser atualizados conforme a implementação real do projeto. A finalização por temporizador ou pelo botão "Já Paguei" representa uma simulação acadêmica, não uma confirmação bancária real.

## Tecnologias utilizadas

As tecnologias utilizadas neste projeto devem ser documentadas conforme a implementação atual.

- **Frontend:** [Preencher]
- **Backend:** [Preencher]
- **Banco de dados:** [Preencher]
- **Ferramentas:** [Preencher]

## Estrutura do projeto

A estrutura de diretórios será documentada conforme a organização atual do repositório.

```text
Lewis/
├── assets/
├── css/
├── js/
├── index.php
└── README.md
```

> A estrutura acima é ilustrativa. Atualize os nomes e diretórios para corresponder aos arquivos reais do projeto.

## Como executar o projeto

### Pré-requisitos

- Git instalado.
- Editor de código de sua preferência.
- Ambiente de execução compatível com as tecnologias utilizadas pelo projeto.

### Clonar o repositório

```bash
git clone URL_DO_REPOSITORIO
```

### Acessar a pasta

```bash
cd Lewis
```

### Executar

Configure o ambiente de execução conforme as tecnologias e dependências utilizadas no projeto.

Antes de usar o cadastro em uma instalação existente, execute uma vez a migração [data/migration_senha_hash.sql](data/migration_senha_hash.sql) no banco `lewis`. Ela amplia a coluna de senha para armazenar hashes; contas antigas continuam podendo entrar e terão a senha atualizada para hash após o login.

Para preparar os fluxos da loja em uma instalação existente, execute uma vez, nesta ordem, no banco `lewis`:

1. [data/migration_carrinho.sql](data/migration_carrinho.sql)
2. [data/migration_pedidos.sql](data/migration_pedidos.sql)
3. [data/migration_pagamento_pix.sql](data/migration_pagamento_pix.sql)
4. [data/migration_estoque_por_tamanho.sql](data/migration_estoque_por_tamanho.sql)

A migração de estoque consolida linhas repetidas por produto/tamanho mantendo uma quantidade existente, sem somá-las, cria quantidades zero para tamanhos ausentes e adiciona uma restrição única por variante. Execute cada migração somente uma vez.

## Pagamento via Pix

O projeto possui uma proposta de fluxo de pagamento utilizando QR Code Pix.

O fluxo planejado contempla:

1. Preenchimento dos dados do comprador.
2. Identificação do pedido e cálculo do valor total.
3. Exibição do QR Code Pix.
4. Temporizador regressivo.
5. Opção de finalização pelo botão "Já Paguei".
6. Redirecionamento para a página de conclusão.

**Importante:** a finalização implementada para fins de demonstração não comprova o recebimento de uma transferência Pix.

## Objetivos do projeto

- Desenvolver uma aplicação web organizada e funcional.
- Aplicar boas práticas de desenvolvimento.
- Trabalhar com interfaces responsivas.
- Aprimorar a experiência do usuário.
- Desenvolver funcionalidades de comércio eletrônico.
- Praticar integração entre frontend e backend.

## Desenvolvimento

Este projeto está em desenvolvimento e pode receber atualizações de interface, funcionalidades e estrutura conforme sua evolução.

## Autor

**Vitor Hugo Araujo de Souza**

**Matheus Henrique de Oliveira Chioda**

**Luis Aguiar**

**Ketalyn Vale**

Desenvolvimento de Sistemas - SENAI.

---

<p align="center">
  Desenvolvido com dedicação para o projeto Lewis.
</p>