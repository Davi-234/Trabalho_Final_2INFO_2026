<?php
require_once __DIR__ . '/../utilidades/util.php';

function responderConfirmacaoEmail(int $status, string $mensagem): void
{
    responderMensagem($status, $mensagem);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    responderConfirmacaoEmail(405, 'Método não permitido.');
}

$token = $_GET['token'] ?? null;
if (!is_string($token)) {
    responderConfirmacaoEmail(400, 'O link de confirmação é inválido ou expirou.');
}

try {
    require_once __DIR__ . '/../servicos/service.php';
    (new UsuarioService(new UsuarioDAO()))->confirmarEmail($token);
    responderConfirmacaoEmail(200, 'E-mail confirmado. Você já pode entrar na sua conta.');
} catch (InvalidArgumentException $erro) {
    responderConfirmacaoEmail(400, $erro->getMessage());
} catch (Throwable $erro) {
    error_log($erro->getMessage());
    responderConfirmacaoEmail(500, 'Não foi possível confirmar o e-mail. Tente novamente.');
}
