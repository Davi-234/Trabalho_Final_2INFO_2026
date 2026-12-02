<?php
require_once __DIR__ . '/../seguranca/sessao.php';
require_once __DIR__ . '/../utilidades/util.php';

function responderComentario(int $status, array $dados): never
{
    responderDados($status, $dados);
}

iniciarSessaoProtegida();
if (!isset($_SESSION['usuario_id']) || !is_int($_SESSION['usuario_id'])) {
    responderComentario(401, ['sucesso' => false, 'mensagem' => 'Entre na sua conta para comentar.']);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    responderComentario(405, ['sucesso' => false, 'mensagem' => 'Método não permitido.']);
}

try {
    $dados = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    responderComentario(400, ['sucesso' => false, 'mensagem' => 'Os dados enviados são inválidos.']);
}

if (!is_array($dados) || !tokenDeSegurancaValido($dados['csrf_token'] ?? null)) {
    responderComentario(403, ['sucesso' => false, 'mensagem' => 'Token de segurança inválido. Atualize a página e tente novamente.']);
}

$idProjetoInformado = $dados['id_p'] ?? null;
$idProjeto = is_int($idProjetoInformado) || is_string($idProjetoInformado)
    ? filter_var($idProjetoInformado, FILTER_VALIDATE_INT)
    : false;
$conteudo = $dados['resposta'] ?? null;
if ($idProjeto === false || $idProjeto === null || $idProjeto < 1 || !is_string($conteudo)) {
    responderComentario(400, ['sucesso' => false, 'mensagem' => 'Dados do comentário inválidos.']);
}

$comentarioPaiId = null;
$comentarioPaiInformado = $dados['comentario_pai_id'] ?? null;
if ($comentarioPaiInformado !== null) {
    $comentarioPaiIdValidado = is_int($comentarioPaiInformado) || is_string($comentarioPaiInformado)
        ? filter_var($comentarioPaiInformado, FILTER_VALIDATE_INT)
        : false;
    if ($comentarioPaiIdValidado === false || $comentarioPaiIdValidado < 1) {
        responderComentario(400, ['sucesso' => false, 'mensagem' => 'Comentário respondido inválido.']);
    }
    $comentarioPaiId = (int) $comentarioPaiIdValidado;
}

$conteudo = trim($conteudo);
$quantidadeCaracteres = preg_match_all('/./us', $conteudo);
if (
    $quantidadeCaracteres === false ||
    $quantidadeCaracteres < 1 ||
    preg_match('/\A[\p{Z}\s]*\z/u', $conteudo) === 1
) {
    responderComentario(422, ['sucesso' => false, 'mensagem' => 'Escreva um comentário antes de publicar.']);
}
if ($quantidadeCaracteres > 500) {
    responderComentario(422, ['sucesso' => false, 'mensagem' => 'O comentário deve ter até 500 caracteres.']);
}

try {
    require_once __DIR__ . '/../dao/dao.php';
    require_once __DIR__ . '/../servicos/service.php';

    $usuario = (new UsuarioDAO())->buscar($_SESSION['usuario_id']);
    if ($usuario === null) {
        responderComentario(401, ['sucesso' => false, 'mensagem' => 'Sua conta não foi encontrada. Entre novamente.']);
    }

    $projeto = (new ProjetoDAO())->buscarProjetoPublico($idProjeto);
    if ($projeto === null) {
        responderComentario(404, ['sucesso' => false, 'mensagem' => 'Projeto não encontrado ou não está público.']);
    }

    $comentarioService = new ComentarioService(new ComentarioDAO());
    $comentarioPai = null;
    if ($comentarioPaiId !== null) {
        $comentarioPai = $comentarioService->buscar($comentarioPaiId);
        if (
            $comentarioPai === null
            || $comentarioPai->pegarProjeto()->pegarId() !== $idProjeto
        ) {
            responderComentario(404, ['sucesso' => false, 'mensagem' => 'Comentário não encontrado neste projeto.']);
        }
        if ($comentarioPai->pegarPai() !== null) {
            responderComentario(422, ['sucesso' => false, 'mensagem' => 'Responda a um comentário principal.']);
        }
    }

    $comentario = new Comentario($usuario, $conteudo, $projeto, $comentarioPai);
    $comentarioService->adicionar($comentario);

    registrarAtividade('comentario_publicado', $_SESSION['usuario_id'], 'projeto', $idProjeto);
    responderComentario(201, ['sucesso' => true, 'mensagem' => 'Comentário publicado.']);
} catch (InvalidArgumentException $erro) {
    responderComentario(422, ['sucesso' => false, 'mensagem' => $erro->getMessage()]);
} catch (Throwable $erro) {
    error_log($erro->getMessage());
    responderComentario(500, ['sucesso' => false, 'mensagem' => 'Não foi possível publicar o comentário.']);
}
