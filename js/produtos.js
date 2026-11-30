
function abrirModal() {
    document.getElementById("modalProduto").classList.add("ativo");
}

function fecharModal() {
    document.getElementById("modalProduto").classList.remove("ativo");
}

// Fecha ao clicar fora da caixa
document.getElementById("modalProduto").addEventListener("click", function(event) {
    if (event.target === this) {
        fecharModal();
    }
});

// Fecha ao apertar ESC
document.addEventListener("keydown", function(event) {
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

    produtos.forEach(function(produto) {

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
