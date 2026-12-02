<?php
// Perfil público preenchido com dados vindos da sessão e das consultas PHP.
require_once __DIR__ . '/../../backend/seguranca/sessao.php';
iniciarSessaoProtegida();
$ehAdministrador = ($_SESSION['usuario_tipo'] ?? null) === 'adm';
?>
<!-- Essa página aparece para o usuário que está vendo o perfil de outro usuário -->
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil Fulano</title>
    <link rel="stylesheet" href="../../assets/css/utilidades/estilo_principal.css">
    <link rel="stylesheet" href="../../assets/css/utilidades/tela_modal.css">
    <link rel="stylesheet" href="../../assets/css/usuario/perfil_estilos/perfil_usuario.css">
    <link rel="stylesheet" href="../../assets/css/utilidades/estrela.css">
    <link rel="stylesheet" href="../../assets/css/utilidades/projetos.css">
    <link rel="stylesheet" href="../../assets/css/utilidades/header.css">
    <link rel="stylesheet" href="../../assets/css/utilidades/formularios.css">
    <link rel="stylesheet" href="../../assets/css/usuario/perfil_estilos/layout_perfil_visivel.css">
    <link rel="icon" type="image/png" href="../../assets/images/logo.png">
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
                <li><a href="../usuario/home.php">Home</a></li>
                <li><a href="explorar.php">Explorar</a></li>
                <?php if ($ehAdministrador): ?>
                    <li><a href="../admin/analise_denuncias.html">Painel de denúncias</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <main>
        <aside class="dados">
            <section id="foto_perfil">
                <label for="adicionar_Foto_Perfil">
                    <div id="perfil-icone">
                        <div id="perfil_icone_head"></div>
                        <div id="perfil_icone_body"></div>
                    </div>
                </label>
            </section>

            <section id="dados_pessoais_perfil">
                <fieldset>
                    <legend>Dados Pessoais:</legend>
                    <label for="name">Nome:</label>
                    <input type="text" id="name" name="name" disabled>
                    <label for="email">E-mail:</label>
                    <input type="text" id="email" name="email" disabled>
                </fieldset>
            </section>

            <section id="dados_contato_perfil">
                <fieldset>
                    <legend>Contatos:</legend>
                    <label for="link_git">GitHub:</label>
                    <input type="text" id="link_git" link_git="name" disabled>
                    <label for="linkedin">Linkedin:</label>
                    <input type="text" id="linkedin" name="linkedin" disabled>
                    <label for="lattes">Lattes:</label>
                    <input type="text" id="lattes" name="lattes" disabled>
                </fieldset>
            </section>
        </aside>

        <aside class="projetos">
            <section id="dados_projetos_perfil">
                <fieldset>
                    <legend>Dados dos Projetos:</legend>
                    <dl id="dados_totais_projetos">
                        <dt>
                            <label for="link_git">Projetos:</label>
                            <input type="text" id="link_git" link_git="name" disabled>
                        </dt>
                        <dt>
                            <label for="linkedin">Curtidas:</label>
                            <input type="text" id="linkedin" name="linkedin" disabled>
                        </dt>
                        <dt>
                            <label for="views">Visualizações:</label>
                            <input type="text" id="views" name="views" disabled>
                        </dt>
                    </dl>

                    <div id="lista_projetos">
                        <article class="projeto">
                            <header>
                                <h3><a href="projeto.html" class="titulo">Sistema de Controle de Tarefas</a></h3>
                            </header>

                            <section>
                                <p class="descricao">
                                    Aplicação web para gerenciamento de tarefas com autenticação
                                    de usuários e armazenamento em banco de dados.
                                </p>
                            </section>

                            <footer>
                                <ul>
                                    <li class="Curtidas">Curtidas: 120</li>
                                    <li class="viws">Visualizações: 540</li>
                                    <li class="avaliacao">
                                        <ul style="gap:1px;">
                                            <li>Avaliação:</li>
                                            <li class="estrela-moderna"></li>
                                            <li class="estrela-moderna"></li>
                                            <li class="estrela-moderna"></li>
                                            <li class="estrela-moderna"></li>
                                            <li class="estrela-moderna desativada"></li>
                                        </ul>
                                    </li>
                                    <li class="comentarios">Comentários: 32</li>
                                </ul>
                            </footer>
                        </article>
                    </div>
                </fieldset>
            </section>
        </aside>
    </main>
    <!-- FOOTER -->
    <footer id="footer">
        DevShare - Sempre abertos à comunidade
    </footer>
</body>

</html>