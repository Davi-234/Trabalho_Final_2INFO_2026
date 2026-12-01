<!doctype html>
<html lang="en">

<?php
require_once __DIR__ . '/../../backend/seguranca/sessao.php';
exigirUsuarioAutenticado();
$csrfToken = obterTokenCsrf();

require_once __DIR__ . "\..\..\backend\dao\dao.php";
require_once __DIR__ . "\..\..\backend\servicos\service.php";
$obj = (new ProjetoService(new ProjetoDAO()))->get(intval($_GET["id"], 10));

$curtidas = 0;
$favoritos = 0;
$avaliacao_usuario = null;
try {
  $avaliacoes = (new AvaliacaoService(new AvaliacaoDAO()))->getTodasProjeto(intval($_GET["id"], 10));
  foreach ($avaliacoes as $a) {
    if ($a->getCurtida()) $curtidas++;
    if ($a->getUsuario()->getId() === $_SESSION['usuario_id']) $avaliacao_usuario = $a;
  }
} catch (Exception $ex) {
}
?>

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Projeto <?php echo $obj->getTitulo(); ?></title>
  <link rel="stylesheet" href="../../assets/css/global/projeto_global.css" />
  <link rel="stylesheet" href="../../assets/css/utilidades/tela_modal.css">
  <link rel="stylesheet" href="../../assets/css/utilidades/estilo_principal.css">
  <link rel="stylesheet" href="../../assets/css/utilidades/header.css">
  <link rel="icon" type="image/png" href="../../assets/images/logo.png">
  <style>
    .coracao {
      color: red !important;
    }

    .comentario header {
      display: flex;
      flex-direction: column;
    }

    .comentario footer {
      display: flex;
      flex-direction: column;
    }

    .comentario {
      display: flex;
      flex-direction: row;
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
    <!-- Projeto -->
    <section id="projeto" style="min-width: 30%;">
      <header>
        <h2><?php echo $obj->getTitulo(); ?></h2>
        <p>Por:
          <?php
          echo "<a href=\"perfil_usuario_visivel.php?id={$obj->getDono()->getId()}\" id=\"nome_dono_projeto\">" . $obj->getDono()->getNome() . "\n</a>";
          ?>
        </p>
        <p><?php echo "Nível: " . $obj->getNivel()->value; ?></p>
      </header>

      <section id="descricao">
        <h3>Descrição:</h3>
        <p>
          <?php
          echo $obj->getDescricao();
          ?>
        </p>
      </section>

      <section id="tecnologias">
        <h3>Tecnologias Utilizadas:</h3>
        <ul>
          <?php
          $tecnol = $obj->getTecnologias();
          foreach ($tecnol as $t) {
            echo "<li>{$t->getNome()}</li>";
          }
          ?>
        </ul>
      </section>

      <section id="repositorio">
        <h3>Repositório:</h3>
        <?php echo "<p><a href=\"{$obj->getLinkRepositorio()}\">Acessar projeto</a></p>"; ?>
      </section>

      <!-- Interações -->
      <section id="interacoes">
        <header>
          <h3>Interações</h3>
        </header>
        <div id="interacoes-container">
          <!-- Curtida -->
          <div id="curtir">
            <button type="button" id="coracao" <?php if ($avaliacao_usuario != null and $avaliacao_usuario->getCurtida()) echo "class=\"coracao\"" ?>php></button>
          </div>

          <!-- Avaliação -->
          <div id="avaliacao">
            <form>
              <div class="rating">
                <?php
                echo ("<input type=\"radio\" name=\"estrela\" id=\"estrela5\" value=\"5\" />" .
                  "<label for=\"estrela5\">★</label>" .
                  "<input type=\"radio\" name=\"estrela\" id=\"estrela4\" value=\"4\" />" .
                  "<label for=\"estrela4\">★</label>" .
                  "<input type=\"radio\" name=\"estrela\" id=\"estrela3\" value=\"3\" />" .
                  "<label for=\"estrela3\">★</label>" .
                  "<input type=\"radio\" name=\"estrela\" id=\"estrela2\" value=\"2\" />" .
                  "<label for=\"estrela2\">★</label>" .
                  "<input type=\"radi\o\" name=\"estrela\" id=\"estrela1\" value=\"1\" />" .
                  "<label for=\"estrela1\">★</label>");
                ?>
              </div>
              <button type="button">Avaliar</button>
            </form>
          </div>
        </div>

        <div id="estatisticas-e-denunciar">
          <!-- Denunciar -->
          <div id="denunciar">
            <button type="submit">Denunciar Projeto</button>
          </div>
          <div id="estatisticas">
            <p>Visualizações: <?php echo $obj->getViews(); ?></p>
            <p>Curtidas: <?php echo $curtidas; ?></p>
          </div>
        </div>
      </section>
    </section>

    <!-- ================= COMENTÁRIOS ================= -->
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
        $comentarios = (new ComentarioService(new ComentarioDAO()))->getTodosProjeto($obj);
        if ($comentarios === null) echo "Ninguém comentou nada :(";
        else
          foreach ($comentarios as $coment) {
            $btn_mutavel_id = "denunciar_coment";
            $btn_mutavel_name = "Denunciar";
            $nome_dono = $coment->getDono()->getNome();

            // Se for o comentário do usuário logado ele pode editar
            if ($coment->getDono()->getId() === intval($_SESSION["usuario_id"])) {
              $btn_mutavel_id = "editar_coment";
              $btn_mutavel_name = "Editar";
              $nome_dono .= " (Você)";
            }

            $qt_respostas = (new ComentarioService(new ComentarioDAO()))->count_respostas($coment->getId());
            echo "<article class=\"comentario\" aria_id=\"{$coment->getId()}\">" .
              "<header><p><strong>{$nome_dono}</strong></p><br><p>Publicado em: <span class=\"data_hora\">{$coment->getDataPostagem()->format("d/m/Y H:i:s")}</span></p></header>" .
              "<section><p>{$coment->getConteudo()}</p></section>" .
              "<footer><nav><ul><li class=\"$btn_mutavel_id\"><a href=\"editarComentario.php?id={$coment->getId()}\">$btn_mutavel_name</a></li><li><a href=\"responderComentarios.php?id={$coment->getId()}\">Responder</a></li></ul></nav>".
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
  $("#coracao").on("click", function() {
    $(this).toggleClass("coracao")
  });
</script>
<script>
  $("#denunciar button, #denuncia_btn").on("click", aparecer_tela_denuncia);

  function aparecer_tela_denuncia() {
    const modal_window = $(`
            <div id="tela_modal">
                <h2>Denunciar Projeto</h2>
                <fieldset>
                    <form id="form_uptade" name="form_uptade" action="#" method="get">
                      <legend>Motivo da denúncia:</legend>
                      <textarea></textarea>
                    </form>
                </fieldset>
                <div>
                    <button type="submit" id="confirmar_alteracoes" class="btn">Confirmar Alterações</button>
                    <button type="" id="sair_edicao_dados" class="btn" onclick="$('#tela_modal').remove(); $('body').removeClass('esconder')">Sair da edição</button>
                </div>
            </div>
            `);
    $("body").append(modal_window);
    $("body").addClass("esconder");
  }
</script>
<script>
  $("#publicarComentario").on("click", async function() {
    const texto = $("#comentario").val().trim();

    if (!texto) {
      alert("Escreva um comentário antes de publicar!");
      return;
    }

    try {
      const response = await fetch("../../backend/controladores/postarComentario.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json"
        },
        body: JSON.stringify({
          id_p: <?php echo intval($_GET["id"]); ?>,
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