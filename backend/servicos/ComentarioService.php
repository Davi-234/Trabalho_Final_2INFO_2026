<?php

require_once __DIR__ . '/../dao/dao.php';
require_once __DIR__ . '/../modelos/model.php';

class ComentarioService
{
    private ComentarioDAO $comentarioDAO;

    public function __construct(ComentarioDAO $comentarioDAO)
    {
        $this->comentarioDAO = $comentarioDAO;
    }

    public function adicionar(Comentario $comentario): void
    {
        $conteudo = trim($comentario->pegarConteudo());
        if ($conteudo === '' || preg_match('/\A[\p{Z}\s]*\z/u', $conteudo) === 1) {
            throw new InvalidArgumentException('Escreva um comentário antes de publicar.');
        }

        $comentario->mudarConteudo($conteudo);
        if (!$this->comentarioDAO->adicionar($comentario)) {
            throw new RuntimeException('Não foi possível adicionar o comentário.');
        }
    }

    public function listarComentariosDoProjeto(Projeto $proj): ?array
    {
        if ($proj->pegarId() <= 0) {
            return null;
        }
        return $this->comentarioDAO->listarComentariosDoProjeto($proj);
    }

    public function buscar(int $id): ?Comentario
    {
        if ($id <= 0) return null;
        return $this->comentarioDAO->buscar($id);
    }

    public function atualizar(
        int $id,
        Comentario $comentario
    ): void {
        $conteudo = trim($comentario->pegarConteudo());
        if ($conteudo === '' || preg_match('/\A[\p{Z}\s]*\z/u', $conteudo) === 1) {
            throw new InvalidArgumentException('O comentário não pode ficar vazio.');
        }

        $comentario->mudarConteudo($conteudo);
        if (!$this->comentarioDAO->atualizar($id, $comentario)) {
            throw new RuntimeException('Não foi possível atualizar o comentário.');
        }
    }

    public function atualizarDoUsuario(
        int $id,
        int $usuarioId,
        Comentario $comentario
    ): void
    {
        if ($id < 1 || $usuarioId < 1) {
            throw new InvalidArgumentException('Identificador de comentário ou usuário inválido.');
        }

        $this->conferirConteudo($comentario);
        if (!$this->comentarioDAO->atualizarDoUsuario($id, $usuarioId, $comentario)) {
            throw new RuntimeException('Comentário não encontrado ou não pertence à conta.');
        }
    }

    public function apagarDoUsuario(int $id, int $usuarioId): void
    {
        if ($id < 1 || $usuarioId < 1 || !$this->comentarioDAO->apagarDoUsuario($id, $usuarioId)) {
            throw new RuntimeException('Comentário não encontrado ou não pertence à conta.');
        }
    }

    private function conferirConteudo(Comentario $comentario): void
    {
        $conteudo = trim($comentario->pegarConteudo());
        if ($conteudo === '' || preg_match('/\A[\p{Z}\s]*\z/u', $conteudo) === 1) {
            throw new InvalidArgumentException('O comentário não pode ficar vazio.');
        }
        if (preg_match_all('/./us', $conteudo) > 500) {
            throw new InvalidArgumentException('O comentário deve ter até 500 caracteres.');
        }
        $comentario->mudarConteudo($conteudo);
    }

    public function apagar(Comentario $comentario): void
    {
        $this->comentarioDAO->apagar($comentario->pegarId());
    }
}
