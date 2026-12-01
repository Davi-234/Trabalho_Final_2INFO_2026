<!doctype html>
<html lang="en">

<?php
require_once __DIR__ . '/../../backend/seguranca/sessao.php';
exigirUsuarioAutenticado();
$csrfToken = obterTokenCsrf();

require_once __DIR__ . "\..\..\backend\dao\dao.php";
require_once __DIR__ . "\..\..\backend\servicos\service.php";
$obj = (new ComentarioService(new ComentarioDAO()))->get(intval($_GET['id']));
?>

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Editar Comentário</title>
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

        #comentario_princ::before {
            content: none;
            position: none;
            width: none;
            height: none;
            background-color: none;
        }

        main {
            margin-top: auto;
            margin-bottom: auto;
        }
    </style>
</head>

<body>
    <main style="width: 100%;">
        <?php
        echo "<article id=\"comentario_princ\" class=\"comentario\">" .
            "<header><p><strong>{$obj->getDono()->getNome()}</strong></p><br><p>Publicado em: <span class=\"data_hora\">{$obj->getDataPostagem()->format("d/m/Y H:i:s")}</span></p></header>" .
            "<section><p>{$obj->getConteudo()}</p></section></article>";
        ?>
        <section id="adicionar-comentario" style="display:flex;flex-direction: column;">
            <textarea id="comentario" name="comentario" rows="4" placeholder="Escreva o novo comentário..."></textarea>
            <section>
                <button class="btn" type="button" id="publicarComentario">Editar</button>
                <button class="btn" type="button" id="cancelarEdicao">Cancelar</button>
                <button class="btn" type="button" id="removerComentario">Remover</button>
            </section>
        </section>
    </main>
    <footer id="footer">
        DevShare - Sempre abertos à comunidade
    </footer>
</body>
<script src="../../assets/js/jquery.js"></script>
<script>
    document.getElementById("cancelarEdicao").addEventListener("click", () => {
        history.back();
    });
</script>

</html>