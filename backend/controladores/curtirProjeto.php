<?php

require_once __DIR__ . '/../seguranca/sessao.php';
require_once __DIR__ . '/../dao/dao.php';
require_once __DIR__ . '/../utilidades/util.php';

iniciarSessaoProtegida();

if (!isset($_SESSION['usuario_id']) || !is_int($_SESSION['usuario_id'])) {
    responderDados(401, ['sucesso' => false, 'mensagem' => 'Entre na sua conta para curtir.']);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    responderDados(405, ['sucesso' => false, 'mensagem' => 'Método não permitido.']);
}

try {
    $dados = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($dados)) {
        responderDados(400, ['sucesso' => false, 'mensagem' => 'Os dados enviados são inválidos.']);
    }

    $projetoId = filter_var($dados['projeto_id'] ?? null, FILTER_VALIDATE_INT);
    $curtir = $dados['curtir'] ?? null;
    if (
        !tokenDeSegurancaValido($dados['csrf_token'] ?? null)
        || !is_int($projetoId)
        || $projetoId < 1
        || !is_bool($curtir)
    ) {
        responderDados(400, ['sucesso' => false, 'mensagem' => 'Dados da curtida inválidos.']);
    }

    $projetoDAO = new ProjetoDAO();
    if ($projetoDAO->buscarProjetoPublico($projetoId) === null) {
        responderDados(404, ['sucesso' => false, 'mensagem' => 'Projeto não encontrado.']);
    }

    $curtidaDAO = new CurtidaProjetoDAO();
    if (!$curtidaDAO->tabelaDisponivel()) {
        responderDados(503, [
            'sucesso' => false,
            'mensagem' => 'As curtidas ainda não estão habilitadas no banco de dados.',
        ]);
    }
    $curtidaDAO->definirCurtida($projetoId, $_SESSION['usuario_id'], $curtir);

    responderDados(200, [
        'sucesso' => true,
        'curtiu' => $curtir,
        'curtidas' => $curtidaDAO->contarCurtidasPorProjeto($projetoId),
    ]);
} catch (JsonException) {
    responderDados(400, ['sucesso' => false, 'mensagem' => 'Os dados enviados são inválidos.']);
} catch (InvalidArgumentException $erro) {
    responderDados(422, ['sucesso' => false, 'mensagem' => $erro->getMessage()]);
} catch (Throwable $erro) {
    error_log($erro->getMessage());
    responderDados(500, ['sucesso' => false, 'mensagem' => 'Não foi possível atualizar a curtida.']);
}
