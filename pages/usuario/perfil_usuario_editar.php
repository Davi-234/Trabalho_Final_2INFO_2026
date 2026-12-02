<?php
// Formulário privado para editar dados e segurança da conta.
require_once __DIR__ . '/../../backend/seguranca/sessao.php';
verificarUsuarioLogado();
$csrfToken = pegarTokenDeSeguranca();
?>
<!-- Essa página aparece para o usuário dono do perfil -->
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <title>Perfil</title>
    <link rel="stylesheet" href="../../assets/css/utilidades/tela_modal.css">
    <link rel="stylesheet" href="../../assets/css/usuario/perfil_estilos/perfil_usuario.css">
    <link rel="stylesheet" href="../../assets/css/utilidades/estrela.css">
    <link rel="stylesheet" href="../../assets/css/utilidades/projetos.css">
    <link rel="stylesheet" href="../../assets/css/utilidades/estilo_principal.css">
    <link rel="stylesheet" href="../../assets/css/utilidades/header.css">
    <link rel="stylesheet" href="../../assets/css/utilidades/formularios.css">
    <link rel="icon" type="image/png" href="../../assets/images/logo.png">

    <style>
        .ocultar_btn {
            display: none;
        }
    </style>
</head>

<body>
    <header>
        <!-- Logo + Nome do Projeto -->
        <div id="logo-container">
            <h1>
                <span>
                    <img src="../../assets/images/logo.png" alt="Project community logo" id="logo" />
                </span>
                DevShare
            </h1>
            <p>Compartilhe, avalie e evolua projetos com a comunidade</p>
        </div>
        <nav>
            <ul>
                <li><a href="home.php">Home</a></li>
                <li><a href="../global/explorar.php">Explorar</a></li>
                <?php if (($_SESSION['usuario_tipo'] ?? null) === 'adm'): ?>
                    <li><a href="../admin/analise_denuncias.html">Painel de denúncias</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <main>
        <form id="perfil-form" action="../../backend/controladores/perfil.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <p id="mensagem-perfil" role="status" aria-live="polite"></p>

            <section id="foto-perfil">
                <div id="avatar-circulo">
                    <span id="avatar-inicial" aria-hidden="true">?</span>
                    <img id="avatar-imagem" alt="Foto de perfil" hidden>
                </div>
                <input id="imagem-perfil" type="file" accept="image/jpeg,image/png,image/webp" hidden>
                <button type="button" class="btn ocultar_btn ocultos" id="editar-imagem">Editar imagem</button>
                <p id="mensagem-imagem" role="status" aria-live="polite"></p>
            </section>

            <section id="dados_pessoais_perfil">
                <fieldset>
                    <legend>Dados pessoais</legend>
                    <label for="nome">Nome:</label>
                    <input type="text" id="nome" name="nome" maxlength="100" required>
                    <label for="email">E-mail:</label>
                    <input type="email" id="email" name="email" maxlength="255" required>
                </fieldset>
            </section>

            <section id="dados_contato_perfil">
                <fieldset>
                    <legend>Contatos</legend>
                    <label for="link_github">GitHub:</label>
                    <input type="url" id="link_github" name="link_github" maxlength="255">
                    <label for="link_linkedin">LinkedIn:</label>
                    <input type="url" id="link_linkedin" name="link_linkedin" maxlength="255">
                </fieldset>
            </section>

            <input type="hidden" id="senha_atual" name="senha_atual">
            <section id="acesso-seguranca" aria-describedby="descricao-acesso-seguranca">
                <h2>Segurança</h2>
                <p id="descricao-acesso-seguranca">Confirme sua senha para acessar as opções de segurança.</p>
                <button type="button" class="btn" id="abrir-seguranca">Acessar segurança</button>
            </section>
            <fieldset id="area-seguranca" hidden>
                <legend>Segurança</legend>
                <label for="nova_senha">Nova senha (opcional):</label>
                <input type="password" id="nova_senha" name="nova_senha" autocomplete="new-password">
                <label for="confirmar_senha">Confirmar nova senha:</label>
                <input type="password" id="confirmar_senha" name="confirmar_senha" autocomplete="new-password">
                <button type="button" class="btn" id="bloquear-seguranca">Bloquear segurança</button>
            </fieldset>

            <section id="btns_alterar" style="gap: 5px;">
                <button type="submit" class="btn ocultar_btn ocultos" id="salvar_perfil">Salvar alterações</button>
                <button type="button" class="btn ocultar_btn ocultos" id="excluir_conta">Excluir conta</button>
                <button type="button" class="btn" id="atualizar_dados">Atualizar Perfil</button>
            </section>
        </form>
    </main>

    <dialog id="dialogo-senha" aria-labelledby="titulo-dialogo-senha">
        <form id="form-confirmar-senha">
            <h2 id="titulo-dialogo-senha">Confirmar senha</h2>
            <p>Digite sua senha atual para acessar as opções de segurança.</p>
            <label for="senha-confirmacao">Senha atual:</label>
            <input type="password" id="senha-confirmacao" autocomplete="current-password" required>
            <p id="mensagem-confirmacao-senha" role="status" aria-live="polite"></p>
            <div class="acoes-dialogo-senha">
                <button type="submit" class="btn">Confirmar</button>
                <button type="button" class="btn" id="cancelar-confirmacao-senha">Cancelar</button>
            </div>
        </form>
    </dialog>

    <!-- FOOTER -->
    <footer id="footer">
        DevShare — compartilhe ideias, encontre parceiros e transforme projetos em realidade.
    </footer>
</body>
<script src="../../assets/js/usuario/perfil.js"></script>
<script>
    const atualizar_dados = document.getElementById("atualizar_dados");
    atualizar_dados.addEventListener("click", function() {
        Array.from(document.getElementsByClassName("ocultos")).forEach(element => {
            element.classList.toggle("ocultar_btn");
        });
        atualizar_dados.classList.toggle("ocultar_btn");
    });
    const salvar_update = document.getElementById("salvar_perfil");
    salvar_update.addEventListener("click", function() {
        Array.from(document.getElementsByClassName("ocultos")).forEach(element => {
            element.classList.toggle("ocultar_btn");
        });
        atualizar_dados.classList.toggle("ocultar_btn");
    });
</script>
</html>