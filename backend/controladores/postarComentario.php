<?php
header('Content-Type: application/json');

$json = file_get_contents('php://input');
$dados = json_decode($json, true);

if ($dados) {
    $idUsuario = $dados['id_u'];
    $idProjeto = $dados['id_p'];
    $comentario = $dados['resposta'];
    $data = $dados['data'];

    echo json_encode([
        'status' => 'sucesso',
        'mensagem' => 'Comentário salvo!',
        'recebido' => $dados
    ]);
} else {
    echo json_encode([
        'status' => 'erro',
        'mensagem' => 'Nenhum dado recebido'
    ]);
}

require_once __DIR__ . "\..\..\backend\dao\dao.php";
require_once __DIR__ . "\..\..\backend\servicos\service.php";
(new ComentarioService(new ComentarioDAO()))->add(null, $comentario, $data, $idUsuario, $idProjeto);
?>