<?php
require_once __DIR__ . '/../../backend/seguranca/sessao.php';
require_once __DIR__ . '/../../backend/dao/dao.php';
require_once __DIR__ . '/../../backend/servicos/service.php';

iniciarSessaoProtegida();
$ehAdministrador = ($_SESSION['usuario_tipo'] ?? null) === 'adm';
$idPerfil = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($idPerfil === false || $idPerfil < 1) {
    http_response_code(404);
    exit('Perfil não encontrado.');
}

$usuario = (new UsuarioDAO())->buscar($idPerfil);
if ($usuario === null) {
    http_response_code(404);
    exit('Perfil não encontrado.');
}

$projetos = (new ProjetoService(new ProjetoDAO()))->listarProjetosPublicosDoUsuario($idPerfil);
$totalVisualizacoes = 0;
$totalCurtidas = 0;
$curtidasDisponiveis = (new CurtidaProjetoDAO())->tabelaDisponivel();
foreach ($projetos as $projeto) {
    $totalVisualizacoes += $projeto['views'];
    if ($projeto['curtidas'] === null) {
        $curtidasDisponiveis = false;
    } else {
        $totalCurtidas += $projeto['curtidas'];
    }
}

$escapar = static fn(string $valor): string => htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$renderizarLink = static function (?string $url) use ($escapar): string {
    if ($url === null || trim($url) === '') {
        return 'Não informado';
    }

    $partes = parse_url($url);
    if (
        filter_var($url, FILTER_VALIDATE_URL) === false ||
        !is_array($partes) ||
        !in_array(strtolower($partes['scheme'] ?? ''), ['http', 'https'], true)
    ) {
        return $escapar($url);
    }

    $urlEscapada = $escapar($url);
    return '<a href="' . $urlEscapada . '" target="_blank" rel="noopener noreferrer">' . $urlEscapada . '</a>';
};
$inicialPerfil = preg_match('/^./u', $usuario->pegarNome(), $correspondencia)
    ? $correspondencia[0]
    : '?';
?>
<!-- Essa página aparece para o usuário que está vendo o perfil de outro usuário -->
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil de <?= $escapar($usuario->pegarNome()) ?></title>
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
                <div id="avatar-circulo">
                    <?php if ($usuario->pegarFotoPerfil() !== null): ?>
                        <img id="avatar-imagem" src="../../<?= $escapar($usuario->pegarFotoPerfil()) ?>" alt="Foto de perfil de <?= $escapar($usuario->pegarNome()) ?>">
                    <?php else: ?>
                        <span id="avatar-inicial" aria-hidden="true"><?= $escapar($inicialPerfil) ?></span>
                    <?php endif; ?>
                </div>
            </section>

            <section id="dados_pessoais_perfil">
                <fieldset>
                    <legend>Dados Pessoais:</legend>
                    <label for="name">Nome:</label>
                    <input type="text" id="name" name="name" value="<?= $escapar($usuario->pegarNome()) ?>" disabled>
                    <label for="email">E-mail:</label>
                    <input type="text" id="email" name="email" value="<?= $escapar($usuario->pegarEmail()) ?>" disabled>
                </fieldset>
            </section>

            <section id="dados_contato_perfil">
                <fieldset>
                    <legend>Contatos:</legend>
                    <p>GitHub: <?= $renderizarLink($usuario->pegarPerfilGithub()) ?></p>
                    <p>LinkedIn: <?= $renderizarLink($usuario->pegarPerfilLinkedin()) ?></p>
                    <p>Lattes: <?= $renderizarLink($usuario->pegarPerfilLattes()) ?></p>
                </fieldset>
            </section>
        </aside>

        <aside class="projetos">
            <section id="dados_projetos_perfil">
                <fieldset>
                    <legend>Dados dos Projetos:</legend>
                    <dl id="dados_totais_projetos">
                        <dt>
                            <label for="total-projetos">Projetos públicos:</label>
                            <input type="text" id="total-projetos" value="<?= count($projetos) ?>" disabled>
                        </dt>
                        <dt>
                            <label for="total-curtidas">Curtidas:</label>
                            <input type="text" id="total-curtidas" value="<?= $curtidasDisponiveis ? $totalCurtidas : 'Indisponíveis' ?>" disabled>
                        </dt>
                        <dt>
                            <label for="total-views">Visualizações:</label>
                            <input type="text" id="total-views" value="<?= $totalVisualizacoes ?>" disabled>
                        </dt>
                    </dl>

                    <div id="lista_projetos">
                        <?php if ($projetos === []): ?>
                            <p>Este usuário ainda não possui projetos públicos.</p>
                        <?php else: ?>
                            <?php foreach ($projetos as $projeto): ?>
                                <article class="projeto">
                                    <header>
                                        <h3><a href="projeto.php?id=<?= $projeto['id'] ?>" class="titulo"><?= $escapar($projeto['nome']) ?></a></h3>
                                    </header>
                                    <section>
                                        <p class="descricao"><?= nl2br($escapar($projeto['descricao'])) ?></p>
                                    </section>
                                    <footer>
                                        <ul>
                                            <li class="Curtidas">Curtidas: <?= $projeto['curtidas'] ?? 'Indisponíveis' ?></li>
                                            <li class="viws">Visualizações: <?= $projeto['views'] ?></li>
                                            <li class="avaliacao">Avaliação: <?= number_format($projeto['avaliacao'], 1, ',', '.') ?>/5</li>
                                            <li class="comentarios">Comentários: <?= $projeto['comentarios'] ?></li>
                                        </ul>
                                    </footer>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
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