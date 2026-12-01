<?php
require_once __DIR__ . '/../seguranca/sessao.php';
require_once __DIR__ . '/../utilidades/util.php';
iniciarSessaoProtegida();

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !tokenDeSegurancaValido($_POST['csrf_token'] ?? null)
) {
    http_response_code(400);
    exit('Solicitação inválida.');
}

$eraAdministrador = ($_SESSION['usuario_tipo'] ?? null) === 'adm';
$usuarioId = isset($_SESSION['usuario_id']) && is_int($_SESSION['usuario_id'])
    ? $_SESSION['usuario_id']
    : null;
registrarAtividade('logout', $usuarioId);
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $params['path'],
        'domain' => $params['domain'],
        'secure' => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => $params['samesite'] ?? 'Lax',
    ]);
}

session_destroy();
$destino = $eraAdministrador
    ? '../../pages/admin/adm.html'
    : '../../pages/entrada/login.html';
header('Location: ' . $destino, true, 303);
exit;