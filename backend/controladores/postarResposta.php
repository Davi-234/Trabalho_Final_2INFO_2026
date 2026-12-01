<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../seguranca/sessao.php';
require_once __DIR__ . '/../dao/dao.php';
require_once __DIR__ . '/../servicos/service.php';

try {
    exigirUsuarioAutenticado();

    $json = file_get_contents('php://input');
    $dados = json_decode($json, true);

    if (!is_array($dados)) {
        throw new Exception('Dados JSON inválidos.');
    }

    $idUsuario = $_SESSION['usuario_id'];
    $idPai = filter_var($dados['id_pai'] ?? null, FILTER_VALIDATE_INT);
    $idProj = filter_var($dados['id_p'] ?? null, FILTER_VALIDATE_INT);
    $comentario = trim($dados['resposta'] ?? '');

    (new ComentarioService(new ComentarioDAO()))->add(null, $comentario, new DateTime(), $idUsuario, $idProj, $idPai);

    echo json_encode([
        'status' => 'sucesso',
        'mensagem' => 'Comentário salvo!'
    ]);
} catch (Exception $erro) {
    http_response_code(400);

    echo json_encode([
        'status' => 'erro',
        'mensagem' => $erro->getMessage()
    ]);
}

exit;
