<?php

require_once __DIR__ . '/../modelos/model.php';
require_once __DIR__ . '/../configuracao/conexao.php';

/**
 * Cadastra um usuário, armazenando a senha como hash.
 * Retorna false se não for possível preparar ou executar o INSERT.
 */
class UsuarioDAO
{
    public function adicionar(Usuario $usuario): bool
    {
        global $conn;

        $stmt = $conn->prepare(
            'INSERT INTO usuario
            (nome, email, senha_hash, link_github, link_linkedin, perfil_lattes, tipo, email_confirmado)
            VALUES (?, ?, ?, ?, ?, ?, ?, 0)'
        );

        if (!$stmt) {
            return false;
        }

        $nome = $usuario->pegarNome();
        $email = $usuario->pegarEmail();
        $senha = password_hash($usuario->pegarSenha(), PASSWORD_DEFAULT);
        $github = $usuario->pegarPerfilGithub();
        $linkedin = $usuario->pegarPerfilLinkedin();
        $lattes = $usuario->pegarPerfilLattes();
        $tipo = $usuario->pegarTipo()->value;

        $stmt->bind_param(
            'sssssss',
            $nome,
            $email,
            $senha,
            $github,
            $linkedin,
            $lattes,
            $tipo
        );

        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    /**
     * Busca um usuário pelo e-mail (string) ou pelo ID (int).
     * Retorna null quando não encontra uma conta ou a consulta falha.
     */
    public function buscar(string|int $identificador): ?Usuario
    {
        global $conn;

        $stmt = is_string($identificador)
            ? $conn->prepare('SELECT * FROM usuario WHERE email = ?')
            : $conn->prepare('SELECT * FROM usuario WHERE id = ?');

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

        $usuario = new Usuario(
            $dados['nome'],
            $dados['email'],
            $dados['senha_hash'],
            $dados['link_github'],
            $dados['link_linkedin'],
            $dados['perfil_lattes'],
            (int) $dados['id'],
            $dados['foto_perfil'] ?? null,
            (bool) ($dados['email_confirmado'] ?? true)
        );

        $usuario->mudarTipo(NivelUsuario::from($dados['tipo']));

        return $usuario;
    }

    /**
     * Atualiza o caminho da foto de perfil de um usuário.
     * Retorna se o UPDATE foi executado com sucesso.
     */
    public function atualizarFotoPerfil(int $id, string $caminho): bool
    {
        global $conn;

        $stmt = $conn->prepare('UPDATE usuario SET foto_perfil = ? WHERE id = ?');
        if ($stmt === false) {
            return false;
        }
        $stmt->bind_param('si', $caminho, $id);
        $executado = $stmt->execute();
        $stmt->close();
        return $executado;
    }

    /**
     * Substitui o hash de senha de uma conta identificada pelo ID.
     * Usado na migração de hashes antigos e na atualização de senha.
     */
    public function atualizarSenhaProtegida(int $id, string $passwordHash): bool
    {
        global $conn;

        $stmt = $conn->prepare(
            'UPDATE usuario SET senha_hash = ? WHERE id = ?'
        );

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param('si', $passwordHash, $id);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    /**
     * Remove tokens antigos e registra um novo token de recuperação.
     * Usa transação para não deixar a tabela parcialmente alterada.
     */
    public function criarTokenRecuperacao(int $usuarioId, string $tokenHash, DateTimeImmutable $expiraEm): bool
    {
        global $conn;

        $conn->begin_transaction();
        $stmt = $conn->prepare('DELETE FROM recuperacao_senha WHERE usuario_id = ? OR expira_em <= CURRENT_TIMESTAMP');
        if ($stmt === false) {
            $conn->rollback();
            return false;
        }
        $stmt->bind_param('i', $usuarioId);
        $executado = $stmt->execute();
        $stmt->close();
        if (!$executado) {
            $conn->rollback();
            return false;
        }

        $expiracao = $expiraEm->format('Y-m-d H:i:s');
        $stmt = $conn->prepare('INSERT INTO recuperacao_senha (usuario_id, token_hash, expira_em) VALUES (?, ?, ?)');
        if ($stmt === false) {
            $conn->rollback();
            return false;
        }
        $stmt->bind_param('iss', $usuarioId, $tokenHash, $expiracao);
        $executado = $stmt->execute();
        $stmt->close();
        if (!$executado) {
            $conn->rollback();
            return false;
        }

        $conn->commit();
        return true;
    }

    /**
     * Apaga o token de recuperação que corresponda ao hash informado.
     */
    public function removerTokenRecuperacao(string $tokenHash): void
    {
        global $conn;

        $stmt = $conn->prepare('DELETE FROM recuperacao_senha WHERE token_hash = ?');
        if ($stmt === false) {
            return;
        }
        $stmt->bind_param('s', $tokenHash);
        $stmt->execute();
        $stmt->close();
    }

    public function criarTokenConfirmacaoEmail(int $usuarioId, string $tokenHash, DateTimeImmutable $expiraEm): bool
    {
        global $conn;

        $expiracao = $expiraEm->format('Y-m-d H:i:s');
        $stmt = $conn->prepare(
            'UPDATE usuario
             SET token_confirmacao_hash = ?, token_confirmacao_expira_em = ?
             WHERE id = ? AND email_confirmado = 0'
        );
        if ($stmt === false) {
            throw new RuntimeException('Não foi possível preparar o token de confirmação.');
        }
        $stmt->bind_param('ssi', $tokenHash, $expiracao, $usuarioId);
        $executado = $stmt->execute();
        $atualizouConta = $stmt->affected_rows === 1;
        $stmt->close();
        if (!$executado) {
            throw new RuntimeException('Não foi possível salvar o token de confirmação.');
        }

        return $atualizouConta;
    }

    public function removerTokenConfirmacaoEmail(string $tokenHash): void
    {
        global $conn;

        $stmt = $conn->prepare(
            'UPDATE usuario
             SET token_confirmacao_hash = NULL, token_confirmacao_expira_em = NULL
             WHERE token_confirmacao_hash = ?'
        );
        if ($stmt === false) {
            throw new RuntimeException('Não foi possível preparar a remoção do token de confirmação.');
        }
        $stmt->bind_param('s', $tokenHash);
        $executado = $stmt->execute();
        $stmt->close();
        if (!$executado) {
            throw new RuntimeException('Não foi possível remover o token de confirmação.');
        }
    }

    public function confirmarEmail(string $tokenHash): bool
    {
        global $conn;

        $stmt = $conn->prepare(
            'UPDATE usuario
             SET email_confirmado = 1,
                 token_confirmacao_hash = NULL,
                 token_confirmacao_expira_em = NULL
             WHERE token_confirmacao_hash = ?
               AND token_confirmacao_expira_em > CURRENT_TIMESTAMP
               AND email_confirmado = 0'
        );
        if ($stmt === false) {
            throw new RuntimeException('Não foi possível preparar a validação do token.');
        }
        $stmt->bind_param('s', $tokenHash);
        $executado = $stmt->execute();
        $confirmouConta = $stmt->affected_rows === 1;
        $stmt->close();
        if (!$executado) {
            throw new RuntimeException('Não foi possível confirmar o endereço de e-mail.');
        }

        return $confirmouConta;
    }

    /**
     * Valida e consome um token, atualiza a senha e remove tokens da conta.
     * As operações são confirmadas juntas ou desfeitas pela transação.
     */
    public function redefinirSenha(string $tokenHash, string $passwordHash): bool
    {
        global $conn;

        $conn->begin_transaction();
        $stmt = $conn->prepare(
            'SELECT usuario_id FROM recuperacao_senha WHERE token_hash = ? AND expira_em > CURRENT_TIMESTAMP FOR UPDATE'
        );
        if ($stmt === false) {
            $conn->rollback();
            return false;
        }
        $stmt->bind_param('s', $tokenHash);
        $executado = $stmt->execute();
        $resultado = $executado ? $stmt->get_result()->fetch_assoc() : null;
        $stmt->close();
        if ($resultado === null) {
            $conn->rollback();
            return false;
        }

        $usuarioId = (int) $resultado['usuario_id'];
        $stmt = $conn->prepare('UPDATE usuario SET senha_hash = ? WHERE id = ?');
        if ($stmt === false) {
            $conn->rollback();
            return false;
        }
        $stmt->bind_param('si', $passwordHash, $usuarioId);
        $executado = $stmt->execute();
        $stmt->close();
        if (!$executado) {
            $conn->rollback();
            return false;
        }

        $stmt = $conn->prepare('DELETE FROM recuperacao_senha WHERE usuario_id = ?');
        if ($stmt === false) {
            $conn->rollback();
            return false;
        }
        $stmt->bind_param('i', $usuarioId);
        $executado = $stmt->execute();
        $stmt->close();
        if (!$executado) {
            $conn->rollback();
            return false;
        }

        $conn->commit();
        return true;
    }

    /**
     * Atualiza apenas os campos de usuário incluídos na lista permitida.
     * O identificador pode ser o e-mail (string) ou o ID (int).
     */
    public function atualizar(
        string|int $identificador,
        array $atributo_valor
    ): bool {
        global $conn;

        $permitidas = [
            'nome' => 'nome',
            'email' => 'email',
            'senha' => 'senha_hash',
            'senha_hash' => 'senha_hash',
            'link_github' => 'link_github',
            'link_linkedin' => 'link_linkedin',
            'perfil_lattes' => 'perfil_lattes',
            'tipo' => 'tipo'
        ];

        $sets = [];
        $valores = [];
        $tipos = '';

        foreach ($atributo_valor as $atributo => $valor) {
            if (!isset($permitidas[$atributo])) {
                continue;
            }

            if ($atributo === 'senha') {
                $valor = password_hash((string) $valor, PASSWORD_DEFAULT);
            }

            if ($valor instanceof BackedEnum) {
                $valor = $valor->value;
            }

            $sets[] = $permitidas[$atributo] . ' = ?';
            $valores[] = $valor;
            $tipos .= 's';
        }

        if (!$sets) {
            return false;
        }

        $coluna = is_string($identificador) ? 'email' : 'id';
        $tipos .= is_string($identificador) ? 's' : 'i';
        $valores[] = $identificador;

        $stmt = $conn->prepare(
            'UPDATE usuario SET ' . implode(', ', $sets) . " WHERE $coluna = ?"
        );

        if (!$stmt) {
            return false;
        }

        $bind = [$tipos];
        foreach ($valores as &$valor) {
            $bind[] = &$valor;
        }

        $okBind = call_user_func_array([$stmt, 'bind_param'], $bind);
        $ok = $okBind && $stmt->execute();
        $stmt->close();

        return $ok;
    }

    /**
     * Exclui um usuário pelo e-mail (string) ou pelo ID (int).
     * Retorna se o comando DELETE foi executado.
     */
    public function apagar(string|int $identificador): bool
    {
        global $conn;

        $coluna = is_string($identificador) ? 'email' : 'id';
        $tipo = is_string($identificador) ? 's' : 'i';

        $stmt = $conn->prepare("DELETE FROM usuario WHERE $coluna = ?");
        if (!$stmt) {
            return false;
        }

        $stmt->bind_param($tipo, $identificador);
        $removido = $stmt->execute();
        $stmt->close();
        return $removido;
    }
}
