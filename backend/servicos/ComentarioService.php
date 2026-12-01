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

    public function add(Comentario $comentario): void
    {
        $conteudo = trim($comentario->getConteudo());
        if ($conteudo === '' || preg_match('/\A[\p{Z}\s]*\z/u', $conteudo) === 1) {
            throw new InvalidArgumentException('Escreva um comentário antes de publicar.');
        }

        $comentario->setConteudo($conteudo);
        if (!$this->comentarioDAO->add($comentario)) {
            throw new RuntimeException('Não foi possível adicionar o comentário.');
        }
    }

    public function getTodosProjeto(Projeto $proj): ?array
    {
        if ($proj->getId() <= 0) {
            return null;
        }
        return $this->comentarioDAO->getTodosProjeto($proj);
    }

    public function get(int $id): ?Comentario
    {
        if ($id <= 0) return null;
        return $this->comentarioDAO->get($id);
    }

    public function update(
        int $id,
        Comentario $comentario
    ): void {
        $conteudo = trim($comentario->getConteudo());
        if ($conteudo === '' || preg_match('/\A[\p{Z}\s]*\z/u', $conteudo) === 1) {
            throw new InvalidArgumentException('O comentário não pode ficar vazio.');
        }

        $comentario->setConteudo($conteudo);
        if (!$this->comentarioDAO->update($id, $comentario)) {
            throw new RuntimeException('Não foi possível atualizar o comentário.');
        }
    }

    public function updateDoUsuario(
        int $id,
        int $usuarioId,
        Comentario $comentario
    ): void
    {
        if ($id < 1 || $usuarioId < 1) {
            throw new InvalidArgumentException('Identificador de comentário ou usuário inválido.');
        }

        $this->validarConteudo($comentario);
        if (!$this->comentarioDAO->updateDoUsuario($id, $usuarioId, $comentario)) {
            throw new RuntimeException('Comentário não encontrado ou não pertence à conta.');
        }
    }

    public function removeDoUsuario(int $id, int $usuarioId): void
    {
        if ($id < 1 || $usuarioId < 1 || !$this->comentarioDAO->removeDoUsuario($id, $usuarioId)) {
            throw new RuntimeException('Comentário não encontrado ou não pertence à conta.');
        }
    }

    private function validarConteudo(Comentario $comentario): void
    {
        $conteudo = trim($comentario->getConteudo());
        if ($conteudo === '' || preg_match('/\A[\p{Z}\s]*\z/u', $conteudo) === 1) {
            throw new InvalidArgumentException('O comentário não pode ficar vazio.');
        }
        if (preg_match_all('/./us', $conteudo) > 500) {
            throw new InvalidArgumentException('O comentário deve ter até 500 caracteres.');
        }
        $comentario->setConteudo($conteudo);
    }

    public function remove(Comentario $comentario): void
    {
        $this->comentarioDAO->remove($comentario->getId());
    }
}
