<?php
// Página dinâmica de exploração: prepara a sessão e troca opções pela conta atual.
require_once __DIR__ . '/../../backend/seguranca/sessao.php';
iniciarSessaoProtegida();

$usuarioLogado = isset($_SESSION['usuario_id']) && is_int($_SESSION['usuario_id']);
$ehAdministrador = ($_SESSION['usuario_tipo'] ?? null) === 'adm';
$csrfToken = $usuarioLogado ? pegarTokenDeSeguranca() : '';
?>
<!doctype html>
<html lang="pt-BR">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>Explorar Projetos</title>

  <link rel="stylesheet" href="../../assets/css/global/explorar.css">
  <link rel="stylesheet" href="../../assets/css/utilidades/estrela.css">
  <link rel="stylesheet" href="../../assets/css/utilidades/estilo_principal.css">
  <link rel="stylesheet" href="../../assets/css/utilidades/header.css">
  <link rel="stylesheet" href="../../assets/css/utilidades/projetos.css">

  <link rel="icon" type="image/png" href="../../assets/images/logo.png">
</head>

<body>

  <!-- ================= HEADER ================= -->

  <header>

    <div id="logo-container">

      <h1>
        <span>
          <img src="../../assets/images/logo.png" alt="Logo do DevShare" id="logo">
        </span>

        DevShare
      </h1>

      <p>
        Compartilhe, avalie e evolua projetos com a comunidade
      </p>

    </div>

    <nav>
      <ul>
        <li><a href="../usuario/home.php">Home</a></li>
        <?php if ($ehAdministrador): ?>
          <li><a href="../admin/analise_denuncias.html">Painel de denúncias</a></li>
        <?php endif; ?>
        <?php if ($usuarioLogado): ?>
          <li>
            <form action="../../backend/controladores/logout.php" method="post">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
              <button type="submit">Sair</button>
            </form>
          </li>
        <?php else: ?>
          <li><a href="../entrada/login.html">Login</a></li>
          <li><a href="../entrada/cadastro.html">Cadastro</a></li>
        <?php endif; ?>
      </ul>
    </nav>

  </header>


  <!-- ================= MAIN ================= -->

  <main>

    <!-- ================= BUSCA ================= -->

    <section id="busca">

      <header>

        <h2>Explorar Projetos</h2>

        <p>
          Encontre projetos por tecnologia, nível ou popularidade
        </p>

      </header>


      <div id="buscador">

        <form action="#" method="get">

          <label for="palavra-chave" class="visually-hidden">Buscar projetos</label>

          <input type="text" id="palavra-chave" name="q" placeholder="Busque por projeto, tecnologia ou palavra-chave...">

          <button type="submit">
            Pesquisar
          </button>

        </form>

        <button type="button" id="toggle-filtros" aria-controls="filtros-container" aria-expanded="false">
          Mostrar filtros
        </button>

      </div>

    </section>


    <!-- ================= CONTEÚDO ================= -->

    <div id="conteudo">

      <section id="resultados">


        <!-- ================= FILTROS ================= -->

        <div id="filtros-container" hidden>

          <div id="filtros">

            <form action="#" method="post">

              <fieldset>

                <legend>
                  Filtrar Projetos
                </legend>


                <!-- Nível -->

                <label for="nivel">
                  Nível
                </label>

                <select id="nivel" name="nivel">

                  <option value="">
                    Todos
                  </option>

                  <option value="iniciante">
                    Iniciante
                  </option>

                  <option value="intermediario">
                    Intermediário
                  </option>

                  <option value="avancado">
                    Avançado
                  </option>

                </select>


                <!-- Status -->

                <label for="status">
                  Status do projeto
                </label>

                <select id="status" name="status">
                  <option value="">Todos</option>
                  <option value="em_desenvolvimento">Em desenvolvimento</option>
                  <option value="completo">Concluído</option>
                  <option value="pausado">Pausado</option>
                </select>


                <!-- Tecnologias -->

                <label for="tecnologias">
                  Tecnologias
                </label>

                <input type="text" id="tecnologias" name="tecnologias" placeholder="Ex: HTML, Java, React">


                <!-- Ordenação -->

                <label for="ordenar">
                  Ordenar por
                </label>

                <select id="ordenar" name="ordenar">

                  <option value="recentes">
                    Mais recentes
                  </option>

                  <option value="views">
                    Mais vistos
                  </option>

                  <option value="avaliacao" selected>
                    Mais bem avaliados
                  </option>

                  <option value="comentarios">
                    Mais comentados
                  </option>

                </select>


                <!-- Inverter -->

                <label for="inverter">
                  Inverter
                </label>

                <input type="checkbox" name="inverter" id="inverter" style="width:auto;">


                <button type="submit">
                  Aplicar Filtros
                </button>

              </fieldset>

            </form>

          </div>

        </div>


        <!-- ================= RESULTADOS ================= -->

        <div id="lista-projetos">

          <header id="resultados-header">

            <h2>
              Resultados
            </h2>

          </header>

          <div id="projetos">
          </div>

        </div>


        <!-- ================= PAGINAÇÃO ================= -->

        <nav aria-label="Navegação das páginas" id="navegacao-paginacao">

          <ul class="pagination" id="paginacao">
          </ul>

        </nav>


      </section>

    </div>

  </main>


  <!-- ================= FOOTER ================= -->

  <footer id="footer">

    DevShare - Sempre abertos à comunidade

  </footer>


  <!-- ================= JAVASCRIPT ================= -->

  <script src="../../assets/js/jquery.js"></script>
  <script src="../../assets/js/global/explorar.js"></script>

</body>

</html>