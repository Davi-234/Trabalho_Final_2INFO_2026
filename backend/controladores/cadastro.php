<?php
require_once __DIR__ . '/../utilidades/util.php';

function responderCadastro(int $status, bool $sucesso, string $mensagem): void
{
	responderMensagem($status, $mensagem, $sucesso);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	responderCadastro(405, false, 'Método não permitido.');
}

$nome = $_POST['nome'] ?? null;
$email = $_POST['email'] ?? null;
$senha = $_POST['senha'] ?? null;
$linkGithub = $_POST['link_github'] ?? null;
$linkLinkedin = $_POST['link_linkedin'] ?? null;

if (!is_string($nome) || !is_string($email) || !is_string($senha)) {
	responderCadastro(400, false, 'Dados obrigatórios do cadastro não foram enviados.');
}

if (
	($linkGithub !== null && !is_string($linkGithub)) ||
	($linkLinkedin !== null && !is_string($linkLinkedin))
) {
	responderCadastro(400, false, 'Os links informados são inválidos.');
}

try {
	require_once __DIR__ . '/../servicos/service.php';

	$usuario = new Usuario(
		trim($nome),
		trim($email),
		$senha,
		$linkGithub ?: null,
		$linkLinkedin ?: null
	);

	$usuarioService = new UsuarioService(new UsuarioDAO());
	$usuarioService->adicionar($usuario);
	registrarAtividade('usuario_cadastrado');

	$token = null;
	try {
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

		$token = $usuarioService->gerarTokenConfirmacaoEmail(trim($email));
		if ($token === null) {
			throw new RuntimeException('Não foi possível gerar o link de confirmação.');
		}

		require_once __DIR__ . '/../servicos/enviarEmail.php';
		$link = $baseUrl . '/pages/entrada/confirmar_email.php?token=' . rawurlencode($token);
		(new SendPulseEmailService())->enviarConfirmacaoEmail(trim($email), $link);
	} catch (Throwable $erroEnvio) {
		if (is_string($token)) {
			try {
				(new UsuarioDAO())->removerTokenConfirmacaoEmail(hash('sha256', $token));
			} catch (Throwable $erroLimpeza) {
				error_log($erroLimpeza->getMessage());
			}
		}
		error_log($erroEnvio->getMessage());
		responderCadastro(
			201,
			true,
			'Conta criada, mas não foi possível enviar o e-mail. Acesse a tela de login para solicitar outro link de confirmação.'
		);
	}

	responderCadastro(201, true, 'Cadastro realizado. Enviamos um link para confirmar seu e-mail antes do primeiro login.');
} catch (InvalidArgumentException $erro) {
	responderCadastro(422, false, $erro->getMessage());
} catch (Throwable $erro) {
	error_log($erro->getMessage());
	responderCadastro(500, false, 'Não foi possível concluir o cadastro. Tente novamente.');
}
