<?php

require_once __DIR__ . '/../modelos/model.php';
require_once __DIR__ . '/../configuracao/conexao.php';

/**
 * Insere uma denúncia e identifica se o alvo é projeto, usuário ou comentário.
 * Preenche a coluna de relacionamento correspondente ao tipo do alvo.
 */
class DenunciaDAO
{
    private function buscarDenunciasDoPainel(?int $id, ?string $tipo): array
    {
        global $conn;

        $sql = <<<'SQL'
            SELECT
                d.id,
                d.motivo,
                d.data,
                d.status,
                d.tipo,
                denunciante.nome AS nome_denunciante,
                projeto.nome AS nome_projeto,
                dono_projeto.nome AS autor_projeto,
                projeto.descricao AS descricao_projeto,
                comentario_projeto.nome AS nome_projeto_comentario,
                dono_comentario.nome AS autor_comentario,
                comentario.descricao AS descricao_comentario,
                usuario_denunciado.nome AS nome_usuario_denunciado,
                usuario_denunciado.email AS email_usuario_denunciado
            FROM denuncia d
            LEFT JOIN usuario denunciante ON denunciante.id = d.denunciante_id
            LEFT JOIN projeto ON projeto.id = d.projeto_denunciado_id
            LEFT JOIN usuario dono_projeto ON dono_projeto.id = projeto.usuario_id
            LEFT JOIN comentario ON comentario.id = d.comentario_denunciado_id
            LEFT JOIN projeto comentario_projeto ON comentario_projeto.id = comentario.projeto_id
            LEFT JOIN usuario dono_comentario ON dono_comentario.id = comentario.usuario_id
            LEFT JOIN usuario usuario_denunciado ON usuario_denunciado.id = d.usuario_denunciado_id
            WHERE
            SQL;

        if ($id !== null) {
            $sql .= ' d.id = ?';
        } else {
            $sql .= " d.status <> 'removida'";
            if ($tipo !== null) {
                $sql .= ' AND d.tipo = ?';
            }
        }

        $sql .= ' ORDER BY d.data DESC, d.id DESC';
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Não foi possível preparar a consulta das denúncias.');
        }

        if ($id !== null) {
            $stmt->bind_param('i', $id);
        } elseif ($tipo !== null) {
            $stmt->bind_param('s', $tipo);
        }
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível carregar as denúncias.');
        }

        $linhas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $denuncias = [];
        foreach ($linhas as $linha) {
            $alvo = null;
            $autorAlvo = null;
            $detalhesAlvo = null;

            if ($linha['tipo'] === 'projeto') {
                $alvo = $linha['nome_projeto'] ?? 'Projeto removido';
                $autorAlvo = $linha['autor_projeto'] ?? 'Usuário removido';
                $detalhesAlvo = $linha['descricao_projeto'];
            } elseif ($linha['tipo'] === 'comentario') {
                $alvo = $linha['nome_projeto_comentario'] ?? 'Projeto removido';
                $autorAlvo = $linha['autor_comentario'] ?? 'Usuário removido';
                $detalhesAlvo = $linha['descricao_comentario'];
            } elseif ($linha['tipo'] === 'usuario') {
                $alvo = $linha['nome_usuario_denunciado'] ?? 'Usuário removido';
                $autorAlvo = $linha['nome_usuario_denunciado'] ?? 'Usuário removido';
                $detalhesAlvo = $linha['email_usuario_denunciado'];
            }

            $denuncias[] = [
                'id' => $linha['id'],
                'motivo' => $linha['motivo'],
                'data' => $linha['data'],
                'status' => $linha['status'],
                'tipo' => $linha['tipo'],
                'denunciante' => $linha['nome_denunciante'] ?? 'Usuário removido',
                'alvo' => $alvo,
                'autor_alvo' => $autorAlvo,
                'detalhes_alvo' => $detalhesAlvo,
            ];
        }

        return $denuncias;
    }

    public function listarDenunciasParaAdmin(?string $tipo = null): array
    {
        return $this->buscarDenunciasDoPainel(null, $tipo);
    }

    public function buscarDenunciaParaAdmin(int $id): ?array
    {
        return $this->buscarDenunciasDoPainel($id, null)[0] ?? null;
    }

    private function fazerAcaoAdmin(string $sql, string $tipos, mixed ...$valores): void
    {
        global $conn;

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Não foi possível preparar a ação de moderação.');
        }
        $argumentos = [$tipos];
        foreach ($valores as &$valor) {
            $argumentos[] = &$valor;
        }
        unset($valor);
        if (!call_user_func_array([$stmt, 'bind_param'], $argumentos)) {
            $stmt->close();
            throw new RuntimeException('Não foi possível vincular os dados da ação administrativa.');
        }
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível concluir a ação de moderação.');
        }
        $stmt->close();
    }

    public function resolverDenunciaComoAdmin(int $id, bool $removerAlvo): bool
    {
        global $conn;

        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare(
                'SELECT tipo, status, comentario_denunciado_id, projeto_denunciado_id, usuario_denunciado_id
                 FROM denuncia WHERE id = ? FOR UPDATE'
            );
            if (!$stmt) {
                throw new RuntimeException('Não foi possível localizar a denúncia.');
            }
            $stmt->bind_param('i', $id);
            if (!$stmt->execute()) {
                $stmt->close();
                throw new RuntimeException('Não foi possível localizar a denúncia.');
            }
            $denuncia = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$denuncia || $denuncia['status'] === 'removida') {
                $conn->rollback();
                return false;
            }

            if (!$removerAlvo) {
                $this->fazerAcaoAdmin(
                    "UPDATE denuncia SET status = 'removida' WHERE id = ?",
                    'i',
                    $id
                );
            } else {
                $colunaAlvo = match ($denuncia['tipo']) {
                    'projeto' => 'projeto_denunciado_id',
                    'comentario' => 'comentario_denunciado_id',
                    'usuario' => 'usuario_denunciado_id',
                    default => null,
                };
                if ($colunaAlvo === null || $denuncia[$colunaAlvo] === null) {
                    $conn->rollback();
                    return false;
                }

                switch ($denuncia['tipo']) {
                    case 'projeto':
                        $projetoId = (int) $denuncia['projeto_denunciado_id'];
                        $this->fazerAcaoAdmin(
                            "UPDATE denuncia SET status = 'removida', projeto_denunciado_id = NULL
                             WHERE projeto_denunciado_id = ?",
                            'i',
                            $projetoId
                        );
                        $this->fazerAcaoAdmin(
                            "UPDATE denuncia d
                             JOIN comentario c ON c.id = d.comentario_denunciado_id
                             SET d.status = 'removida', d.comentario_denunciado_id = NULL
                             WHERE c.projeto_id = ?",
                            'i',
                            $projetoId
                        );
                        $this->fazerAcaoAdmin(
                            'UPDATE comentario resposta
                             JOIN comentario alvo ON alvo.id = resposta.comentario_pai_id
                             SET resposta.comentario_pai_id = NULL
                             WHERE alvo.projeto_id = ?',
                            'i',
                            $projetoId
                        );
                        $this->fazerAcaoAdmin('DELETE FROM projeto WHERE id = ?', 'i', $projetoId);
                        break;

                    case 'comentario':
                        $comentarioId = (int) $denuncia['comentario_denunciado_id'];
                        $this->fazerAcaoAdmin(
                            "UPDATE denuncia SET status = 'removida', comentario_denunciado_id = NULL
                             WHERE comentario_denunciado_id = ?",
                            'i',
                            $comentarioId
                        );
                        $this->fazerAcaoAdmin(
                            'UPDATE comentario SET comentario_pai_id = NULL WHERE comentario_pai_id = ?',
                            'i',
                            $comentarioId
                        );
                        $this->fazerAcaoAdmin('DELETE FROM comentario WHERE id = ?', 'i', $comentarioId);
                        break;

                    case 'usuario':
                        $usuarioId = (int) $denuncia['usuario_denunciado_id'];
                        $this->fazerAcaoAdmin(
                            "UPDATE denuncia d
                             JOIN projeto p ON p.id = d.projeto_denunciado_id
                             SET d.status = 'removida', d.projeto_denunciado_id = NULL
                             WHERE p.usuario_id = ?",
                            'i',
                            $usuarioId
                        );
                        $this->fazerAcaoAdmin(
                            "UPDATE denuncia d
                             JOIN comentario c ON c.id = d.comentario_denunciado_id
                             LEFT JOIN projeto p ON p.id = c.projeto_id
                             SET d.status = 'removida', d.comentario_denunciado_id = NULL
                             WHERE c.usuario_id = ? OR p.usuario_id = ?",
                            'ii',
                            $usuarioId,
                            $usuarioId
                        );
                        $this->fazerAcaoAdmin(
                            "UPDATE denuncia
                             SET status = 'removida', usuario_denunciado_id = NULL
                             WHERE usuario_denunciado_id = ?",
                            'i',
                            $usuarioId
                        );
                        $this->fazerAcaoAdmin(
                            'UPDATE denuncia SET denunciante_id = NULL WHERE denunciante_id = ?',
                            'i',
                            $usuarioId
                        );
                        $this->fazerAcaoAdmin(
                            'UPDATE comentario resposta
                             JOIN comentario alvo ON alvo.id = resposta.comentario_pai_id
                             LEFT JOIN projeto p ON p.id = alvo.projeto_id
                             SET resposta.comentario_pai_id = NULL
                             WHERE alvo.usuario_id = ? OR p.usuario_id = ?',
                            'ii',
                            $usuarioId,
                            $usuarioId
                        );
                        $this->fazerAcaoAdmin('DELETE FROM usuario WHERE id = ?', 'i', $usuarioId);
                        break;

                    default:
                        throw new RuntimeException('O tipo de denúncia não é válido.');
                }
            }

            $conn->commit();
            return true;
        } catch (Throwable $erro) {
            $conn->rollback();
            throw $erro;
        }
    }

    public function adicionar(Denuncia $denuncia): bool
    {
        global $conn;

        $stmt = $conn->prepare(
            'INSERT INTO denuncia
            (motivo, data, status, tipo, denunciante_id,
             comentario_denunciado_id, projeto_denunciado_id,
             usuario_denunciado_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );

        if (!$stmt) return false;

        $motivo = $denuncia->pegarMotivo();
        $data = $denuncia->pegarData()->format('Y-m-d H:i:s');
        $status = $denuncia->pegarStatus()->value;

        $denunciante = $denuncia->pegarDenunciante();
        $denuncianteId = $denunciante ? $denunciante->pegarId() : null;

        $denunciado = $denuncia->pegarDenunciado();
        $tipo = null;
        $comentarioId = null;
        $projetoId = null;
        $usuarioId = null;

        if ($denunciado instanceof Projeto) {
            $tipo = 'projeto';
            $projetoId = $denunciado->pegarId();
        } elseif ($denunciado instanceof Usuario) {
            $tipo = 'usuario';
            $usuarioId = $denunciado->pegarId();
        } elseif ($denunciado instanceof Comentario) {
            $tipo = 'comentario';
            $comentarioId = $denunciado->pegarId();
        } else {
            $stmt->close();
            return false;
        }

        $stmt->bind_param(
            'ssssiiii',
            $motivo,
            $data,
            $status,
            $tipo,
            $denuncianteId,
            $comentarioId,
            $projetoId,
            $usuarioId
        );

        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    /**
     * Busca uma denúncia e carrega denunciante e entidade denunciada.
     */
    public function buscar(int $id): ?Denuncia
    {
        global $conn;

        $stmt = $conn->prepare('SELECT * FROM denuncia WHERE id = ?');
        if (!$stmt) return null;

        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) {
            $stmt->close();
            return null;
        }

        $dados = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$dados) return null;

        $denunciante = null;
        if ($dados['denunciante_id'] !== null) {
            $denunciante = (new UsuarioDAO())->buscar(
                (int) $dados['denunciante_id']
            );
            if (!$denunciante) return null;
        }

        $denunciado = null;

        switch ($dados['tipo']) {
            case 'projeto':
                if ($dados['projeto_denunciado_id'] !== null) {
                    $denunciado = (new ProjetoDAO())->buscar(
                        (int) $dados['projeto_denunciado_id']
                    );
                }
                break;

            case 'usuario':
                if ($dados['usuario_denunciado_id'] !== null) {
                    $denunciado = (new UsuarioDAO())->buscar(
                        (int) $dados['usuario_denunciado_id']
                    );
                }
                break;

            case 'comentario':
                if ($dados['comentario_denunciado_id'] !== null) {
                    $denunciado = (new ComentarioDAO())->buscar(
                        (int) $dados['comentario_denunciado_id']
                    );
                }
                break;
        }

        if (!$denunciado) return null;

        return new Denuncia(
            $dados['motivo'],
            $denunciante,
            $denunciado,
            new DateTime($dados['data']),
            StatusDenuncia::from($dados['status']),
            (int) $dados['id']
        );
    }

    /**
     * Atualiza o motivo e o status de uma denúncia existente.
     */
    public function atualizar(int $id, Denuncia $denuncia): bool
    {
        global $conn;

        $stmt = $conn->prepare(
            'UPDATE denuncia SET motivo = ?, status = ? WHERE id = ?'
        );

        if (!$stmt) return false;

        $motivo = $denuncia->pegarMotivo();
        $status = $denuncia->pegarStatus()->value;

        $stmt->bind_param('ssi', $motivo, $status, $id);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    /**
     * Exclui uma denúncia pelo ID, aceitando string por compatibilidade.
     */
    public function apagar(int|string $identificador): void
    {
        global $conn;

        $id = (int) $identificador;
        $stmt = $conn->prepare('DELETE FROM denuncia WHERE id = ?');

        if (!$stmt) return;

        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
    }
}
