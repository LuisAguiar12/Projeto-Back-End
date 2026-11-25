<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estoque- Tela ADM</title>
    <link rel="stylesheet" href="/css/menu-lateral.css">
    <link rel="stylesheet" href="/css/header-adm.css">
    <link rel="stylesheet" href="/css/estoque.css">
    <link rel="stylesheet" href="/css/modal-produto.css">
</head>
<body>
    <?php include 'view/header-adm.php';?>
    <?php include 'view/menu-lateral.php';?>
     <main>
        <div class="container">

            <div class="titulo">
                <h1>Estoque</h1>
                <img src="./image/Estoque-tela.svg" alt="" class="imagemTitulo">
            </div>

            <!-- ABAS -->


            <div class="filtros">

                <!-- FILTRO DE CATEGORIAS -->
                <div class="filtro-container">
                    <select name="categoria" id="categoria">
                        <option value="">Todos os Produtos</option>
                        <option value="blazer">Blazer</option>
                        <option value="calca">Calça</option>
                        <option value="terno">Terno</option>
                        <option value="blusa">Blusa</option>
                    </select>
                </div>

                <!-- FILTRO DE GÊNEROS -->
                <div class="filtro-container">
                    <select name="genero" id="genero">
                        <option value="">Todos os Tamanhos</option>
                        <option value="masculino">Masculino</option>
                        <option value="feminino">Feminino</option>
                        <option value="unisex">Unisex</option>
                    </select>
                </div>

                <!-- FILTRO DE STATUS -->
    

            </div>


            <!-- TABELA -->
            <div class="tabela-container">

                <table class="tabela">

                    <thead>
                        <tr>
                            <th>imagen</th>
                            <th>Nome</th>
                            <th>Tamanho</th>
                            <th>Estoque</th>
                            <th>Status</th>
                            <th>Ação</th>
                        </tr>
                    </thead>

                    <tbody>

                        <tr data-status="entregue">
                            <td><img src="" alt="" class="imgTable"></td>
                            <td class="cliente">Blazer Alfaiataria</td>
                            <td class="data">P</td>
                            <td class="data">100</td>
                            <td><span class="status entregue">ativo</span></td>
                            <td><button class="acao" type="button" class="btn-acao" onclick="abrirModal()">•••</button></td>
                        </tr>
    </main>
  <div class="modal-overlay" id="modalProduto">

        <div class="modal-container">

            
            <div class="modal-imagens">

                <div class="imagem-principal">
                    <img src="image/produto.png" alt="Imagem do produto">
                </div>

                <div class="miniaturas">
                    <img src="image/produto.png" alt="Miniatura 1">
                    <img src="image/produto2.png" alt="Miniatura 2">
                    <img src="image/produto3.png" alt="Miniatura 3">
                </div>

            </div>

           
            <div class="modal-informacoes">

                <h2>Nome do produto</h2>

                <h1 class="preco">R$ 500,00</h1>

                <h3>Estoque: 30</h3>

                <hr>

                <div class="detalhes-produto">
                    <p>Descrição: Descrição breve do produto...</p>
                    <p>Categoria: Calças</p>
                    <p>Gênero: Feminino</p>
                    <p>Status: Ativo</p>
                </div>

              
                <div class="modal-botoes">

                    <button class="btn-voltar" onclick="fecharModal()">
                        <img src="./image/Sair.svg" alt=""> Voltar
                    </button>

                    <a href="editar-produto.php?id=1" class="btn-editar">
                        <img src="./image/Editar.png" alt=""> Editar
                    </a>

                    <a href="excluir-produto.php?id=1"
                        class="btn-excluir"
                        onclick="return confirm('Deseja realmente excluir este produto?')">
                        <img src="./image/Excluir.png" alt=""> Excluir
                    </a>

                </div>

            </div>

        </div>

    </div> 
    <script src="./js/produtos.js"></script>
</body>
</html>