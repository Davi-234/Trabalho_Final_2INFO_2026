<?php
require_once __DIR__ . '/../utilidades/util.php';
require_once __DIR__ . '/../seguranca/sessao.php';
iniciarSessaoProtegida();

function responderAcessoAdmin(int $status, bool $sucesso, string $mensagem): void
{
    responderMensagem($status, $mensagem, $sucesso);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderAcessoAdmin(405, false, 'Método não permitido.');
}

$email = $_POST['email'] ?? null;
$senha = $_POST['senha'] ?? null;
if (!is_string($email) || !is_string($senha) || trim($email) === '' || $senha === '') {
    responderAcessoAdmin(400, false, 'Informe e-mail e senha.');
}

try {
    require_once __DIR__ . '/../servicos/service.php';

    $usuario = (new UsuarioService(new UsuarioDAO()))->entrar($email, $senha);
    if ($usuario === null || $usuario->pegarTipo() !== NivelUsuario::ADM) {
        responderAcessoAdmin(401, false, 'E-mail ou senha de administrador inválidos.');
    }

    session_regenerate_id(true);
    $_SESSION['usuario_id'] = $usuario->pegarId();
    $_SESSION['usuario_nome'] = $usuario->pegarNome();
    $_SESSION['usuario_tipo'] = $usuario->pegarTipo()->value;

    responderAcessoAdmin(200, true, 'Login de administrador realizado.');
} catch (Throwable $erro) {
    error_log($erro->getMessage());
    responderAcessoAdmin(500, false, 'Não foi possível concluir o login. Tente novamente.');
}
