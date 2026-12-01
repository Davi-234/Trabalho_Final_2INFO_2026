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
	responderCadastro(201, true, 'Cadastro realizado com sucesso.');
} catch (InvalidArgumentException $erro) {
	responderCadastro(422, false, $erro->getMessage());
} catch (Throwable $erro) {
	error_log($erro->getMessage());
	responderCadastro(500, false, 'Não foi possível concluir o cadastro. Tente novamente.');
}
