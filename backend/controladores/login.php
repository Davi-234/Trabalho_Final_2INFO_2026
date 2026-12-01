<?php
require_once __DIR__ . '/../seguranca/sessao.php';
require_once __DIR__ . '/../utilidades/util.php';
iniciarSessaoProtegida();

function responderAcesso(int $status, bool $sucesso, string $mensagem): void
{
    responderMensagem($status, $mensagem, $sucesso);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderAcesso(405, false, 'Método não permitido.');
}

$email = $_POST['email'] ?? null;
$senha = $_POST['senha'] ?? null;
if (!is_string($email) || !is_string($senha) || trim($email) === '' || $senha === '') {
    responderAcesso(400, false, 'Informe um e-mail e uma senha válidos.');
}

try {
    require_once __DIR__ . '/../servicos/service.php';

    $usuarioService = new UsuarioService(new UsuarioDAO());
    $usuario = $usuarioService->entrar($email, $senha);

    if ($usuario === null) {
        responderAcesso(401, false, 'E-mail ou senha inválidos.');
    }

    session_regenerate_id(true);
    $_SESSION['usuario_id'] = $usuario->pegarId();
    $_SESSION['usuario_nome'] = $usuario->pegarNome();
    $_SESSION['usuario_tipo'] = $usuario->pegarTipo()->value;

    registrarAtividade('login', $usuario->pegarId());
    responderAcesso(200, true, 'Login realizado com sucesso.');
    
} catch (DomainException $erro) {
    responderAcesso(403, false, $erro->getMessage());
} catch (Throwable $erro) {
    error_log($erro->getMessage());
    responderAcesso(500, false, 'Não foi possível concluir o login. Tente novamente.');
}

?>