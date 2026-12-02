<?php

require_once __DIR__ . '/../configuracao/conexao.php';

class CurtidaProjetoDAO
{
    public function tabelaDisponivel(): bool
    {
        global $conn;

        $stmt = $conn->prepare(
            "SELECT 1
             FROM information_schema.tables
             WHERE table_schema = DATABASE()
               AND table_name = 'curtida_projeto'
             LIMIT 1"
        );
        if (!$stmt) {
            throw new RuntimeException('Não foi possível verificar a configuração das curtidas.');
        }

        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível verificar a configuração das curtidas.');
        }

        $disponivel = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $disponivel;
    }

    public function definirCurtida(int $projetoId, int $usuarioId, bool $curtir): void
    {
        global $conn;

        if ($projetoId <= 0 || $usuarioId <= 0) {
            throw new InvalidArgumentException('Projeto ou usuário inválido.');
        }

        if ($curtir) {
            $sql = 'INSERT INTO curtida_projeto (projeto_id, usuario_id)
                    VALUES (?, ?)
                    ON DUPLICATE KEY UPDATE projeto_id = ?';
        } else {
            $sql = 'DELETE FROM curtida_projeto
                    WHERE projeto_id = ? AND usuario_id = ?';
        }

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Não foi possível preparar a atualização da curtida.');
        }

        if ($curtir) {
            $stmt->bind_param('iii', $projetoId, $usuarioId, $projetoId);
        } else {
            $stmt->bind_param('ii', $projetoId, $usuarioId);
        }
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível atualizar a curtida.');
        }
        $stmt->close();
    }

    public function contarCurtidasPorProjeto(int $projetoId): int
    {
        global $conn;

        if ($projetoId <= 0) {
            throw new InvalidArgumentException('Projeto inválido.');
        }

        $stmt = $conn->prepare(
            'SELECT COUNT(*) AS total
             FROM curtida_projeto
             WHERE projeto_id = ?'
        );
        if (!$stmt) {
            throw new RuntimeException('Não foi possível preparar a contagem de curtidas.');
        }

        $stmt->bind_param('i', $projetoId);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível contar as curtidas.');
        }

        $total = (int) $stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();
        return $total;
    }

    public function usuarioCurtiuProjeto(int $projetoId, int $usuarioId): bool
    {
        global $conn;

        if ($projetoId <= 0 || $usuarioId <= 0) {
            throw new InvalidArgumentException('Projeto ou usuário inválido.');
        }

        $stmt = $conn->prepare(
            'SELECT 1
             FROM curtida_projeto
             WHERE projeto_id = ? AND usuario_id = ?
             LIMIT 1'
        );
        if (!$stmt) {
            throw new RuntimeException('Não foi possível consultar a curtida.');
        }

        $stmt->bind_param('ii', $projetoId, $usuarioId);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível consultar a curtida.');
        }

        $curtiu = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $curtiu;
    }
}
