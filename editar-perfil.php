<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Tela - ADM</title>
    <link rel="stylesheet" href="css/editar-perfil.css">
    <link rel="stylesheet" href="css/menu-lateral.css">
    <link rel="stylesheet" href="css/header-adm.css">
</head>
<body>
    <?php include 'view/header-adm.php';?>
    <?php include 'view/menu-lateral.php';?>
<div class="titulo">
        <span class="icone-usuario"><img src="./image/Editar-perfil.svg" alt="Editar Perfil"></span>
        <h1>Editar Perfil</h1>
    </div>
    <main class="container">

        <section class="foto-perfil">
            <h2>Foto de Perfil</h2>

            <div class="foto">
                <span><img src="./image/Vector.svg" alt=""></span>
                <label for="imagem" class="camera-pequena">📷</label>
            </div>

            <input type="file" id="imagem" hidden>

            <label for="imagem" class="botao-foto">
                📷 &nbsp; Alterar Foto
            </label>
        </section>

        <section class="informacoes">
            <h2>Informações Pessoais</h2>

            <form>
                <div class="campos">

                    <div class="campo">
                        <label for="nome">Nome</label>
                        <input type="text" id="nome" value="Maria Clara">
                    </div>

                    <div class="campo">
                        <label for="email">Email</label>
                        <input type="email" id="email" value="Mariaclara@gmail.com">
                    </div>

                    <div class="campo">
                        <label for="cargo">Cargo</label>
                        <input type="text" id="cargo" value="Administrador">
                    </div>

                </div>

                <div class="botoes">
                    <button type="button" class="cancelar">
                        ✕ &nbsp; Cancelar
                    </button>

                    <button type="submit" class="salvar">
                        ▣ &nbsp; Salvar Alteração
                    </button>
                </div>

            </form>
        </section>

    </main>
</body>
</html>