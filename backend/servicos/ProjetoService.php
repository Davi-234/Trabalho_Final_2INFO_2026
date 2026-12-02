<?php

require_once __DIR__ . '/../dao/dao.php';
require_once __DIR__ . '/../modelos/model.php';

class ProjetoService
{
    private ProjetoDAO $projetoDAO;

    /**
     * Recebe o DAO que executará as consultas de projeto no banco.
     */
    public function __construct(ProjetoDAO $projetoDAO)
    {
        $this->projetoDAO = $projetoDAO;
    }

    /**
     * Valida filtros e ordenação antes de solicitar ao DAO a lista pública paginada.
     * Retorna os projetos e os metadados de paginação.
     */
    public function listarProjetosPublicos(
        string $busca,
        string $nivel,
        string $status,
        string $tecnologias,
        int $pagina,
        string $ordenar,
        bool $inverter
    ): array
    {
        // Lista fechada: nenhum texto recebido do usuário vira coluna SQL.
        $ordenacoesPermitidas = ['recentes', 'views', 'avaliacao', 'comentarios'];
        if (
            strlen($busca) > 200 ||
            strlen($tecnologias) > 200 ||
            $pagina < 1 ||
            ($nivel !== '' && NivelProjeto::tryFrom($nivel) === null) ||
            ($status !== '' && StatusProjeto::tryFrom($status) === null) ||
            !in_array($ordenar, $ordenacoesPermitidas, true)
        ) {
            throw new InvalidArgumentException('Filtros de busca inválidos.');
        }

        return $this->projetoDAO->listarProjetosPublicos($busca, $nivel, $status, $tecnologias, $pagina, $ordenar, $inverter);
    }

    /**
     * Valida os campos e relações do projeto e pede ao DAO para cadastrá-lo.
     * Lança RuntimeException se o DAO não conseguir salvar.
     */
    public function adicionar(Projeto $projeto): void
    {
        // Regras de dados ficam no service; o DAO cuida apenas de persistir.
        $this->conferirProjeto($projeto);
        $this->conferirNomeDisponivel($projeto);
        if (!$this->projetoDAO->adicionar($projeto)) {
            throw new RuntimeException('Não foi possível salvar o projeto.');
        }
    }
    /**
     * Busca por link apenas projetos públicos.
     * Retorna null para link vazio, longo demais ou sem projeto público correspondente.
     */
    public function buscar(string|int $linkRepositorio): ?Projeto
    {
        // A busca por link é pública; projetos privados não são retornados aqui.
        if ($linkRepositorio === '' || strlen($linkRepositorio) > 255) {
            return null;
        }
        return $this->projetoDAO->buscarProjetoPublico($linkRepositorio);
    }

    public function registrarVisualizacao(int $projetoId, string $visitanteHash): ?bool
    {
        if ($projetoId < 1 || !preg_match('/^[a-f0-9]{64}$/', $visitanteHash)) {
            throw new InvalidArgumentException('Dados de visualização inválidos.');
        }

        return $this->projetoDAO->registrarVisualizacaoUnica($projetoId, $visitanteHash);
    }

    /**
     * Lista os projetos pertencentes ao usuário indicado pelo ID.
     * Rejeita IDs inválidos antes de chamar o DAO.
     */
    public function listarProjetosDoUsuario(int $usuarioId): array
    {
        $this->conferirId($usuarioId, 'Conta');
        return $this->projetoDAO->listarProjetosDoUsuario($usuarioId);
    }

    /**
     * Lista os projetos públicos de um usuário para a visualização de perfil.
     */
    public function listarProjetosPublicosDoUsuario(int $usuarioId): array
    {
        $this->conferirId($usuarioId, 'Conta');
        return $this->projetoDAO->listarProjetosPublicosDoUsuario($usuarioId);
    }

    /**
     * Busca um projeto somente se projeto e usuário forem os IDs informados.
     * Retorna null se não existir ou não pertencer à conta.
     */
    public function buscarDoUsuario(int $projetoId, int $usuarioId): ?Projeto
    {
        $this->conferirId($projetoId, 'Projeto');
        $this->conferirId($usuarioId, 'Conta');
        return $this->projetoDAO->buscarDoUsuario($projetoId, $usuarioId);
    }

    /**
     * Exclui somente o projeto pertencente à conta informada.
     * Retorna false se nenhum projeto correspondente foi removido.
     */
    public function apagarDoUsuario(int $projetoId, int $usuarioId): bool
    {
        // O DAO retorna false quando não existe projeto com esse dono.
        $this->conferirId($projetoId, 'Projeto');
        $this->conferirId($usuarioId, 'Conta');
        return $this->projetoDAO->apagarDoUsuario($projetoId, $usuarioId);
    }

    /**
     * Valida e atualiza projeto e relações somente para o dono informado.
     * Compara também o dono do objeto e lança RuntimeException se o DAO falhar.
     */
    public function atualizarDoUsuario(int $projetoId, int $usuarioId, Projeto $projeto): void
    {
        $this->conferirId($projetoId, 'Projeto');
        $this->conferirId($usuarioId, 'Conta');
        $this->conferirProjeto($projeto);

        if ($projeto->pegarDono()->pegarId() !== $usuarioId) {
            throw new InvalidArgumentException('O dono do projeto não corresponde à conta autenticada.');
        }

        $this->conferirNomeDisponivel($projeto, $projetoId);

        // Converte o objeto de domínio para os campos que o DAO sabe atualizar.
        $valores = [
            'visibilidade' => $projeto->ehPublico(),
            'descricao' => $projeto->pegarDescricao(),
            'nome' => $projeto->pegarTitulo(),
            'status' => $projeto->pegarStatus(),
            'nivel' => $projeto->pegarNivel(),
            'imagem_projeto' => $projeto->pegarImagemDoProjeto(),
            'link_repositorio' => $projeto->pegarLinkRepositorio(),
            'tags' => $projeto->pegarTags(),
            'tecnologias' => $projeto->pegarTecnologias(),
        ];

        if (!$this->projetoDAO->atualizarDoUsuario($projetoId, $usuarioId, $valores)) {
            throw new RuntimeException('Não foi possível atualizar o projeto.');
        }
    }

    private function conferirNomeDisponivel(Projeto $projeto, ?int $projetoIdExcluir = null): void
    {
        if ($this->projetoDAO->nomeJaExisteParaUsuario(
            $projeto->pegarTitulo(),
            $projeto->pegarDono()->pegarId(),
            $projetoIdExcluir
        )) {
            throw new InvalidArgumentException('Você já possui um projeto com esse nome.');
        }
    }

    /**
     * Confere os campos, URL, caminho da imagem, tags e tecnologias do projeto.
     * Normaliza título, descrição e link; dados inválidos geram InvalidArgumentException.
     */
    private function conferirProjeto(Projeto $projeto): void
    {
        $this->conferirId($projeto->pegarDono()->pegarId(), 'Conta');

        // Normaliza textos para evitar salvar espaços no início ou no fim.
        $titulo = trim($projeto->pegarTitulo());
        $descricao = trim($projeto->pegarDescricao());
        $link = trim($projeto->pegarLinkRepositorio());
        $projeto->mudarTitulo($titulo);
        $projeto->mudarDescricao($descricao);
        $projeto->mudarLinkRepositorio($link);
        $partesLink = parse_url($link);
        if (
            $titulo === '' || strlen($titulo) > 200 ||
            $descricao === '' || strlen($descricao) > 500 ||
            strlen($link) > 255 ||
            filter_var($link, FILTER_VALIDATE_URL) === false ||
            !is_array($partesLink) ||
            !in_array(strtolower($partesLink['scheme'] ?? ''), ['http', 'https'], true)
        ) {
            throw new InvalidArgumentException('Confira o título, a descrição e o link do projeto.');
        }

        $imagem = $projeto->pegarImagemDoProjeto();
        if (
            $imagem !== null &&
            (
                !str_starts_with($imagem, 'assets/images/') ||
                strlen($imagem) > 300 ||
                str_contains($imagem, '..') ||
                str_contains($imagem, '\\')
            )
        ) {
            throw new InvalidArgumentException('A imagem do projeto é inválida.');
        }

        // Cada item precisa ser do tipo esperado e respeitar os limites do banco.
        foreach ([
            'tags' => [$projeto->pegarTags(), Tag::class, 30],
            'tecnologias' => [$projeto->pegarTecnologias(), Tecnologia::class, 50],
        ] as $campo => [$itens, $classe, $limite]) {
            if ($itens === [] || count($itens) > 20) {
                throw new InvalidArgumentException('Informe tags e tecnologias válidas.');
            }

            foreach ($itens as $item) {
                if (!($item instanceof $classe) || trim($item->pegarNome()) === '' || strlen($item->pegarNome()) > $limite) {
                    throw new InvalidArgumentException("Há um item inválido em {$campo}.");
                }
            }
        }
    }

    /**
     * Garante que IDs de conta e projeto sejam positivos.
     * O nome da entidade é usado para montar a mensagem do erro.
     */
    private function conferirId(int $id, string $entidade): void
    {
        if ($id < 1) {
            throw new InvalidArgumentException("Identificador de {$entidade} inválido.");
        }
    }
}
