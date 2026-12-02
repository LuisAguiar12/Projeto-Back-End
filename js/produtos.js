
function abrirModal(botao) {

    // RECEBER DADOS DO PRODUTO
    const id = botao.dataset.id;
    const nome = botao.dataset.nome;
    const descricao = botao.dataset.descricao;
    const preco = botao.dataset.preco;
    const estoque = botao.dataset.estoque;
    const categoria = botao.dataset.categoria;
    const genero = botao.dataset.genero;
    const status = botao.dataset.status;

    // RECEBER IMAGENS
    const imagens = JSON.parse(botao.dataset.imagens);

    // PREENCHER INFORMAÇÕES
    document.getElementById("modalNome").textContent = nome;

    document.getElementById("modalPreco").textContent =
        "R$ " + preco;

    document.getElementById("modalEstoque").textContent =
        "Estoque: " + estoque;

    document.getElementById("modalDescricao").textContent =
        "Descrição: " + descricao;

    document.getElementById("modalCategoria").textContent =
        "Categoria: " + categoria;

    document.getElementById("modalGenero").textContent =
        "Gênero: " + genero;

    document.getElementById("modalStatus").textContent =
        "Status: " + status;


    // PREENCHER LINKS DOS BOTÕES
    document.getElementById("btnEditar").href =
        "editar-produto.php?id=" + id;

    document.getElementById("btnExcluir").href =
    "excluir-produto.php?id=" + id;


    // IMAGEM PRINCIPAL
    const imagemPrincipal = document.getElementById("imagemPrincipal");

    // ÁREA DAS MINIATURAS
    const miniaturas = document.getElementById("miniaturas");

    miniaturas.innerHTML = "";

    if (imagens.length > 0) {

        // MOSTRAR PRIMEIRA IMAGEM
        imagemPrincipal.src = imagens[0];

        imagemPrincipal.style.display = "block";

        // CRIAR MINIATURAS
        imagens.forEach((imagem, index) => {

            const img = document.createElement("img");

            img.src = imagem;
            img.alt = "Imagem " + (index + 1);

            // TROCAR IMAGEM PRINCIPAL AO CLICAR
            img.addEventListener("click", function () {

                imagemPrincipal.src = imagem;

            });

            miniaturas.appendChild(img);

        });

    } else {

        imagemPrincipal.src = "./image/produto.png";
        imagemPrincipal.style.display = "block";

        miniaturas.innerHTML = "<span>Sem outras imagens</span>";

    }

    // ABRIR MODAL
    document.getElementById("modalProduto").classList.add("ativo");

}


function fecharModal() {

    document.getElementById("modalProduto").classList.remove("ativo");

}


// FECHAR CLICANDO FORA DO MODAL
document.getElementById("modalProduto").addEventListener("click", function (event) {

    if (event.target === this) {
        fecharModal();
    }

});


// FECHAR COM ESC
document.addEventListener("keydown", function (event) {

    if (event.key === "Escape") {
        fecharModal();
    }

});



// Capturar os filtros
const filtroCategoria = document.getElementById("categoria");
const filtroGenero = document.getElementById("genero");
const filtroStatus = document.getElementById("status");

// Normalizar texto para comparar ignorando acentos e maiúsculas
function normalizarTexto(texto) {
    return texto
        .toLowerCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .trim();
}

// Aplicar filtros
function filtrarProdutos() {

    const categoriaSelecionada = normalizarTexto(filtroCategoria.value);
    const generoSelecionado = normalizarTexto(filtroGenero.value);
    const statusSelecionado = normalizarTexto(filtroStatus.value);

    const produtos = document.querySelectorAll(".tabela tbody tr");

    produtos.forEach(function (produto) {

        const categoria = normalizarTexto(produto.dataset.categoria || "");
        const genero = normalizarTexto(produto.dataset.genero || "");
        const status = normalizarTexto(produto.dataset.status || "");

        const correspondeCategoria =
            categoriaSelecionada === "" ||
            categoria === categoriaSelecionada;

        const correspondeGenero =
            generoSelecionado === "" ||
            genero === generoSelecionado;

        const correspondeStatus =
            statusSelecionado === "" ||
            status === statusSelecionado;

        if (
            correspondeCategoria &&
            correspondeGenero &&
            correspondeStatus
        ) {
            produto.style.display = "";
        } else {
            produto.style.display = "none";
        }

    });
}

// Eventos dos filtros
filtroCategoria.addEventListener("change", filtrarProdutos);
filtroGenero.addEventListener("change", filtrarProdutos);
filtroStatus.addEventListener("change", filtrarProdutos);

function confirmarExclusao(event) {
    event.preventDefault();

    const link = document.getElementById("btnExcluir");
    const confirmar = confirm("Tem certeza que deseja excluir este produto?");

    if (confirmar) {
        window.location.href = link.href;
    }

    return false;
}