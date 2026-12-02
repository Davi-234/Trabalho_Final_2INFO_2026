<?php

require_once __DIR__ . '/../modelos/model.php';
require_once __DIR__ . '/../configuracao/conexao.php';

class AvaliacaoDAO
{
    public function salvar(Avaliacao $avaliacao): bool
    {
        global $conn;

        $stmt = $conn->prepare(
            'INSERT INTO avaliacao (nota, data_criacao, projeto_id, usuario_id)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                nota = VALUES(nota),
                data_criacao = VALUES(data_criacao)'
        );
        if (!$stmt) {
            throw new RuntimeException('Não foi possível preparar a avaliação.');
        }

        $nota = $avaliacao->pegarNota();
        $data = $avaliacao->pegarDataCriacao()->format('Y-m-d H:i:s');
        $projetoId = $avaliacao->pegarProjeto()->pegarId();
        $usuarioId = $avaliacao->pegarUsuario()->pegarId();
        $stmt->bind_param('isii', $nota, $data, $projetoId, $usuarioId);
        try {
            $ok = $stmt->execute();
        } catch (mysqli_sql_exception $erro) {
            $duplicada = $erro->getCode() === 1062;
            $stmt->close();
            if ($duplicada) {
                return false;
            }
            throw $erro;
        }
        $duplicada = !$ok && $stmt->errno === 1062;
        $stmt->close();
        if ($duplicada) {
            return false;
        }
        if (!$ok) {
            throw new RuntimeException('Não foi possível salvar a avaliação.');
        }
        return true;
    }

    public function listarAvaliacoesDoProjeto(int $identificador_proj): ?array
    {
        global $conn;

        $sql = "SELECT id FROM avaliacao WHERE projeto_id = ?";

        $stmt = $conn->prepare($sql);

        if (!$stmt) return null;

        $stmt->bind_param('i', $identificador_proj);

        if (!$stmt->execute()) {
            $stmt->close();
            return null;
        }

        $resultado = $stmt->get_result();
        $avaliacoes = [];

        while ($dados = $resultado->fetch_assoc()) {
            $avaliacao = $this->buscar((int) $dados['id']);

            if ($avaliacao !== null) {
                $avaliacoes[] = $avaliacao;
            }
        }

        $stmt->close();

        return $avaliacoes;
    }

    public function adicionar(Avaliacao $avaliacao): bool
    {
        global $conn;

        $stmt = $conn->prepare(
            'INSERT INTO avaliacao
             (nota, data_criacao, projeto_id, usuario_id)
             VALUES (?, ?, ?, ?)'
        );

        if (!$stmt) return false;

        $nota = $avaliacao->pegarNota();
        $data = $avaliacao->pegarDataCriacao()->format('Y-m-d H:i:s');
        $projetoId = $avaliacao->pegarProjeto()->pegarId();
        $usuarioId = $avaliacao->pegarUsuario()->pegarId();

        $stmt->bind_param(
            'isii',
            $nota,
            $data,
            $projetoId,
            $usuarioId
        );

        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    /**
     * Busca uma avaliação e carrega o projeto e o usuário associados.
     */
    public function buscar(int $id): ?Avaliacao
    {
        global $conn;

        $stmt = $conn->prepare('SELECT * FROM avaliacao WHERE id = ?');

        if (!$stmt) return null;

        $stmt->bind_param('i', $id);

        if (!$stmt->execute()) {
            $stmt->close();
            return null;
        }

        $dados = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$dados) return null;

        $projeto = (new ProjetoDAO())->buscar((int) $dados['projeto_id']);
        $usuario = (new UsuarioDAO())->buscar((int) $dados['usuario_id']);

        if (!$projeto || !$usuario) return null;

        return new Avaliacao(
            (int) $dados['nota'],
            $projeto,
            $usuario,
            new DateTime($dados['data_criacao']),
            (int) $dados['id']
        );
    }

    /**
     * Atualiza a nota, o favorito e a curtida da avaliação.
     */
    public function atualizar(int $id, Avaliacao $avaliacao): bool
    {
        global $conn;

        $stmt = $conn->prepare(
            'UPDATE avaliacao
             SET nota = ?
             WHERE id = ?'
        );

        if (!$stmt) return false;

        $nota = $avaliacao->pegarNota();

        $stmt->bind_param('ii', $nota, $id);

        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    /**
     * Exclui uma avaliação pelo ID.
     */
    public function apagar(int|string $identificador): void
    {
        global $conn;

        $id = (int) $identificador;
        $stmt = $conn->prepare('DELETE FROM avaliacao WHERE id = ?');

        if (!$stmt) return;

        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
    }
}
