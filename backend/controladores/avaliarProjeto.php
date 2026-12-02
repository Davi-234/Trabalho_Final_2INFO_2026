<?php
require_once __DIR__ . '/../seguranca/sessao.php';
require_once __DIR__ . '/../dao/dao.php';
require_once __DIR__ . '/../servicos/service.php';
require_once __DIR__ . '/../utilidades/util.php';

function responderAvaliacao(int $status, array $dados): never
{
    responderDados($status, $dados);
}

iniciarSessaoProtegida();
if (!isset($_SESSION['usuario_id']) || !is_int($_SESSION['usuario_id'])) {
    responderAvaliacao(401, ['sucesso' => false, 'mensagem' => 'Entre na sua conta para avaliar.']);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    responderAvaliacao(405, ['sucesso' => false, 'mensagem' => 'Método não permitido.']);
}

try {
    $dados = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($dados)) {
        responderAvaliacao(400, ['sucesso' => false, 'mensagem' => 'Os dados enviados são inválidos.']);
    }
    if (
        !tokenDeSegurancaValido($dados['csrf_token'] ?? null)
        || filter_var($dados['projeto_id'] ?? null, FILTER_VALIDATE_INT) < 1
        || filter_var($dados['nota'] ?? null, FILTER_VALIDATE_INT) < 1
        || filter_var($dados['nota'] ?? null, FILTER_VALIDATE_INT) > 5
    ) {
        responderAvaliacao(400, ['sucesso' => false, 'mensagem' => 'Dados da avaliação inválidos.']);
    }

    $projetoId = (int) $dados['projeto_id'];
    $nota = (int) $dados['nota'];
    $usuario = (new UsuarioDAO())->buscar($_SESSION['usuario_id']);
    $projeto = (new ProjetoDAO())->buscarProjetoPublico($projetoId);
    if ($usuario === null || $projeto === null) {
        responderAvaliacao(404, ['sucesso' => false, 'mensagem' => 'Projeto não encontrado.']);
    }

    $avaliacao = new Avaliacao($nota, $projeto, $usuario);
    (new AvaliacaoService(new AvaliacaoDAO()))->salvar($avaliacao);
    registrarAtividade('projeto_avaliado', $_SESSION['usuario_id'], 'projeto', $projetoId);
    responderAvaliacao(200, ['sucesso' => true, 'mensagem' => 'Avaliação salva ou atualizada.']);
} catch (JsonException) {
    responderAvaliacao(400, ['sucesso' => false, 'mensagem' => 'Os dados enviados são inválidos.']);
} catch (InvalidArgumentException $erro) {
    responderAvaliacao(422, ['sucesso' => false, 'mensagem' => $erro->getMessage()]);
} catch (DomainException $erro) {
    responderAvaliacao(409, ['sucesso' => false, 'mensagem' => $erro->getMessage()]);
} catch (Throwable $erro) {
    error_log($erro->getMessage());
    responderAvaliacao(500, ['sucesso' => false, 'mensagem' => 'Não foi possível salvar a avaliação.']);
}
