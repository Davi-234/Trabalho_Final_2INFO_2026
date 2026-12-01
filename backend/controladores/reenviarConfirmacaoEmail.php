<?php
require_once __DIR__ . '/../utilidades/util.php';
require_once __DIR__ . '/../seguranca/sessao.php';
iniciarSessaoProtegida();

function responderReenvioConfirmacao(int $status, string $mensagem): void
{
    responderMensagem($status, $mensagem);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    responderReenvioConfirmacao(405, 'Método não permitido.');
}

$email = $_POST['email'] ?? null;
if (!tokenDeSegurancaValido($_POST['csrf_token'] ?? null)) {
    responderReenvioConfirmacao(403, 'Atualize a página e tente novamente.');
}
if (!is_string($email) || !filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
    responderReenvioConfirmacao(422, 'Informe um endereço de e-mail válido.');
}

$token = null;
$usuarioDAO = null;
try {
    require_once __DIR__ . '/../servicos/service.php';
    $usuarioDAO = new UsuarioDAO();
    $usuarioService = new UsuarioService($usuarioDAO);
    $token = $usuarioService->gerarTokenConfirmacaoEmail(trim($email));

    if ($token !== null) {
        require_once __DIR__ . '/../configuracao/ambiente.php';
        carregarAmbiente();
        $baseUrl = rtrim((string) getenv('DEVSHARE_BASE_URL'), '/');
        $partesUrl = parse_url($baseUrl);
        if (
            !is_array($partesUrl) ||
            !in_array($partesUrl['scheme'] ?? '', ['https', 'http'], true) ||
            empty($partesUrl['host'])
        ) {
            throw new RuntimeException('DEVSHARE_BASE_URL não está configurada corretamente.');
        }

        require_once __DIR__ . '/../servicos/enviarEmail.php';
        $link = $baseUrl . '/pages/entrada/confirmar_email.php?token=' . rawurlencode($token);
        (new SendPulseEmailService())->enviarConfirmacaoEmail(trim($email), $link);
    }

    responderReenvioConfirmacao(
        200,
        'Se a conta existir e ainda não estiver confirmada, enviaremos um novo link.'
    );
} catch (Throwable $erro) {
    if (is_string($token) && $usuarioDAO instanceof UsuarioDAO) {
        try {
            $usuarioDAO->removerTokenConfirmacaoEmail(hash('sha256', $token));
        } catch (Throwable $erroLimpeza) {
            error_log($erroLimpeza->getMessage());
        }
    }
    error_log($erro->getMessage());
    responderReenvioConfirmacao(503, 'Não foi possível enviar o link agora. Tente novamente mais tarde.');
}
