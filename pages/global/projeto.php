<!doctype html>
<html lang="en">

<?php
require_once __DIR__ . '/../../backend/seguranca/sessao.php';
<<<<<<< HEAD
exigirUsuarioAutenticado();
$csrfToken = obterTokenCsrf();
=======
$csrfToken = pegarTokenDeSeguranca();
>>>>>>> origin/joao-feature

require_once __DIR__ . '/../../backend/dao/dao.php';
require_once __DIR__ . '/../../backend/servicos/service.php';
$projetoService = new ProjetoService(new ProjetoDAO());
$idProjeto = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($idProjeto === false || $idProjeto < 1) {
  http_response_code(404);
  exit('Projeto não encontrado.');
}
$projetoService->registrarVisualizacao($idProjeto);
$obj = $projetoService->buscar($idProjeto);
if ($obj === null) {
  http_response_code(404);
  exit('Projeto não encontrado.');
}

$curtidas = 0;
$favoritos = 0;
$mediaAvaliacao = 0.0;
$avaliacao_usuario = null;
try {
  $avaliacoes = (new AvaliacaoService(new AvaliacaoDAO()))->listarAvaliacoesDoProjeto($idProjeto);
  $somaAvaliacoes = 0;
  foreach ($avaliacoes as $a) {
<<<<<<< HEAD
    if ($a->getCurtida()) $curtidas++;
    if ($a->getUsuario()->getId() === $_SESSION['usuario_id']) $avaliacao_usuario = $a;
=======
    $somaAvaliacoes += $a->pegarNota();
    if ($a->pegarCurtida()) $curtidas++;
    if ($a->pegarUsuario()->pegarId() === $_SESSION['usuario_id']) $avaliacao_usuario = $a;
>>>>>>> origin/joao-feature
  }
  if ($avaliacoes !== []) $mediaAvaliacao = round($somaAvaliacoes / count($avaliacoes), 1);
} catch (Exception $ex) {
}
?>

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Projeto <?= htmlspecialchars($obj->pegarTitulo(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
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
        <h2><?= htmlspecialchars($obj->pegarTitulo(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
        <p>Por:
          <?php
          echo '<a href="perfil_usuario_visivel.php?id=' . (int) $obj->pegarDono()->pegarId()
            . '" id="nome_dono_projeto">'
            . htmlspecialchars($obj->pegarDono()->pegarNome(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</a>';
          ?>
        </p>
        <?php if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_id'] !== $obj->pegarDono()->pegarId()): ?>
          <button type="button" data-denunciar data-tipo="usuario"
            data-id="<?= (int) $obj->pegarDono()->pegarId() ?>">Denunciar usuário</button>
        <?php endif; ?>
        <p><?php echo "Nível: " . $obj->pegarNivel()->value; ?></p>
      </header>

      <section id="descricao">
        <h3>Descrição:</h3>
        <p>
          <?php
          echo nl2br(htmlspecialchars($obj->pegarDescricao(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
          ?>
        </p>
      </section>

      <section id="tecnologias">
        <h3>Tecnologias Utilizadas:</h3>
        <ul>
          <?php
          $tecnol = $obj->pegarTecnologias();
          foreach ($tecnol as $t) {
            echo '<li>' . htmlspecialchars($t->pegarNome(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</li>';
          }
          ?>
        </ul>
      </section>

      <section id="repositorio">
        <h3>Repositório:</h3>
        <p><a href="<?= htmlspecialchars($obj->pegarLinkRepositorio(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Acessar projeto</a></p>
      </section>

      <!-- Interações -->
      <section id="interacoes">
        <header>
          <h3>Interações</h3>
        </header>
        <div id="interacoes-container">
          <!-- Curtida -->
          <div id="curtir">
            <button type="button" id="coracao" <?php if ($avaliacao_usuario != null and $avaliacao_usuario->pegarCurtida()) echo "class=\"coracao\"" ?>php></button>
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
                  "<input type=\"radio\" name=\"estrela\" id=\"estrela1\" value=\"1\" />" .
                  "<label for=\"estrela1\">★</label>");
                ?>
              </div>
              <button type="button" id="avaliarProjeto">Avaliar</button>
              <p>Avaliação média: <?= htmlspecialchars((string) $mediaAvaliacao, ENT_QUOTES, 'UTF-8') ?>/5</p>
              <p id="mensagem-avaliacao" role="status" aria-live="polite"></p>
            </form>
          </div>
        </div>

        <div id="estatisticas-e-denunciar">
          <!-- Denunciar -->
          <div id="denunciar">
            <button type="button" data-denunciar data-tipo="projeto"
              data-id="<?= (int) $obj->pegarId() ?>">Denunciar Projeto</button>
          </div>
          <div id="estatisticas">
            <p>Visualizações: <?php echo $obj->pegarVisualizacoes(); ?></p>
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
        <?php if (isset($_SESSION['usuario_id']) && is_int($_SESSION['usuario_id'])): ?>
          <textarea id="comentario" name="comentario" rows="4" maxlength="500" placeholder="Escreva seu comentário..."></textarea>
          <button class="btn" type="button" id="publicarComentario">Publicar</button>
          <p id="mensagem-comentario" role="status" aria-live="polite"></p>
        <?php else: ?>
          <p><a href="../entrada/login.html">Entre na sua conta</a> para comentar.</p>
        <?php endif; ?>
      </section>
      <!-- Lista de comentários -->
      <section id="lista-comentarios">
        <?php
<<<<<<< HEAD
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
=======
        $comentarios = (new ComentarioService(new ComentarioDAO()))->listarComentariosDoProjeto($obj);
        if ($comentarios === null) {
          echo "Ninguém comentou nada :(";
        } else {
          foreach ($comentarios as $coment) {
            $idDonoComentario = $coment->pegarDono()->pegarId();
            $nomeDonoComentario = htmlspecialchars($coment->pegarDono()->pegarNome(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $conteudoComentario = htmlspecialchars($coment->pegarConteudo(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $dataComentario = htmlspecialchars($coment->pegarDataPostagem()->format('d/m/Y H:i'), ENT_QUOTES, 'UTF-8');
            echo '<article class="comentario">'
              . '<header><p><strong>' . $nomeDonoComentario . '</strong></p><p>Publicado em: ' . $dataComentario . '</p></header>'
              . '<section><p>' . nl2br($conteudoComentario) . '</p></section>'
              . '<footer><nav><ul>';
            if (isset($_SESSION['usuario_id']) && $_SESSION['usuario_id'] === $idDonoComentario) {
              echo '<li><button type="button" data-editar-comentario data-id="' . (int) $coment->pegarId()
                . '" data-conteudo="' . htmlspecialchars($coment->pegarConteudo(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . '">Editar</button></li>'
                . '<li><button type="button" data-excluir-comentario data-id="' . (int) $coment->pegarId()
                . '">Excluir</button></li>';
            }
            if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_id'] !== $idDonoComentario) {
              echo '<li><button type="button" data-denunciar data-tipo="comentario" data-id="'
                . (int) $coment->pegarId() . '">Denunciar comentário</button></li>';
            }
            echo '<li><a href="#">Responder</a></li></ul></nav></footer>';

            foreach ($coment->pegarFilhos() as $respostaComentario) {
              $idDonoResposta = $respostaComentario->pegarDono()->pegarId();
              $nomeDonoResposta = htmlspecialchars($respostaComentario->pegarDono()->pegarNome(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
              $conteudoResposta = htmlspecialchars($respostaComentario->pegarConteudo(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
              $dataResposta = htmlspecialchars($respostaComentario->pegarDataPostagem()->format('d/m/Y H:i'), ENT_QUOTES, 'UTF-8');
              echo '<article class="comentario resposta-comentario">'
                . '<header><p><strong>' . $nomeDonoResposta . '</strong></p><p>Publicado em: ' . $dataResposta . '</p></header>'
                . '<section><p>' . nl2br($conteudoResposta) . '</p></section>';
              if (isset($_SESSION['usuario_id']) && $_SESSION['usuario_id'] === $idDonoResposta) {
                echo '<footer><button type="button" data-editar-comentario data-id="' . (int) $respostaComentario->pegarId()
                  . '" data-conteudo="' . htmlspecialchars($respostaComentario->pegarConteudo(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                  . '">Editar</button> <button type="button" data-excluir-comentario data-id="'
                  . (int) $respostaComentario->pegarId() . '">Excluir</button></footer>';
              } else {
                echo '<footer><button type="button" data-denunciar data-tipo="comentario" data-id="'
                  . (int) $respostaComentario->pegarId() . '">Denunciar comentário</button></footer>';
              }
              echo '</article>';
            }

            echo '</article>';
          }
        }
>>>>>>> origin/joao-feature
        ?>
      </section>

    </section>
  </main>
  <!-- ================= FOOTER ================= -->
  <footer id="footer">
    DevShare - Sempre abertos à comunidade
  </footer>

  <p id="mensagem-denuncia" role="status" aria-live="polite"></p>
  <dialog id="dialogo-denuncia" aria-labelledby="titulo-dialogo-denuncia">
    <form id="formulario-denuncia">
      <h2 id="titulo-dialogo-denuncia">Denunciar conteúdo</h2>
      <p id="mensagem-envio-denuncia" role="status" aria-live="polite"></p>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="tipo">
      <input type="hidden" name="id">
      <label for="motivo-denuncia">Explique o motivo (até 100 caracteres)</label>
      <textarea id="motivo-denuncia" name="motivo" maxlength="100" required></textarea>
      <div>
        <button type="submit">Enviar denúncia</button>
        <button type="button" data-fechar-denuncia>Cancelar</button>
      </div>
    </form>
  </dialog>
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
<script src="../../assets/js/global/denuncias.js"></script>
<script>
  $("#avaliarProjeto").on("click", async function() {
    const nota = $("input[name=estrela]:checked").val();
    const mensagem = $("#mensagem-avaliacao");
    if (!nota) {
      mensagem.text("Selecione uma nota de 1 a 5.");
      return;
    }
    try {
      const response = await fetch("../../backend/controladores/avaliarProjeto.php", {
        method: "POST",
        headers: {"Content-Type": "application/json"},
        body: JSON.stringify({
          csrf_token: <?php echo json_encode($csrfToken); ?>,
          projeto_id: <?php echo $idProjeto; ?>,
          nota: Number(nota)
        })
      });
      const data = await response.json();
      if (!response.ok || !data.sucesso) throw new Error(data.mensagem || "Não foi possível salvar a avaliação.");
      mensagem.text(data.mensagem);
      setTimeout(() => location.reload(), 500);
    } catch (erro) {
      mensagem.text(erro.message || "Não foi possível salvar a avaliação.");
    }
  });

  async function gerenciarComentario(acao, id, conteudo = null) {
    const response = await fetch("../../backend/controladores/gerenciarComentario.php", {
      method: "POST",
      headers: {"Content-Type": "application/json"},
      body: JSON.stringify({
        csrf_token: <?php echo json_encode($csrfToken); ?>,
        acao, id, conteudo
      })
    });
    const data = await response.json();
    if (!response.ok || !data.sucesso) throw new Error(data.mensagem || "Não foi possível concluir a operação.");
    location.reload();
  }

  $("[data-editar-comentario]").on("click", async function() {
    const conteudo = prompt("Novo comentário:", $(this).data("conteudo"));
    if (conteudo === null) return;
    try {
      await gerenciarComentario("editar", Number($(this).data("id")), conteudo);
    } catch (erro) {
      alert(erro.message);
    }
  });

  $("[data-excluir-comentario]").on("click", async function() {
    if (!confirm("Excluir este comentário?")) return;
    try {
      await gerenciarComentario("excluir", Number($(this).data("id")));
    } catch (erro) {
      alert(erro.message);
    }
  });

  $("#publicarComentario").on("click", async function() {
    const texto = $("#comentario").val().trim();
    const mensagem = $("#mensagem-comentario");

    if (!texto) {
      mensagem.text("Escreva um comentário antes de publicar.");
      return;
    }

    try {
      const response = await fetch("../../backend/controladores/postarComentario.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json"
        },
        body: JSON.stringify({
<<<<<<< HEAD
          id_p: <?php echo intval($_GET["id"]); ?>,
          resposta: texto,
=======
          csrf_token: <?php echo json_encode($csrfToken); ?>,
          id_p: <?php echo intval($_GET["id"]); ?>,
          resposta: texto
>>>>>>> origin/joao-feature
        })
      });

      const data = await response.json();
      if (!response.ok || !data.sucesso) {
        throw new Error(data.mensagem || "Não foi possível publicar o comentário.");
      }

      location.reload();
    } catch (erro) {
      mensagem.text(erro.message || "Não foi possível publicar o comentário.");
    }
  });
</script>

</html>