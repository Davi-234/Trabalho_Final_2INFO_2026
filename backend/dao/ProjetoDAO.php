<?php

require_once __DIR__ . '/../modelos/model.php';
require_once __DIR__ . '/../configuracao/conexao.php';
require_once __DIR__ . '/CurtidaProjetoDAO.php';

class ProjetoDAO
{
    public function registrarVisualizacaoUnica(int $projetoId, string $visitanteHash): ?bool
    {
        global $conn;

        if ($projetoId <= 0 || !preg_match('/^[a-f0-9]{64}$/', $visitanteHash)) {
            throw new InvalidArgumentException('Dados de visualização inválidos.');
        }

        try {
            $stmt = $conn->prepare(
                'INSERT INTO projeto_visualizacao (projeto_id, visitante_hash)
                 VALUES (?, ?)'
            );
        } catch (mysqli_sql_exception $erro) {
            if ($erro->getCode() === 1146) {
                return null;
            }
            throw $erro;
        }
        if (!$stmt) {
            if ($conn->errno === 1146) {
                return null;
            }
            throw new RuntimeException('Não foi possível preparar o registro da visualização.');
        }

        $stmt->bind_param('is', $projetoId, $visitanteHash);
        $transacaoIniciada = false;
        try {
            if (!$conn->begin_transaction()) {
                throw new RuntimeException('Não foi possível iniciar o registro da visualização.');
            }
            $transacaoIniciada = true;
            try {
                $inserido = $stmt->execute();
            } catch (mysqli_sql_exception $erro) {
                if ($erro->getCode() === 1062) {
                    $conn->rollback();
                    $transacaoIniciada = false;
                    $stmt->close();
                    $stmt = null;
                    return false;
                }
                throw $erro;
            }

            if (!$inserido) {
                $duplicado = $stmt->errno === 1062;
                $stmt->close();
                $stmt = null;
                $conn->rollback();
                $transacaoIniciada = false;
                if ($duplicado) {
                    return false;
                }
                throw new RuntimeException('Não foi possível registrar a visualização.');
            }
            $stmt->close();
            $stmt = null;

            $stmt = $conn->prepare(
                'UPDATE projeto
                 SET views = views + 1
                 WHERE id = ? AND visibilidade = 1'
            );
            if (!$stmt) {
                throw new RuntimeException('Não foi possível atualizar as visualizações.');
            }
            $stmt->bind_param('i', $projetoId);
            if (!$stmt->execute() || $stmt->affected_rows !== 1) {
                $stmt->close();
                $stmt = null;
                throw new RuntimeException('Não foi possível atualizar as visualizações.');
            }
            $stmt->close();
            $stmt = null;
            if (!$conn->commit()) {
                throw new RuntimeException('Não foi possível concluir o registro da visualização.');
            }
            $transacaoIniciada = false;
            return true;
        } catch (Throwable $erro) {
            if ($stmt instanceof mysqli_stmt) {
                $stmt->close();
            }
            if ($transacaoIniciada) {
                $conn->rollback();
            }
            throw $erro;
        }
    }

    public function aumentarVisualizacoes(int $projetoId): bool
    {
        global $conn;

        $stmt = $conn->prepare(
            'UPDATE projeto SET views = views + 1
             WHERE id = ? AND visibilidade = 1'
        );
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('i', $projetoId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /**
     * Verifica se o usuário já possui outro projeto com esse nome.
     * A edição pode ignorar o próprio projeto na verificação.
     */
    public function nomeJaExisteParaUsuario(string $nome, int $usuarioId, ?int $projetoIdExcluir = null): bool
    {
        global $conn;

        $sql = 'SELECT 1 FROM projeto WHERE nome = ? AND usuario_id = ?';
        if ($projetoIdExcluir !== null) {
            $sql .= ' AND id <> ?';
        }
        $sql .= ' LIMIT 1';

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Não foi possível validar o nome do projeto.');
        }

        if ($projetoIdExcluir === null) {
            $stmt->bind_param('si', $nome, $usuarioId);
        } else {
            $stmt->bind_param('sii', $nome, $usuarioId, $projetoIdExcluir);
        }

        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível validar o nome do projeto.');
        }

        $existe = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $existe;
    }

    /**
     * Lista projetos públicos filtrados, ordenados e paginados.
     * Retorna projetos e metadados de paginação no formato usado pelo controller.
     */
    public function listarProjetosPublicos(
        string $busca,
        string $nivel,
        string $status,
        string $tecnologias,
        int $pagina,
        string $ordenar,
        bool $inverter
    ): array {
        $filtros = $this->criarFiltrosPublicos($busca, $nivel, $status, $tecnologias);
        $total = $this->contarProjetosPublicos($filtros);
        $curtidasDisponiveis = (new CurtidaProjetoDAO())->tabelaDisponivel();

        $porPagina = 10;
        $totalPaginas = max(1, (int) ceil($total / $porPagina));
        $pagina = min($pagina, $totalPaginas);
        $offset = ($pagina - 1) * $porPagina;

        $projetos = $this->buscarPaginaProjetosPublicos(
            $filtros,
            $porPagina,
            $offset,
            $ordenar,
            $inverter,
            $curtidasDisponiveis
        );

        return [
            'projetos' => $projetos,
            'pagina' => $pagina,
            'totalPaginas' => $totalPaginas,
            'curtidasDisponiveis' => $curtidasDisponiveis,
        ];
    }

    /**
     * Monta filtros SQL fixos e valores separados para consultas preparadas.
     *
     * @return array{where: string, valores: array, tipos: string}
     */
    private function criarFiltrosPublicos(
        string $busca,
        string $nivel,
        string $status,
        string $tecnologias
    ): array {
        $condicoes = ['p.visibilidade = 1'];
        $valores = [];
        $tipos = '';

        if ($busca !== '') {
            $condicoes[] = '(p.nome LIKE ? OR p.descricao LIKE ?)';
            $termoBusca = '%' . $busca . '%';
            $valores[] = $termoBusca;
            $valores[] = $termoBusca;
            $tipos .= 'ss';
        }
        if ($nivel !== '') {
            $condicoes[] = 'p.nivel = ?';
            $valores[] = $nivel;
            $tipos .= 's';
        }
        if ($status !== '') {
            $condicoes[] = 'p.status = ?';
            $valores[] = $status;
            $tipos .= 's';
        }
        if ($tecnologias !== '') {
            $condicoes[] = 'EXISTS (
                SELECT 1
                FROM projeto_tecnologia pt
                INNER JOIN tecnologia t ON t.id = pt.tecnologias_id
                WHERE pt.projeto_id = p.id AND t.nome LIKE ?
            )';
            $valores[] = '%' . $tecnologias . '%';
            $tipos .= 's';
        }

        return [
            'where' => implode(' AND ', $condicoes),
            'valores' => $valores,
            'tipos' => $tipos,
        ];
    }

    /** Conta os projetos correspondentes aos filtros antes de calcular as páginas. */
    private function contarProjetosPublicos(array $filtros): int
    {
        global $conn;

        $stmt = $conn->prepare(
            "SELECT COUNT(*) AS total FROM projeto p WHERE {$filtros['where']}"
        );
        if (!$stmt) {
            throw new RuntimeException('Não foi possível preparar a busca de projetos.');
        }

        $valores = $filtros['valores'];
        $this->prepararValores($stmt, $filtros['tipos'], $valores);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível contar os projetos.');
        }

        $total = (int) $stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();
        return $total;
    }

    /**
     * Busca uma página de projetos. O nome da coluna vem de uma lista permitida,
     * pois nomes de coluna e direção SQL não podem ser enviados como parâmetros.
     */
    private function buscarPaginaProjetosPublicos(
        array $filtros,
        int $porPagina,
        int $offset,
        string $ordenar,
        bool $inverter,
        bool $curtidasDisponiveis
    ): array {
        global $conn;

        $colunasOrdenacao = [
            'recentes' => 'p.data_criacao',
            'views' => 'p.views',
            'avaliacao' => 'COALESCE(a.avaliacao, 0)',
            'comentarios' => 'COALESCE(c.comentarios, 0)',
        ];
        if (!isset($colunasOrdenacao[$ordenar])) {
            throw new InvalidArgumentException('Critério de ordenação inválido.');
        }

        $direcao = $inverter ? 'ASC' : 'DESC';
        $valoresPagina = [...$filtros['valores'], $porPagina, $offset];
        $tiposPagina = $filtros['tipos'] . 'ii';
        $selectCurtidas = $curtidasDisponiveis
            ? 'COALESCE(cp.curtidas, 0) AS curtidas'
            : 'NULL AS curtidas';
        $joinCurtidas = $curtidasDisponiveis
            ? 'LEFT JOIN (
                    SELECT projeto_id, COUNT(*) AS curtidas
                    FROM curtida_projeto
                    GROUP BY projeto_id
                ) cp ON cp.projeto_id = p.id'
            : '';

        $sql = "SELECT
                    p.id,
                    p.nome,
                    p.descricao,
                    p.views,
                    {$selectCurtidas},
                    COALESCE(c.comentarios, 0) AS comentarios,
                    COALESCE(a.avaliacao, 0) AS avaliacao
                FROM projeto p
                {$joinCurtidas}
                LEFT JOIN (
                    SELECT projeto_id, COUNT(*) AS comentarios
                    FROM comentario
                    GROUP BY projeto_id
                ) c ON c.projeto_id = p.id
                LEFT JOIN (
                    SELECT projeto_id, AVG(nota) AS avaliacao
                    FROM avaliacao
                    GROUP BY projeto_id
                ) a ON a.projeto_id = p.id
                WHERE {$filtros['where']}
                ORDER BY {$colunasOrdenacao[$ordenar]} $direcao, p.id DESC
                LIMIT ? OFFSET ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Não foi possível preparar a listagem de projetos.');
        }
        $this->prepararValores($stmt, $tiposPagina, $valoresPagina);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível carregar os projetos.');
        }

        $projetos = [];
        $resultado = $stmt->get_result();
        while ($linha = $resultado->fetch_assoc()) {
            $projetos[] = $this->montarResumoProjetoPublico($linha);
        }
        $stmt->close();

        return $projetos;
    }

    /** Converte os valores do banco para o formato usado pelas telas públicas. */
    private function montarResumoProjetoPublico(array $linha): array
    {
        return [
            'id' => (int) $linha['id'],
            'nome' => $linha['nome'],
            'descricao' => $linha['descricao'],
            'views' => (int) $linha['views'],
            'curtidas' => $linha['curtidas'] === null ? null : (int) $linha['curtidas'],
            'comentarios' => (int) $linha['comentarios'],
            'avaliacao' => round((float) $linha['avaliacao'], 1),
        ];
    }

    /**
     * Lista os dados resumidos dos projetos pertencentes ao usuário informado.
     */
    public function listarProjetosDoUsuario(int $usuarioId): array
    {
        global $conn;

        $stmt = $conn->prepare(
            'SELECT id, nome, descricao, visibilidade, views
             FROM projeto
             WHERE usuario_id = ?
             ORDER BY data_criacao DESC, id DESC'
        );
        if (!$stmt) {
            throw new RuntimeException('Não foi possível preparar a listagem dos projetos.');
        }
        $stmt->bind_param('i', $usuarioId);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível carregar os projetos da conta.');
        }

        $projetos = [];
        $resultado = $stmt->get_result();
        while ($linha = $resultado->fetch_assoc()) {
            $projetos[] = [
                'id' => (int) $linha['id'],
                'nome' => $linha['nome'],
                'descricao' => $linha['descricao'],
                'visibilidade' => (bool) $linha['visibilidade'],
                'views' => (int) $linha['views'],
            ];
        }
        $stmt->close();
        return $projetos;
    }

    /**
     * Lista os dados resumidos dos projetos públicos de um usuário.
     */
    public function listarProjetosPublicosDoUsuario(int $usuarioId): array
    {
        global $conn;

        $curtidasDisponiveis = (new CurtidaProjetoDAO())->tabelaDisponivel();
        $selectCurtidas = $curtidasDisponiveis
            ? 'COALESCE(cp.curtidas, 0) AS curtidas'
            : 'NULL AS curtidas';
        $joinCurtidas = $curtidasDisponiveis
            ? 'LEFT JOIN (
                    SELECT projeto_id, COUNT(*) AS curtidas
                    FROM curtida_projeto
                    GROUP BY projeto_id
                ) cp ON cp.projeto_id = p.id'
            : '';

        $stmt = $conn->prepare(
            "SELECT
                p.id,
                p.nome,
                p.descricao,
                p.views,
                {$selectCurtidas},
                COALESCE(c.comentarios, 0) AS comentarios,
                COALESCE(a.avaliacao, 0) AS avaliacao
             FROM projeto p
             {$joinCurtidas}
             LEFT JOIN (
                SELECT projeto_id, COUNT(*) AS comentarios
                FROM comentario
                GROUP BY projeto_id
             ) c ON c.projeto_id = p.id
             LEFT JOIN (
                SELECT projeto_id, AVG(nota) AS avaliacao
                FROM avaliacao
                GROUP BY projeto_id
             ) a ON a.projeto_id = p.id
             WHERE p.usuario_id = ? AND p.visibilidade = 1
             ORDER BY p.data_criacao DESC, p.id DESC"
        );
        if (!$stmt) {
            throw new RuntimeException('Não foi possível preparar a listagem dos projetos públicos.');
        }

        $stmt->bind_param('i', $usuarioId);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível carregar os projetos públicos.');
        }

        $projetos = [];
        $resultado = $stmt->get_result();
        while ($linha = $resultado->fetch_assoc()) {
            $projetos[] = [
                'id' => (int) $linha['id'],
                'nome' => $linha['nome'],
                'descricao' => $linha['descricao'],
                'views' => (int) $linha['views'],
                'curtidas' => $linha['curtidas'] === null ? null : (int) $linha['curtidas'],
                'comentarios' => (int) $linha['comentarios'],
                'avaliacao' => round((float) $linha['avaliacao'], 1),
            ];
        }
        $stmt->close();
        return $projetos;
    }

    /**
     * Busca o projeto pelo link apenas se ele estiver público.
     * Retorna o objeto completo ou null se não existir/não estiver visível.
     */
    public function buscarProjetoPublico(int|string $identificador): ?Projeto
    {
        global $conn;
        $sql = (is_string($identificador)) ? 'SELECT id FROM projeto WHERE link_repositorio = ? AND visibilidade = 1' :
            'SELECT id FROM projeto WHERE id = ? AND visibilidade = 1';

        $stmt = $conn->prepare(
            $sql
        );
        if (!$stmt) {
            throw new RuntimeException('Não foi possível buscar o projeto.');
        }
        $stmt->bind_param('s', $identificador);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível buscar o projeto.');
        }
        $linha = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$linha) {
            return null;
        }

        $projeto = $this->buscar((int) $linha['id']);
        return $projeto !== null && $projeto->ehPublico() ? $projeto : null;
    }

    /**
     * Busca um projeto somente quando seu ID e o ID do dono correspondem.
     */
    public function buscarDoUsuario(int $projetoId, int $usuarioId): ?Projeto
    {
        global $conn;

        $stmt = $conn->prepare(
            'SELECT id FROM projeto WHERE id = ? AND usuario_id = ?'
        );
        if (!$stmt) {
            throw new RuntimeException('Não foi possível buscar o projeto.');
        }
        $stmt->bind_param('ii', $projetoId, $usuarioId);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível buscar o projeto.');
        }
        $linha = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $linha ? $this->buscar((int) $linha['id']) : null;
    }

    /**
     * Exclui um projeto apenas se pertencer ao usuário informado.
     * Retorna false se nenhum projeto correspondente foi removido.
     */
    public function apagarDoUsuario(int $projetoId, int $usuarioId): bool
    {
        global $conn;

        $stmt = $conn->prepare(
            'DELETE FROM projeto WHERE id = ? AND usuario_id = ?'
        );
        if (!$stmt) {
            throw new RuntimeException('Não foi possível preparar a exclusão do projeto.');
        }
        $stmt->bind_param('ii', $projetoId, $usuarioId);
        $executado = $stmt->execute();
        $removido = $executado && $stmt->affected_rows > 0;
        $stmt->close();
        return $removido;
    }

    /**
     * Atualiza campos e relacionamentos de um projeto pertencente ao usuário.
     */
    public function atualizarDoUsuario(int $projetoId, int $usuarioId, array $valores): bool
    {
        return $this->executarAtualizacao($projetoId, $valores, $usuarioId);
    }

    /**
     * Vincula dinamicamente valores a um statement usando os tipos do mysqli.
     * Recebe os valores por referência porque bind_param exige essa forma.
     */
    private function prepararValores(mysqli_stmt $stmt, string $tipos, array &$valores): void
    {
        if ($tipos === '') {
            return;
        }

        $argumentos = [$tipos];
        foreach ($valores as &$valor) {
            $argumentos[] = &$valor;
        }
        if (!call_user_func_array([$stmt, 'bind_param'], $argumentos)) {
            $stmt->close();
            throw new RuntimeException('Não foi possível vincular os filtros da busca.');
        }
    }

    private function salvarLigacoesDoProjeto(
        int $projetoId,
        array $itens,
        string $tabela,
        string $tabelaRelacao,
        string $colunaRelacao
    ): bool {
        global $conn;

        $stmtItem = $conn->prepare(
            "INSERT INTO $tabela (nome)
             VALUES (?)
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)"
        );

        $stmtRelacao = $conn->prepare(
            "INSERT IGNORE INTO $tabelaRelacao (projeto_id, $colunaRelacao)
             VALUES (?, ?)"
        );

        if (!$stmtItem || !$stmtRelacao) {
            if ($stmtItem) $stmtItem->close();
            if ($stmtRelacao) $stmtRelacao->close();
            return false;
        }

        foreach ($itens as $item) {
            if (!is_object($item) || !method_exists($item, 'pegarNome')) {
                $stmtItem->close();
                $stmtRelacao->close();
                return false;
            }

            $nome = $item->pegarNome();
            $stmtItem->bind_param('s', $nome);

            if (!$stmtItem->execute()) {
                $stmtItem->close();
                $stmtRelacao->close();
                return false;
            }

            // LAST_INSERT_ID(id) devolve o ID existente em caso de duplicidade.
            $itemId = (int) $conn->insert_id;

            $stmtRelacao->bind_param('ii', $projetoId, $itemId);

            if (!$stmtRelacao->execute()) {
                $stmtItem->close();
                $stmtRelacao->close();
                return false;
            }
        }

        $stmtItem->close();
        $stmtRelacao->close();

        return true;
    }

    /**
     * Insere um projeto e suas tags/tecnologias em uma única transação.
     * Retorna false e desfaz tudo se qualquer parte da operação falhar.
     */
    public function adicionar(Projeto $projeto): bool
    {
        global $conn;

        $conn->begin_transaction();

        try {
            $stmt = $conn->prepare(
                'INSERT INTO projeto
                (visibilidade, data_criacao, descricao, nome, status, nivel,
                 imagem_projeto, views, link_repositorio, usuario_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );

            if (!$stmt) {
                throw new RuntimeException($conn->error);
            }

            $visibilidade = $projeto->ehPublico() ? 1 : 0;
            $data = $projeto->pegarDataCriacao()->format('Y-m-d H:i:s');
            $descricao = $projeto->pegarDescricao();
            $nome = $projeto->pegarTitulo();
            $status = $projeto->pegarStatus()->value;
            $nivel = $projeto->pegarNivel()->value;
            $imagem = $projeto->pegarImagemDoProjeto();
            $views = $projeto->pegarVisualizacoes();
            $link = $projeto->pegarLinkRepositorio();
            $usuarioId = $projeto->pegarDono()->pegarId();

            $stmt->bind_param(
                'issssssisi',
                $visibilidade,
                $data,
                $descricao,
                $nome,
                $status,
                $nivel,
                $imagem,
                $views,
                $link,
                $usuarioId
            );

            if (!$stmt->execute()) {
                throw new RuntimeException($stmt->error);
            }

            $projetoId = (int) $conn->insert_id;
            $stmt->close();

            if (!$this->salvarLigacoesDoProjeto(
                $projetoId,
                $projeto->pegarTags(),
                'tag',
                'projeto_tag',
                'tag_id'
            )) {
                throw new RuntimeException('Falha ao salvar tags.');
            }

            if (!$this->salvarLigacoesDoProjeto(
                $projetoId,
                $projeto->pegarTecnologias(),
                'tecnologia',
                'projeto_tecnologia',
                'tecnologias_id'
            )) {
                throw new RuntimeException('Falha ao salvar tecnologias.');
            }

            $conn->commit();
            return true;
        } catch (Throwable $e) {
            $conn->rollback();
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Busca um projeto por link (string) ou ID (int), carregando dono e relações.
     * Retorna null quando o projeto ou algum dado essencial não é encontrado.
     */
    public function buscar(string|int $identificador): ?Projeto
    {
        global $conn;

        $stmt = is_string($identificador)
            ? $conn->prepare('SELECT * FROM projeto WHERE link_repositorio = ?')
            : $conn->prepare('SELECT * FROM projeto WHERE id = ?');

        if (!$stmt) {
            return null;
        }

        $tipo = is_string($identificador) ? 's' : 'i';
        $stmt->bind_param($tipo, $identificador);

        if (!$stmt->execute()) {
            $stmt->close();
            return null;
        }

        $dados = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$dados) {
            return null;
        }

        $id = (int) $dados['id'];
        $dono = (new UsuarioDAO())->buscar((int) $dados['usuario_id']);

        if (!$dono) {
            return null;
        }

        $tags = $this->listarTagsDoProjeto($id);
        $tecnologias = $this->listarTecnologiasDoProjeto($id);
        if ($tags === null || $tecnologias === null) {
            return null;
        }

        $projeto = new Projeto(
            $dados['nome'],
            $dados['descricao'],
            $dados['link_repositorio'],
            (bool) $dados['visibilidade'],
            $dono,
            new DateTime($dados['data_criacao']),
            StatusProjeto::from($dados['status']),
            NivelProjeto::from($dados['nivel']),
            $dados['imagem_projeto'],
            $tecnologias,
            $tags,
            $id
        );

        $projeto->mudarVisualizacoes((int) $dados['views']);

        if (!empty($dados['data_atualizacao'])) {
            $projeto->mudarDataAtualizacao(
                new DateTime($dados['data_atualizacao'])
            );
        }

        return $projeto;
    }

    /** Carrega as tags ligadas ao projeto; null indica erro de consulta. */
    private function listarTagsDoProjeto(int $projetoId): ?array
    {
        global $conn;

        $stmt = $conn->prepare(
            'SELECT t.id, t.nome
             FROM tag t
             INNER JOIN projeto_tag pt ON pt.tag_id = t.id
             WHERE pt.projeto_id = ?'
        );
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $projetoId);
        if (!$stmt->execute()) {
            $stmt->close();
            return null;
        }

        $tags = [];
        $resultado = $stmt->get_result();
        while ($linha = $resultado->fetch_assoc()) {
            $tags[] = new Tag($linha['nome'], (int) $linha['id']);
        }
        $stmt->close();

        return $tags;
    }

    /** Carrega as tecnologias ligadas ao projeto; null indica erro de consulta. */
    private function listarTecnologiasDoProjeto(int $projetoId): ?array
    {
        global $conn;

        $stmt = $conn->prepare(
            'SELECT t.id, t.nome
             FROM tecnologia t
             INNER JOIN projeto_tecnologia pt
                 ON pt.tecnologias_id = t.id
             WHERE pt.projeto_id = ?'
        );
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $projetoId);
        if (!$stmt->execute()) {
            $stmt->close();
            return null;
        }

        $tecnologias = [];
        $resultado = $stmt->get_result();
        while ($linha = $resultado->fetch_assoc()) {
            $tecnologias[] = new Tecnologia($linha['nome'], (int) $linha['id']);
        }
        $stmt->close();

        return $tecnologias;
    }

    /**
     * Atualiza campos e relações do projeto sem exigir uma verificação de dono.
     * Para alterações de usuário, prefira atualizarDoUsuario().
     */
    public function atualizar(string|int $identificador, array $valores): bool
    {
        return $this->executarAtualizacao($identificador, $valores, null);
    }

    /**
     * Separa os campos simples das listas de tags e tecnologias.
     *
     * @return array{sets: array, params: array, tipos: string, tags: ?array, tecnologias: ?array}
     */
    private function separarCamposDaAtualizacao(array $valores): array
    {
        $permitidas = [
            'visibilidade' => 'visibilidade',
            'descricao' => 'descricao',
            'nome' => 'nome',
            'titulo' => 'nome',
            'status' => 'status',
            'nivel' => 'nivel',
            'imagem_projeto' => 'imagem_projeto',
            'views' => 'views',
            'link_repositorio' => 'link_repositorio',
        ];

        $sets = [];
        $params = [];
        $tipos = '';
        $tags = null;
        $tecnologias = null;

        foreach ($valores as $atributo => $valor) {
            if ($atributo === 'tags') {
                $tags = $valor;
                continue;
            }
            if ($atributo === 'tecnologias') {
                $tecnologias = $valor;
                continue;
            }
            if (!isset($permitidas[$atributo])) {
                continue;
            }

            if ($valor instanceof BackedEnum) {
                $valor = $valor->value;
            }
            if ($atributo === 'visibilidade' || $atributo === 'views') {
                $valor = (int) $valor;
                $tipos .= 'i';
            } else {
                $tipos .= 's';
            }

            $sets[] = $permitidas[$atributo] . ' = ?';
            $params[] = $valor;
        }

        return compact('sets', 'params', 'tipos', 'tags', 'tecnologias');
    }

    /**
     * Executa a atualização comum; quando recebe usuário, restringe a operação ao dono.
     * Campos e relações são gravados dentro da mesma transação.
     */
    private function executarAtualizacao(string|int $identificador, array $valores, ?int $usuarioId): bool
    {
        global $conn;

        $campos = $this->separarCamposDaAtualizacao($valores);
        $sets = $campos['sets'];
        $params = $campos['params'];
        $tipos = $campos['tipos'];
        $tags = $campos['tags'];
        $tecnologias = $campos['tecnologias'];

        if (!$sets && $tags === null && $tecnologias === null) {
            return false;
        }

        $colunaId = is_string($identificador) ? 'link_repositorio' : 'id';
        $tipoId = is_string($identificador) ? 's' : 'i';
        $condicaoUsuario = $usuarioId === null ? '' : ' AND usuario_id = ?';

        $conn->begin_transaction();

        try {
            if ($sets) {
                $params[] = $identificador;
                $tipos .= $tipoId;
                if ($usuarioId !== null) {
                    $params[] = $usuarioId;
                    $tipos .= 'i';
                }

                $stmt = $conn->prepare(
                    'UPDATE projeto SET ' . implode(', ', $sets) .
                        " WHERE $colunaId = ?$condicaoUsuario"
                );

                if (!$stmt) {
                    throw new RuntimeException($conn->error);
                }

                $bind = [$tipos];
                foreach ($params as &$valor) {
                    $bind[] = &$valor;
                }

                if (
                    !call_user_func_array([$stmt, 'bind_param'], $bind)
                    || !$stmt->execute()
                ) {
                    throw new RuntimeException($stmt->error);
                }

                $stmt->close();
            }

            $stmt = $conn->prepare(
                "SELECT id FROM projeto WHERE $colunaId = ?$condicaoUsuario"
            );

            if (!$stmt) throw new RuntimeException($conn->error);

            if ($usuarioId === null) {
                $stmt->bind_param($tipoId, $identificador);
            } else {
                $stmt->bind_param($tipoId . 'i', $identificador, $usuarioId);
            }
            if (!$stmt->execute()) {
                throw new RuntimeException($stmt->error);
            }

            $linha = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$linha) {
                throw new RuntimeException('Projeto não encontrado.');
            }

            $projetoId = (int) $linha['id'];

            if ($tags !== null) {
                $this->trocarLigacoesDoProjeto(
                    $projetoId,
                    $tags,
                    'tag',
                    'projeto_tag',
                    'tag_id',
                    'tags'
                );
            }

            if ($tecnologias !== null) {
                $this->trocarLigacoesDoProjeto(
                    $projetoId,
                    $tecnologias,
                    'tecnologia',
                    'projeto_tecnologia',
                    'tecnologias_id',
                    'tecnologias'
                );
            }

            $conn->commit();
            return true;
        } catch (Throwable $e) {
            $conn->rollback();
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Remove as relações antigas e grava a nova lista dentro da transação do chamador.
     * Os nomes de tabela são constantes internas, nunca dados recebidos do usuário.
     */
    private function trocarLigacoesDoProjeto(
        int $projetoId,
        array $itens,
        string $tabela,
        string $tabelaRelacao,
        string $colunaRelacao,
        string $nomeRelacao
    ): void {
        global $conn;

        $stmt = $conn->prepare(
            "DELETE FROM $tabelaRelacao WHERE projeto_id = ?"
        );
        if (!$stmt) {
            throw new RuntimeException($conn->error);
        }

        $stmt->bind_param('i', $projetoId);
        if (!$stmt->execute()) {
            $erro = $stmt->error;
            $stmt->close();
            throw new RuntimeException($erro);
        }
        $stmt->close();

        if (!$this->salvarLigacoesDoProjeto(
            $projetoId,
            $itens,
            $tabela,
            $tabelaRelacao,
            $colunaRelacao
        )) {
            throw new RuntimeException("Falha ao atualizar {$nomeRelacao}.");
        }
    }

    /**
     * Exclui um projeto pelo link (string) ou pelo ID (int).
     * Este método não verifica o dono; use removeDoUsuario em operações de usuário.
     */
    public function apagar(string|int $identificador): void
    {
        global $conn;

        $stmt = is_string($identificador)
            ? $conn->prepare('DELETE FROM projeto WHERE link_repositorio = ?')
            : $conn->prepare('DELETE FROM projeto WHERE id = ?');

        if (!$stmt) return;

        $tipo = is_string($identificador) ? 's' : 'i';
        $stmt->bind_param($tipo, $identificador);
        $stmt->execute();
        $stmt->close();
    }
}
