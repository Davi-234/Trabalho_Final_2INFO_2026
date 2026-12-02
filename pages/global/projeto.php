<!doctype html>
<html lang="en">

<?php
require_once __DIR__ . '/../../backend/seguranca/sessao.php';
$csrfToken = pegarTokenDeSeguranca();

require_once __DIR__ . '/../../backend/dao/dao.php';
require_once __DIR__ . '/../../backend/servicos/service.php';
$projetoService = new ProjetoService(new ProjetoDAO());
$idProjeto = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($idProjeto === false || $idProjeto < 1) {
  http_response_code(404);
  exit('Projeto não encontrado.');
}
$obj = $projetoService->buscar($idProjeto);
if ($obj === null) {
  http_response_code(404);
  exit('Projeto não encontrado.');
}

$usuarioId = isset($_SESSION['usuario_id']) && is_int($_SESSION['usuario_id'])
  ? $_SESSION['usuario_id']
  : null;
$visitanteHash = hash(
  'sha256',
  $usuarioId !== null ? 'usuario:' . $usuarioId : 'sessao:' . session_id()
);
$visualizacoesPersistentes = $projetoService->registrarVisualizacao($idProjeto, $visitanteHash);
if ($visualizacoesPersistentes === null) {
  if (!isset($_SESSION['visualizacoes_projeto']) || !is_array($_SESSION['visualizacoes_projeto'])) {
    $_SESSION['visualizacoes_projeto'] = [];
  }
  if (!isset($_SESSION['visualizacoes_projeto'][$visitanteHash][$idProjeto])) {
    if (!(new ProjetoDAO())->aumentarVisualizacoes($idProjeto)) {
      throw new RuntimeException('Não foi possível registrar a visualização do projeto.');
    }
    $_SESSION['visualizacoes_projeto'][$visitanteHash][$idProjeto] = true;
  }
}
$obj = $projetoService->buscar($idProjeto);
if ($obj === null) {
  http_response_code(404);
  exit('Projeto não encontrado.');
}

$curtidaProjetoDAO = new CurtidaProjetoDAO();
$curtidasDisponiveis = $curtidaProjetoDAO->tabelaDisponivel();
$curtidas = $curtidasDisponiveis ? $curtidaProjetoDAO->contarCurtidasPorProjeto($idProjeto) : null;
$usuarioCurtiu = $curtidasDisponiveis && $usuarioId !== null
  && $curtidaProjetoDAO->usuarioCurtiuProjeto($idProjeto, $usuarioId);
$favoritos = 0;
$mediaAvaliacao = 0.0;
$notaDoUsuario = null;
$fusoHorarioExibicao = new DateTimeZone('America/Sao_Paulo');
try {
  $avaliacoes = (new AvaliacaoService(new AvaliacaoDAO()))->listarAvaliacoesDoProjeto($idProjeto);
  $somaAvaliacoes = 0;
  foreach ($avaliacoes as $a) {
    $somaAvaliacoes += $a->pegarNota();
    if ($usuarioId !== null && $a->pegarUsuario()->pegarId() === $usuarioId) {
      $notaDoUsuario = $a->pegarNota();
    }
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
        <li><a href="explorar.php">Explorar</a></li>
        <?php if (($_SESSION['usuario_tipo'] ?? null) === 'adm'): ?>
          <li><a href="../admin/analise_denuncias.html">Painel de denúncias</a></li>
        <?php endif; ?>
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
            <?php if (!$curtidasDisponiveis): ?>
              <button type="button" id="coracao" aria-label="Curtidas indisponíveis" disabled></button>
            <?php elseif ($usuarioId === null): ?>
              <a href="../entrada/login.html" id="coracao" aria-label="Entre na sua conta para curtir"
                title="Entre na sua conta para curtir"></a>
            <?php else: ?>
              <button
                type="button"
                id="coracao"
                class="<?= $usuarioCurtiu ? 'coracao' : '' ?>"
                aria-label="<?= $usuarioCurtiu ? 'Remover curtida' : 'Curtir projeto' ?>"
                aria-pressed="<?= $usuarioCurtiu ? 'true' : 'false' ?>"></button>
            <?php endif; ?>
            <p id="mensagem-curtida" role="status" aria-live="polite"></p>
          </div>

          <!-- Avaliação -->
          <div id="avaliacao">
            <form>
              <div class="rating">
                <?php
                for ($estrela = 5; $estrela >= 1; $estrela--) {
                  $selecionada = $notaDoUsuario === $estrela ? ' checked' : '';
                  echo '<input type="radio" name="estrela" id="estrela' . $estrela
                    . '" value="' . $estrela . '"' . $selecionada . ' />'
                    . '<label for="estrela' . $estrela . '">★</label>';
                }
                ?>
              </div>
              <button type="button" id="avaliarProjeto">
                <?= $notaDoUsuario !== null ? 'Atualizar avaliação' : 'Avaliar' ?>
              </button>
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
            <p>Curtidas: <span id="quantidade-curtidas"><?= $curtidas ?? 'indisponíveis' ?></span></p>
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
        $comentarios = (new ComentarioService(new ComentarioDAO()))->listarComentariosDoProjeto($obj);
        if ($comentarios === null) {
          echo "Ninguém comentou nada :(";
        } else {
          foreach ($comentarios as $coment) {
            $idDonoComentario = $coment->pegarDono()->pegarId();
            $nomeDonoComentario = htmlspecialchars($coment->pegarDono()->pegarNome(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $conteudoComentario = htmlspecialchars($coment->pegarConteudo(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $inicialComentario = preg_match('/^./u', $coment->pegarDono()->pegarNome(), $correspondenciaComentario)
              ? htmlspecialchars($correspondenciaComentario[0], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
              : '?';
            $dataComentarioObjeto = clone $coment->pegarDataPostagem();
            $dataComentarioObjeto->setTimezone($fusoHorarioExibicao);
            $dataComentario = htmlspecialchars($dataComentarioObjeto->format('d/m/Y H:i'), ENT_QUOTES, 'UTF-8');
            echo '<article class="comentario comentario-principal">'
              . '<header class="comentario-cabecalho">'
              . '<div class="comentario-identidade"><span class="comentario-avatar" aria-hidden="true">' . $inicialComentario . '</span>'
              . '<div><strong>' . $nomeDonoComentario . '</strong><time>' . $dataComentario . '</time></div></div>'
              . '</header>'
              . '<section class="comentario-corpo"><p>' . nl2br($conteudoComentario) . '</p>';
            $idComentario = (int) $coment->pegarId();
            if ($usuarioId !== null) {
              echo '<form class="form-resposta" id="form-resposta-' . $idComentario
                . '" data-form-resposta data-id="' . $idComentario . '" hidden>'
                . '<label for="texto-resposta-' . $idComentario . '">Sua resposta</label>'
                . '<textarea id="texto-resposta-' . $idComentario
                . '" maxlength="500" required></textarea>'
                . '<div><button type="submit">Publicar resposta</button>'
                . '<button type="button" data-cancelar-resposta>Cancelar</button></div>'
                . '<p data-mensagem-resposta role="status" aria-live="polite"></p>'
                . '</form>';
            }
            echo '</section><footer class="comentario-acoes"><nav><ul>';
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
            if ($usuarioId !== null) {
              echo '<li><button type="button" data-responder data-formulario="form-resposta-' . $idComentario
                . '" aria-controls="form-resposta-' . $idComentario
                . '" aria-expanded="false">Responder</button></li>';
            } else {
              echo '<li><a href="../entrada/login.html">Entre para responder</a></li>';
            }
            echo '</ul></nav></footer>';

            $respostas = $coment->pegarFilhos();
            if ($respostas !== []) {
              echo '<div class="respostas-comentario" role="list">'
                . '<h4>Respostas (' . count($respostas) . ')</h4>';
              foreach ($respostas as $respostaComentario) {
                $idDonoResposta = $respostaComentario->pegarDono()->pegarId();
                $nomeDonoResposta = htmlspecialchars($respostaComentario->pegarDono()->pegarNome(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $conteudoResposta = htmlspecialchars($respostaComentario->pegarConteudo(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $inicialResposta = preg_match('/^./u', $respostaComentario->pegarDono()->pegarNome(), $correspondenciaResposta)
                  ? htmlspecialchars($correspondenciaResposta[0], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                  : '?';
                $dataRespostaObjeto = clone $respostaComentario->pegarDataPostagem();
                $dataRespostaObjeto->setTimezone($fusoHorarioExibicao);
                $dataResposta = htmlspecialchars($dataRespostaObjeto->format('d/m/Y H:i'), ENT_QUOTES, 'UTF-8');
                echo '<article class="comentario resposta-comentario" role="listitem">'
                  . '<header class="comentario-cabecalho">'
                  . '<div class="comentario-identidade"><span class="comentario-avatar" aria-hidden="true">' . $inicialResposta . '</span>'
                  . '<div><strong>' . $nomeDonoResposta . '</strong><time>' . $dataResposta . '</time></div></div>'
                  . '</header>'
                  . '<section class="comentario-corpo"><p>' . nl2br($conteudoResposta) . '</p></section>';
                echo '<footer class="comentario-acoes"><nav><ul>';
                if (isset($_SESSION['usuario_id']) && $_SESSION['usuario_id'] === $idDonoResposta) {
                  echo '<li><button type="button" data-editar-comentario data-id="' . (int) $respostaComentario->pegarId()
                    . '" data-conteudo="' . htmlspecialchars($respostaComentario->pegarConteudo(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                    . '">Editar</button></li>'
                    . '<li><button type="button" data-excluir-comentario data-id="' . (int) $respostaComentario->pegarId()
                    . '">Excluir</button></li>';
                } else {
                  echo '<li><button type="button" data-denunciar data-tipo="comentario" data-id="'
                    . (int) $respostaComentario->pegarId() . '">Denunciar resposta</button></li>';
                }
                echo '</ul></nav></footer></article>';
              }
              echo '</div>';
            }

            echo '</article>';
          }
        }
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
  if ($("#coracao").is("button:enabled")) {
    $("#coracao").on("click", async function() {
      const botao = $(this);
      const mensagem = $("#mensagem-curtida");
      const curtir = botao.attr("aria-pressed") !== "true";
      botao.prop("disabled", true);
      mensagem.text("");

      try {
        const resposta = await fetch("../../backend/controladores/curtirProjeto.php", {
          method: "POST",
          headers: {"Content-Type": "application/json"},
          body: JSON.stringify({
            csrf_token: <?= json_encode($csrfToken) ?>,
            projeto_id: <?= json_encode($idProjeto) ?>,
            curtir
          })
        });
        const dados = await resposta.json();
        if (!resposta.ok || !dados.sucesso) {
          throw new Error(dados.mensagem || "Não foi possível atualizar a curtida.");
        }

        botao
          .toggleClass("coracao", dados.curtiu)
          .attr("aria-pressed", String(dados.curtiu))
          .attr("aria-label", dados.curtiu ? "Remover curtida" : "Curtir projeto");
        $("#quantidade-curtidas").text(dados.curtidas);
      } catch (erro) {
        mensagem.text(erro.message || "Não foi possível atualizar a curtida.");
      } finally {
        botao.prop("disabled", false);
      }
    });
  }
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

  document.querySelectorAll("[data-responder]").forEach(botao => {
    botao.addEventListener("click", () => {
      const formulario = document.getElementById(botao.dataset.formulario);
      if (!formulario) return;

      formulario.hidden = !formulario.hidden;
      botao.setAttribute("aria-expanded", String(!formulario.hidden));
      if (!formulario.hidden) {
        formulario.querySelector("textarea").focus();
      }
    });
  });

  document.querySelectorAll("[data-cancelar-resposta]").forEach(botao => {
    botao.addEventListener("click", () => {
      const formulario = botao.closest("[data-form-resposta]");
      formulario.reset();
      formulario.hidden = true;
      formulario.querySelector("[data-mensagem-resposta]").textContent = "";
      document.querySelector(`[data-formulario="${formulario.id}"]`)
        .setAttribute("aria-expanded", "false");
    });
  });

  document.querySelectorAll("[data-form-resposta]").forEach(formulario => {
    formulario.addEventListener("submit", async evento => {
      evento.preventDefault();
      const texto = formulario.querySelector("textarea").value.trim();
      const mensagem = formulario.querySelector("[data-mensagem-resposta]");
      const botaoEnviar = formulario.querySelector('button[type="submit"]');
      if (!texto) {
        mensagem.textContent = "Escreva uma resposta antes de publicar.";
        return;
      }

      botaoEnviar.disabled = true;
      mensagem.textContent = "Publicando resposta...";
      try {
        const resposta = await fetch("../../backend/controladores/postarComentario.php", {
          method: "POST",
          headers: {"Content-Type": "application/json"},
          body: JSON.stringify({
            csrf_token: <?= json_encode($csrfToken) ?>,
            id_p: <?= json_encode($idProjeto) ?>,
            resposta: texto,
            comentario_pai_id: Number(formulario.dataset.id)
          })
        });
        const dados = await resposta.json();
        if (!resposta.ok || !dados.sucesso) {
          throw new Error(dados.mensagem || "Não foi possível publicar a resposta.");
        }
        location.reload();
      } catch (erro) {
        mensagem.textContent = erro.message || "Não foi possível publicar a resposta.";
      } finally {
        botaoEnviar.disabled = false;
      }
    });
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
          csrf_token: <?php echo json_encode($csrfToken); ?>,
          id_p: <?php echo intval($_GET["id"]); ?>,
          resposta: texto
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