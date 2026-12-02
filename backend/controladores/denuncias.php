<?php
require_once __DIR__ . '/../seguranca/sessao.php';
require_once __DIR__ . '/../servicos/service.php';
require_once __DIR__ . '/../utilidades/util.php';

function responderDenuncia(int $status, array $dados): never
{
    responderDados($status, $dados);
}

iniciarSessaoProtegida();
if (!isset($_SESSION['usuario_id']) || !is_int($_SESSION['usuario_id'])) {
    responderDenuncia(401, ['sucesso' => false, 'mensagem' => 'Entre na sua conta para denunciar.']);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    responderDenuncia(405, ['sucesso' => false, 'mensagem' => 'Método não permitido.']);
}

if (!tokenDeSegurancaValido($_POST['csrf_token'] ?? null)) {
    responderDenuncia(403, ['sucesso' => false, 'mensagem' => 'Token de segurança inválido. Atualize a página e tente novamente.']);
}

$tipo = $_POST['tipo'] ?? null;
$idInformado = $_POST['id'] ?? null;
$id = is_string($idInformado)
    ? filter_var($idInformado, FILTER_VALIDATE_INT)
    : false;
$motivo = $_POST['motivo'] ?? null;
if (
    !is_string($tipo) ||
    !in_array($tipo, ['projeto', 'comentario', 'usuario'], true) ||
    $id === false ||
    $id === null ||
    $id < 1 ||
    !is_string($motivo)
) {
    responderDenuncia(400, ['sucesso' => false, 'mensagem' => 'Dados da denúncia inválidos.']);
}

$motivo = trim($motivo);
$quantidadeCaracteres = preg_match_all('/./us', $motivo);
if ($quantidadeCaracteres === false || $quantidadeCaracteres < 1 || $quantidadeCaracteres > 100) {
    responderDenuncia(422, ['sucesso' => false, 'mensagem' => 'Informe um motivo com até 100 caracteres.']);
}

try {
    $denunciante = (new UsuarioDAO())->buscar($_SESSION['usuario_id']);
    if ($denunciante === null) {
        responderDenuncia(401, ['sucesso' => false, 'mensagem' => 'Sua conta não foi encontrada. Entre novamente.']);
    }

    switch ($tipo) {
        case 'projeto':
            $denunciado = (new ProjetoDAO())->buscar($id);
            if ($denunciado === null || !$denunciado->ehPublico()) {
                responderDenuncia(404, ['sucesso' => false, 'mensagem' => 'Projeto não encontrado.']);
            }
            if ($denunciado->pegarDono()->pegarId() === $denunciante->pegarId()) {
                responderDenuncia(422, ['sucesso' => false, 'mensagem' => 'Não é possível denunciar seu próprio projeto.']);
            }
            break;

        case 'comentario':
            $denunciado = (new ComentarioDAO())->buscar($id);
            if ($denunciado === null || !$denunciado->pegarProjeto()->ehPublico()) {
                responderDenuncia(404, ['sucesso' => false, 'mensagem' => 'Comentário não encontrado.']);
            }
            if ($denunciado->pegarDono()->pegarId() === $denunciante->pegarId()) {
                responderDenuncia(422, ['sucesso' => false, 'mensagem' => 'Não é possível denunciar seu próprio comentário.']);
            }
            break;

        case 'usuario':
            $denunciado = (new UsuarioDAO())->buscar($id);
            if ($denunciado === null) {
                responderDenuncia(404, ['sucesso' => false, 'mensagem' => 'Usuário não encontrado.']);
            }
            if ($denunciado->pegarId() === $denunciante->pegarId()) {
                responderDenuncia(422, ['sucesso' => false, 'mensagem' => 'Não é possível denunciar sua própria conta.']);
            }
            break;
    }

    (new DenunciaService(new DenunciaDAO()))->adicionar(
        new Denuncia($motivo, $denunciante, $denunciado)
    );
    registrarAtividade('denuncia_criada', $denunciante->pegarId(), $tipo, $id);
    responderDenuncia(201, ['sucesso' => true, 'mensagem' => 'Denúncia enviada para análise.']);
} catch (Throwable $erro) {
    error_log($erro->getMessage());
    responderDenuncia(500, ['sucesso' => false, 'mensagem' => 'Não foi possível enviar a denúncia.']);
}
