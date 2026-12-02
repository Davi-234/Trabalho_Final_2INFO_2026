<?php
require_once __DIR__ . '/../../backend/seguranca/sessao.php';
<<<<<<< HEAD

exigirUsuarioAutenticado();
$csrfToken = obterTokenCsrf();
=======
verificarUsuarioLogado();
$csrfToken = pegarTokenDeSeguranca();
>>>>>>> origin/joao-feature
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token"
        content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

    <title>Seu Perfil</title>

    <link rel="stylesheet" href="../../assets/css/utilidades/tela_modal.css">
    <link rel="stylesheet" href="../../assets/css/usuario/perfil_estilos/perfil_usuario.css">
    <link rel="stylesheet" href="../../assets/css/utilidades/estrela.css">
    <link rel="stylesheet" href="../../assets/css/utilidades/projetos.css">
    <link rel="stylesheet" href="../../assets/css/utilidades/estilo_principal.css">
    <link rel="stylesheet" href="../../assets/css/utilidades/header.css">
    <link rel="stylesheet" href="../../assets/css/utilidades/formularios.css">
    <link rel="icon" type="image/png" href="../../assets/images/logo.png">

    <style>
        .oculto {
            display: none !important;
        }
    </style>
</head>

<body>

    <header>
        <div id="logo-container">
            <h1>
                <span>
                    <img src="../../assets/images/logo.png"
                        alt="Project community logo"
                        id="logo">
                </span>
                DevShare
            </h1>

            <p>Compartilhe, avalie e evolua projetos com a comunidade</p>
        </div>

        <nav>
            <ul>
                <li><a href="home.php">Home</a></li>
                <li><a href="../global/explorar.php">Explorar</a></li>
            </ul>
        </nav>
    </header>

    <main>

        <form id="perfil-form"
            action="../../backend/controladores/perfil.php"
            method="post">

            <input type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <p id="mensagem-perfil"
                role="status"
                aria-live="polite"></p>

            <!-- FOTO DE PERFIL -->
            <section id="foto-perfil">

                <div id="avatar-circulo">

                    <span id="avatar-inicial" aria-hidden="true">?</span>

                    <img id="avatar-imagem"
                        alt="Foto de perfil"
                        hidden>

                </div>

                <input id="imagem-perfil"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    hidden>

                <button type="button"
                    class="btn ocultos oculto"
                    id="editar-imagem">
                    Editar imagem
                </button>

                <p id="mensagem-imagem"
                    role="status"
                    aria-live="polite"></p>

            </section>

            <!-- DADOS PESSOAIS -->
            <section id="dados_pessoais_perfil">

                <fieldset>
                    <legend>Dados pessoais</legend>

                    <label for="nome">Nome:</label>

                    <input type="text"
                        id="nome"
                        name="nome"
                        maxlength="100"
                        required
                        disabled>

                    <label for="email">E-mail:</label>

                    <input type="email"
                        id="email"
                        name="email"
                        maxlength="255"
                        required
                        disabled>

                </fieldset>

            </section>

            <!-- CONTATOS -->
            <section id="dados_contato_perfil">

                <fieldset>
                    <legend>Contatos</legend>

                    <label for="link_github">GitHub:</label>

                    <input type="url"
                        id="link_github"
                        name="link_github"
                        maxlength="255"
                        disabled>

                    <label for="link_linkedin">LinkedIn:</label>

                    <input type="url"
                        id="link_linkedin"
                        name="link_linkedin"
                        maxlength="255"
                        disabled>

                </fieldset>

            </section>

            <!-- CONFIRMAÇÃO DE SEGURANÇA -->
            <section class="ocultos oculto">

                <fieldset>

                    <legend>Confirmação de segurança</legend>

                    <label for="senha_atual">Senha atual:</label>

                    <input type="password"
                        id="senha_atual"
                        name="senha_atual"
                        autocomplete="current-password"
                        required
                        disabled>

                    <label for="nova_senha">
                        Nova senha (opcional):
                    </label>

                    <input type="password"
                        id="nova_senha"
                        name="nova_senha"
                        autocomplete="new-password"
                        disabled>

                    <label for="confirmar_senha">
                        Confirmar nova senha:
                    </label>

                    <input type="password"
                        id="confirmar_senha"
                        name="confirmar_senha"
                        autocomplete="new-password"
                        disabled>

                </fieldset>

            </section>

            <!-- BOTÕES -->
            <section id="btns_alterar" style="gap: 5px;">

                <button type="submit"
                    class="btn ocultos oculto"
                    id="salvar_perfil">
                    Salvar alterações
                </button>

                <button type="button"
                    class="btn ocultos oculto"
                    id="excluir_conta">
                    Excluir conta
                </button>

                <button type="button"
                    class="btn"
                    id="atualizar_dados">
                    Atualizar Perfil
                </button>

            </section>

        </form>

    </main>

    <footer id="footer">
        DevShare — compartilhe ideias, encontre parceiros e transforme projetos em realidade.
    </footer>

    <script src="../../assets/js/usuario/perfil.js"></script>
    <script>
        const inputsDeUrl = Array.from(document.querySelectorAll('input[type="url"]'));
        const inputs = Array.from(document.querySelectorAll('input[disabled]'));
        const atualizarDados = document.getElementById("atualizar_dados");
        const elementosOcultos = document.querySelectorAll(".ocultos");
        const camposSeguranca = document.querySelectorAll(
            "#senha_atual, #nova_senha, #confirmar_senha"
        );

        atualizarDados.addEventListener("click", function() {
            inputsDeUrl.forEach(ele => {
                if(ele.value === "Não cadastrou") ele.value = "";
            });
            inputs.forEach(ele => {
                if (ele.disabled) ele.disabled = false;
                else ele.disabled = true;
            });
            elementosOcultos.forEach(elemento => {
                elemento.classList.toggle("oculto");
            });

            const edicaoAberta = !document
                .getElementById("salvar_perfil")
                .classList.contains("oculto");

            camposSeguranca.forEach(campo => {
                campo.disabled = !edicaoAberta;
            });

        });
    </script>

</body>

</html>