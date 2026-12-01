<!doctype html>
<html lang="en">

<?php
require_once __DIR__ . '/../../backend/seguranca/sessao.php';
exigirUsuarioAutenticado();
$csrfToken = obterTokenCsrf();

require_once __DIR__ . "\..\..\backend\dao\dao.php";
require_once __DIR__ . "\..\..\backend\servicos\service.php";

try {
    $comentarios = (new ComentarioService(new ComentarioDAO()))->getFilhos(intval(intval($_GET['id'])));
} catch (Exception $ex) {
    $comentarios = null;
}
// $obj é o comentário que está sendo respondido
$obj = (new ComentarioService(new ComentarioDAO()))->get(intval($_GET['id']));
?>

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo "Resposta para {$obj->getDono()->getNome()}"; ?></title>
    <link rel="stylesheet" href="../../assets/css/global/projeto_global.css" />
    <link rel="stylesheet" href="../../assets/css/utilidades/tela_modal.css">
    <link rel="stylesheet" href="../../assets/css/utilidades/estilo_principal.css">
    <link rel="stylesheet" href="../../assets/css/utilidades/header.css">
    <link rel="icon" type="image/png" href="../../assets/images/logo.png">
    <style>
        #comentario_princ {
            display: flex;
            flex-direction: column;
            word-break: break-all;
        }

        #comentario_princ header {
            display: flex;
            flex-direction: row;
        }

        .comentario {
            word-break: break-all;
        }

        #comentario_princ::before {
            content: none;
            position: none;
            width: none;
            height: none;
            background-color: none;
        }

        .comentario header {
            display: flex;
            flex-direction: column;
        }

        .comentario footer {
            display: flex;
            flex-direction: column;
        }
    </style>
</head>

<body>
    <!-- ================= HEADER ================= -->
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
                <li><a href="explorar.html">Explorar</a></li>
            </ul>
        </nav>
    </header>

    <!-- ================= MAIN ================= -->
    <main style="width: 100%;">
        <?php
        echo "<article id=\"comentario_princ\" class=\"comentario\">" .
            "<header><p><strong>{$obj->getDono()->getNome()}</strong></p><br><p>Publicado em: <span class=\"data_hora\">{$obj->getDataPostagem()->format("d/m/Y H:i:s")}</span></p></header>" .
            "<section><p>{$obj->getConteudo()}</p></section></article>";
        ?>
        <section id="comentarios">
            <header>
                <h2>Comentários</h2>
            </header>

            <!-- Adicionar comentário -->
            <section id="adicionar-comentario" style="display:flex;flex-direction: column;">
                <textarea id="comentario" name="comentario" rows="4" placeholder="Escreva seu comentário..."></textarea>
                <button class="btn" type="button" id="publicarComentario">Publicar</button>
            </section>
            <!-- Lista de comentários -->
            <section id="lista-comentarios">
                <?php
                if ($comentarios === null) echo "Ninguém comentou nada :(";
                else
                    foreach ($comentarios as $coment) {
                        $btn_mutavel_id = "denunciar_coment";
                        $btn_mutavel_name = "Denunciar";

                        // Se for o comentário do usuário logado, ele pode editar
                        if ($coment->getDono()->getId() === intval($_SESSION["usuario_id"])) {
                            $btn_mutavel_id = "editar_coment";
                            $btn_mutavel_name = "Editar";
                        }

                        $qt_respostas = (new ComentarioService(new ComentarioDAO()))->count_respostas($coment->getId());
                        echo "<article class=\"comentario\" aria_id=\"{$coment->getId()}\">" .
                            "<header><p><strong>{$coment->getDono()->getNome()}</strong></p><br><p>Publicado em: <span class=\"data_hora\">{$coment->getDataPostagem()->format("d/m/Y H:i:s")}</span></p></header>" .
                            "<section><p>{$coment->getConteudo()}</p></section>" .
                            "<footer><nav><ul><li class=\"$btn_mutavel_id\"><a href=\"editarComentario.php?id={$coment->getId()}\">$btn_mutavel_name</a></li><li><a href=\"responderComentarios.php?id={$coment->getId()}\">Responder</a></li></ul></nav>" .
                            "<nav><a href=\"responderComentarios.php?id={$coment->getId()}\">Mostrar Respostas ($qt_respostas)</a></nav></footer></article>";
                    }
                ?>
            </section>

        </section>
    </main>
    <!-- ================= FOOTER ================= -->
    <footer id="footer">
        DevShare - Sempre abertos à comunidade
    </footer>
</body>
<script src="../../assets/js/jquery.js"></script>
<script>
    const comentarios = Array.from(document.querySelectorAll(".comentario .editar_coment"));
    comentarios.forEach(element => {

    });
</script>
<script>
    $("#publicarComentario").on("click", async function() {
        const texto = $("#comentario").val().trim();

        if (!texto) {
            alert("Escreva um comentário antes de publicar!");
            return;
        }

        try {
            const response = await fetch("../../backend/controladores/postarResposta.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    id_pai: <?php echo intval($_GET["id"]); ?>,
                    id_p: <?php echo intval($obj->getProjeto()->getId()); ?>,
                    resposta: texto,
                })
            });

            const data = await response.json();
            console.log("Resposta do PHP:", data);

            $("#comentario").val("");

            try {
                location.reload();
            } catch (erro) {
                console.error('Erro ao enviar comentário:', erro);
            }
        } catch (erro) {
            console.error("Erro ao enviar comentário:", erro);
        }
    });
</script>
</html>