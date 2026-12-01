<?php
require_once __DIR__ . '/../seguranca/sessao.php';
require_once __DIR__ . '/../dao/dao.php';
require_once __DIR__ . '/../servicos/service.php';
require_once __DIR__ . '/../utilidades/util.php';

function responderGerenciamentoComentario(int $status, array $dados): never
{
    responderDados($status, $dados);
}

iniciarSessaoProtegida();
if (!isset($_SESSION['usuario_id']) || !is_int($_SESSION['usuario_id'])) {
    responderGerenciamentoComentario(401, ['sucesso' => false, 'mensagem' => 'Entre na sua conta.']);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    responderGerenciamentoComentario(405, ['sucesso' => false, 'mensagem' => 'Método não permitido.']);
}

try {
    $dados = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($dados)) {
        responderGerenciamentoComentario(400, ['sucesso' => false, 'mensagem' => 'Os dados enviados são inválidos.']);
    }
    $id = filter_var($dados['id'] ?? null, FILTER_VALIDATE_INT);
    $acao = $dados['acao'] ?? null;
    if (
        !tokenDeSegurancaValido($dados['csrf_token'] ?? null)
        || $id === false
        || $id < 1
        || !in_array($acao, ['editar', 'excluir'], true)
    ) {
        responderGerenciamentoComentario(400, ['sucesso' => false, 'mensagem' => 'Dados do comentário inválidos.']);
    }

    $service = new ComentarioService(new ComentarioDAO());
    if ($acao === 'excluir') {
        $service->apagarDoUsuario($id, $_SESSION['usuario_id']);
    } else {
        if (!is_string($dados['conteudo'] ?? null)) {
            responderGerenciamentoComentario(422, ['sucesso' => false, 'mensagem' => 'Informe o conteúdo do comentário.']);
        }
        $comentario = (new ComentarioDAO())->buscarDoUsuario($id, $_SESSION['usuario_id']);
        if ($comentario === null) {
            responderGerenciamentoComentario(404, ['sucesso' => false, 'mensagem' => 'Comentário não encontrado.']);
        }
        $comentario->mudarConteudo($dados['conteudo']);
        $service->atualizarDoUsuario($id, $_SESSION['usuario_id'], $comentario);
    }
    registrarAtividade(
        $acao === 'excluir' ? 'comentario_excluido' : 'comentario_editado',
        $_SESSION['usuario_id'],
        'comentario',
        $id
    );
    responderGerenciamentoComentario(200, ['sucesso' => true, 'mensagem' => 'Operação concluída.']);
} catch (JsonException) {
    responderGerenciamentoComentario(400, ['sucesso' => false, 'mensagem' => 'Os dados enviados são inválidos.']);
} catch (InvalidArgumentException $erro) {
    responderGerenciamentoComentario(422, ['sucesso' => false, 'mensagem' => $erro->getMessage()]);
} catch (RuntimeException $erro) {
    responderGerenciamentoComentario(404, ['sucesso' => false, 'mensagem' => $erro->getMessage()]);
} catch (Throwable $erro) {
    error_log($erro->getMessage());
    responderGerenciamentoComentario(500, ['sucesso' => false, 'mensagem' => 'Não foi possível concluir a operação.']);
}
