<?php

require_once __DIR__ . '/../modelos/model.php';
require_once __DIR__ . '/../configuracao/conexao.php';

/**
 * Insere um comentário com autor, projeto e, se existir, comentário pai.
 * Retorna se o INSERT foi executado.
 */

class ComentarioDAO
{

    public function adicionar(Comentario $comentario): bool
    {
        global $conn;

        $stmt = $conn->prepare(
            'INSERT INTO comentario
            (descricao, data, usuario_id, projeto_id, comentario_pai_id)
            VALUES (?, ?, ?, ?, ?)'
        );

        if (!$stmt) return false;

        $conteudo = $comentario->pegarConteudo();
        $data = $comentario->pegarDataPostagem()->format('Y-m-d H:i:s');
        $usuarioId = $comentario->pegarDono()->pegarId();
        $projetoId = $comentario->pegarProjeto()->pegarId();
        $pai = $comentario->pegarPai();
        $comentarioPaiId = $pai?->pegarId();

        $stmt->bind_param(
            'ssiii',
            $conteudo,
            $data,
            $usuarioId,
            $projetoId,
            $comentarioPaiId
        );

        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    public function listarComentariosDoProjeto(Projeto $proj): ?array
    {
        global $conn;

        $stmt = $conn->prepare(
            'SELECT id FROM comentario
             WHERE projeto_id = ? AND comentario_pai_id IS NULL
             ORDER BY data ASC, id ASC'
        );
        if (!$stmt) return null;
        $projetoId = $proj->pegarId();
        $stmt->bind_param('i', $projetoId);
        if (!$stmt->execute()) {
            $stmt->close();
            return null;
        }

        $ids = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        if (!$ids) return null;

        $comentarios = [];
        foreach ($ids as $linha) {
            $comentario = $this->buscarComentario((int) $linha['id']);
            if ($comentario !== null) {
                $comentarios[] = $comentario;
            }
        }

        return $comentarios;
    }

    /**
     * Carrega comentário, autor, projeto e pai; opcionalmente carrega respostas diretas.
     * A opção evita recursão infinita ao carregar o pai ou cada resposta.
     */
    private function buscarComentario(int $id, bool $carregarFilhos = true): ?Comentario
    {
        global $conn;

        $stmt = $conn->prepare('SELECT * FROM comentario WHERE id = ?');
        if (!$stmt) return null;

        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) {
            $stmt->close();
            return null;
        }

        $dados = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$dados) return null;

        $dono = (new UsuarioDAO())->buscar((int) $dados['usuario_id']);
        $projeto = (new ProjetoDAO())->buscar((int) $dados['projeto_id']);

        if (!$dono || !$projeto) return null;

        $pai = null;
        if ($dados['comentario_pai_id'] !== null) {
            $pai = $this->buscarComentario(
                (int) $dados['comentario_pai_id'],
                false
            );
        }

        $comentario = new Comentario(
            $dono,
            $dados['descricao'],
            $projeto,
            $pai,
            new DateTime($dados['data']),
            (int) $dados['id']
        );

        if ($carregarFilhos) {
            $stmt = $conn->prepare(
                'SELECT id FROM comentario
                 WHERE comentario_pai_id = ?
                 ORDER BY data ASC'
            );

            if ($stmt) {
                $stmt->bind_param('i', $id);
                if ($stmt->execute()) {
                    $resultado = $stmt->get_result();

                    while ($filho = $resultado->fetch_assoc()) {
                        $objetoFilho = $this->buscarComentario(
                            (int) $filho['id'],
                            false
                        );

                        if ($objetoFilho) {
                            $comentario->adicionarFilho($objetoFilho);
                        }
                    }
                }
                $stmt->close();
            }
        }

        return $comentario;
    }

    /**
     * Busca um comentário pelo ID usando o carregador de relações completo.
     */
    public function buscar(int $id): ?Comentario
    {
        return $this->buscarComentario($id);
    }

    public function buscarDoUsuario(int $id, int $usuarioId): ?Comentario
    {
        global $conn;

        $stmt = $conn->prepare(
            'SELECT id FROM comentario WHERE id = ? AND usuario_id = ?'
        );
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('ii', $id, $usuarioId);
        if (!$stmt->execute()) {
            $stmt->close();
            return null;
        }
        $linha = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $linha ? $this->buscarComentario((int) $linha['id']) : null;
    }

    public function atualizarDoUsuario(
        int $id,
        int $usuarioId,
        Comentario $comentario
    ): bool {
        global $conn;

        $stmt = $conn->prepare(
            'UPDATE comentario
             SET descricao = ?, comentario_pai_id = ?
             WHERE id = ? AND usuario_id = ?'
        );
        if (!$stmt) {
            return false;
        }

        $conteudo = $comentario->pegarConteudo();
        $paiId = $comentario->pegarPai()?->pegarId();
        $stmt->bind_param('siii', $conteudo, $paiId, $id, $usuarioId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function apagarDoUsuario(int $id, int $usuarioId): bool
    {
        global $conn;

        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare(
                'SELECT id FROM comentario WHERE id = ? AND usuario_id = ? FOR UPDATE'
            );
            if (!$stmt) {
                throw new RuntimeException('Não foi possível localizar o comentário.');
            }
            $stmt->bind_param('ii', $id, $usuarioId);
            if (!$stmt->execute() || $stmt->get_result()->num_rows === 0) {
                $stmt->close();
                $conn->rollback();
                return false;
            }
            $stmt->close();

            $stmt = $conn->prepare(
                'UPDATE comentario SET comentario_pai_id = NULL
                 WHERE comentario_pai_id = ?'
            );
            if (!$stmt) {
                throw new RuntimeException('Não foi possível preparar a exclusão do comentário.');
            }
            $stmt->bind_param('i', $id);
            if (!$stmt->execute()) {
                throw new RuntimeException('Não foi possível atualizar as respostas do comentário.');
            }
            $stmt->close();

            $stmt = $conn->prepare(
                'DELETE FROM comentario WHERE id = ? AND usuario_id = ?'
            );
            if (!$stmt) {
                throw new RuntimeException('Não foi possível preparar a exclusão do comentário.');
            }
            $stmt->bind_param('ii', $id, $usuarioId);
            if (!$stmt->execute()) {
                throw new RuntimeException('Não foi possível excluir o comentário.');
            }
            $removido = $stmt->affected_rows > 0;
            $stmt->close();

            $conn->commit();
            return $removido;
        } catch (Throwable $erro) {
            $conn->rollback();
            error_log($erro->getMessage());
            return false;
        }
    }

    /**
     * Atualiza o conteúdo e o comentário pai de um comentário existente.
     */
    public function atualizar(int $id, Comentario $comentario): bool
    {
        global $conn;

        $stmt = $conn->prepare(
            'UPDATE comentario
             SET descricao = ?, comentario_pai_id = ?
             WHERE id = ?'
        );

        if (!$stmt) return false;

        $conteudo = $comentario->pegarConteudo();
        $pai = $comentario->pegarPai();
        $paiId = $pai ? $pai->pegarId() : null;

        $stmt->bind_param('sii', $conteudo, $paiId, $id);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    /**
     * Exclui um comentário pelo ID; converte a string recebida para inteiro.
     */
    public function apagar(int|string $identificador): void
    {
        global $conn;

        $id = (int) $identificador;
        $stmt = $conn->prepare('DELETE FROM comentario WHERE id = ?');

        if (!$stmt) return;

        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
    }
}
/**
 * Insere uma denúncia e identifica se o alvo é projeto, usuário ou comentário.
 * Preenche a coluna de relacionamento correspondente ao tipo do alvo.
 */
