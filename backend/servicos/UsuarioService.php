<?php

require_once __DIR__ . '/../dao/dao.php';
require_once __DIR__ . '/../modelos/model.php';

class UsuarioService
{
    private UsuarioDAO $usuarioDAO;

    /**
     * Recebe o DAO que executará as consultas de usuário no banco.
     */
    public function __construct(UsuarioDAO $usuarioDAO)
    {
        $this->usuarioDAO = $usuarioDAO;
    }

    /**
     * Normaliza e valida os dados de uma conta antes de pedir ao DAO para cadastrá-la.
     * Lança InvalidArgumentException para dados inválidos e RuntimeException se falhar ao salvar.
     */
    public function adicionar(Usuario $usuario): void
    {
        // Remove espaços acidentais antes de validar e salvar os dados.
        $usuario->mudarNome(trim($usuario->pegarNome()));
        $usuario->mudarEmail(trim($usuario->pegarEmail()));
        $this->conferirUsuario($usuario);

        if (!$this->usuarioDAO->adicionar($usuario)) {
            throw new RuntimeException('Não foi possível realizar o cadastro.');
        }
    }

    /**
     * Confere as credenciais e retorna o usuário autenticado ou null.
     * Também migra para password_hash uma senha válida que ainda use o hash legado.
     */
    public function entrar(string $email, string $senha): ?Usuario
    {
        $email = trim($email);
        // null significa que os dados não autenticam nenhuma conta.
        if ($email === '' || $senha === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        $usuario = $this->usuarioDAO->buscar($email);
        if ($usuario === null) {
            return null;
        }

        $hashArmazenado = $usuario->pegarSenha();
        if (!password_verify($senha, $hashArmazenado)) {
            // Aceita hashes antigos só para migrá-los para password_hash no login.
            $hashLegado = hash('sha256', $senha);
            if (
                !preg_match('/\A[a-f0-9]{64}\z/i', $hashArmazenado) ||
                !hash_equals(strtolower($hashArmazenado), $hashLegado)
            ) {
                return null;
            }

            $novoHash = password_hash($senha, PASSWORD_DEFAULT);
            if (!$this->usuarioDAO->atualizarSenhaProtegida($usuario->pegarId(), $novoHash)) {
                throw new RuntimeException('Não foi possível atualizar a senha da conta.');
            }

            $usuario->mudarSenha($novoHash);
        }

        if (!$usuario->emailConfirmado()) {
            throw new DomainException('Confirme seu e-mail antes de entrar. Confira sua caixa de entrada ou solicite um novo link.');
        }

        return $usuario;
    }

    public function gerarTokenConfirmacaoEmail(string $email): ?string
    {
        $email = trim($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        $usuario = $this->usuarioDAO->buscar($email);
        if ($usuario === null || $usuario->emailConfirmado()) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiraEm = new DateTimeImmutable('+24 hours');
        if (!$this->usuarioDAO->criarTokenConfirmacaoEmail($usuario->pegarId(), $tokenHash, $expiraEm)) {
            throw new RuntimeException('Não foi possível gerar o link de confirmação.');
        }

        return $token;
    }

    public function confirmarEmail(string $token): void
    {
        if (
            !preg_match('/\A[a-f0-9]{64}\z/', $token) ||
            !$this->usuarioDAO->confirmarEmail(hash('sha256', $token))
        ) {
            throw new InvalidArgumentException('O link de confirmação é inválido ou expirou.');
        }
    }

    /**
     * Cria um token temporário de recuperação para o e-mail informado.
     * Retorna o token para envio ao usuário, ou null quando o e-mail não é válido/não existe.
     */
    public function gerarTokenRecuperacaoSenha(string $email): ?string
    {
        $email = trim($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        $usuario = $this->usuarioDAO->buscar($email);
        if ($usuario === null) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        // No banco fica somente o hash; o token original é enviado ao usuário.
        $tokenHash = hash('sha256', $token);
        $expiraEm = new DateTimeImmutable('+1 hour');
        if (!$this->usuarioDAO->criarTokenRecuperacao($usuario->pegarId(), $tokenHash, $expiraEm)) {
            throw new RuntimeException('Não foi possível gerar a recuperação de senha.');
        }

        return $token;
    }

    /**
     * Valida o token e a nova senha e pede ao DAO para atualizar a conta.
     * Lança InvalidArgumentException se a senha ou o token não forem aceitos.
     */
    public function redefinirSenha(string $token, string $novaSenha): void
    {
        // Valida antes de gastar uma consulta ao banco.
        $this->conferirSenha($novaSenha);
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            throw new \InvalidArgumentException('O link de recuperação é inválido ou expirou.');
        }

        $tokenHash = hash('sha256', $token);
        $passwordHash = password_hash($novaSenha, PASSWORD_DEFAULT);
        if (!$this->usuarioDAO->redefinirSenha($tokenHash, $passwordHash)) {
            throw new InvalidArgumentException('O link de recuperação é inválido ou expirou.');
        }
    }

    /**
     * Aplica as regras do cadastro: campos, limites, e-mail, links, senha e unicidade.
     * É privada porque só deve ser usada pelo fluxo de cadastro desta classe.
     */
    private function conferirUsuario(Usuario $usuario): void
    {
        $nome = $usuario->pegarNome();
        $email = $usuario->pegarEmail();
        if ($nome === '' || strlen($nome) > 100 || $email === '' || strlen($email) > 255 || $usuario->pegarSenha() === '') {
            throw new InvalidArgumentException('Informe nome, e-mail e senha válidos.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('O e-mail informado é inválido.');
        }

        // Reaproveita a mesma regra de URL no cadastro e na edição do perfil.
        $this->conferirLinkPerfil('GitHub', $usuario->pegarPerfilGithub());
        $this->conferirLinkPerfil('LinkedIn', $usuario->pegarPerfilLinkedin());
        $this->conferirSenha($usuario->pegarSenha(), false);

        if ($this->usuarioDAO->buscar($email) !== null) {
            throw new InvalidArgumentException('Este endereço de e-mail já está cadastrado.');
        }
    }

    /**
     * Busca uma conta por e-mail (string) ou ID (int), rejeitando identificadores vazios.
     * Retorna null quando o identificador é inválido ou o DAO não encontra usuário.
     */
    public function buscar(string|int $identificador): ?Usuario
    {
        // Evita consultar o banco com identificadores vazios ou impossíveis.
        if ((is_string($identificador) && trim($identificador) === '') || (is_int($identificador) && $identificador < 1)) {
            return null;
        }
        return $this->usuarioDAO->buscar($identificador);
    }

    /**
     * Valida o caminho gerado para a foto e salva-o na conta indicada pelo ID.
     * Lança InvalidArgumentException para caminho inválido ou RuntimeException se o DAO falhar.
     */
    public function atualizarFotoPerfil(int $id, string $caminho): void
    {
        // Só aceita caminhos com o nome aleatório e extensões gerados pelo controller.
        if (
            $id < 1 ||
            !preg_match('/\Aassets\/images\/perfil_[a-f0-9]{32}\.(jpg|png|webp)\z/', $caminho)
        ) {
            throw new InvalidArgumentException('Imagem de perfil inválida.');
        }
        if (!$this->usuarioDAO->atualizarFotoPerfil($id, $caminho)) {
            throw new RuntimeException('Não foi possível salvar a imagem do perfil.');
        }
    }

    /**
     * Valida e atualiza os dados editáveis do perfil e, opcionalmente, a senha.
     * Impede usar o e-mail de outra conta e lança exceções em caso de erro.
     */
    public function atualizarPerfil(
        int $id,
        string $nome,
        string $email,
        ?string $linkGithub,
        ?string $linkLinkedin,
        ?string $novaSenha = null
    ): void {
        $nome = trim($nome);
        $email = trim($email);
        $linkGithub = $linkGithub !== null ? trim($linkGithub) : null;
        $linkLinkedin = $linkLinkedin !== null ? trim($linkLinkedin) : null;

        if ($id < 1 || $nome === '' || strlen($nome) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            throw new InvalidArgumentException('Informe um nome e e-mail válidos.');
        }

        foreach (['GitHub' => $linkGithub, 'LinkedIn' => $linkLinkedin] as $nomeCampo => $link) {
            $this->conferirLinkPerfil($nomeCampo, $link);
        }

        $usuarioAtual = $this->usuarioDAO->buscar($id);
        if ($usuarioAtual === null) {
            throw new RuntimeException('Conta não encontrada.');
        }

        // E-mail pode continuar igual para esta conta, mas não pertencer a outra.
        $usuarioComEmail = $this->usuarioDAO->buscar($email);
        if ($usuarioComEmail !== null && $usuarioComEmail->pegarId() !== $id) {
            throw new InvalidArgumentException('Este endereço de e-mail já está cadastrado.');
        }

        // A senha só entra nos dados de atualização quando foi preenchida.
        $dados = [
            'nome' => $nome,
            'email' => $email,
            'link_github' => $linkGithub ?: null,
            'link_linkedin' => $linkLinkedin ?: null,
        ];
        if ($novaSenha !== null && $novaSenha !== '') {
            $this->conferirSenha($novaSenha, true);
            $dados['senha'] = $novaSenha;
        }

        if (!$this->usuarioDAO->atualizar($id, $dados)) {
            throw new RuntimeException('Não foi possível atualizar o perfil.');
        }
    }

    /**
     * Exclui a conta correspondente ao objeto recebido.
     * Lança RuntimeException se o ID não for válido ou se o DAO não conseguir excluir.
     */
    public function apagar(Usuario $usuario): void
    {
        // O DAO devolve false quando a exclusão não pôde ser concluída.
        if ($usuario->pegarId() < 1 || !$this->usuarioDAO->apagar($usuario->pegarId())) {
            throw new RuntimeException('Não foi possível excluir a conta.');
        }
    }

    /**
     * Aceita link opcional vazio; se preenchido, exige URL HTTP/HTTPS com tamanho permitido.
     */
    private function conferirLinkPerfil(string $nomeCampo, ?string $link): void
    {
        if ($link === null || trim($link) === '') {
            return;
        }

        $partes = parse_url($link);
        // Links sociais devem ser URLs completas e usar apenas HTTP ou HTTPS.
        if (
            strlen($link) > 255 ||
            filter_var($link, FILTER_VALIDATE_URL) === false ||
            !is_array($partes) ||
            !in_array(strtolower($partes['scheme'] ?? ''), ['http', 'https'], true)
        ) {
            throw new InvalidArgumentException("O link de {$nomeCampo} é inválido.");
        }
    }

    /**
     * Exige no mínimo 8 caracteres, maiúscula, minúscula, número e símbolo.
     * A flag $nova escolhe a mensagem adequada para senha nova ou cadastro.
     */
    private function conferirSenha(string $senha, bool $nova = true): void
    {
        // Mantém a política de senha igual no cadastro, perfil e recuperação.
        if (strlen($senha) < 8 || !preg_match('/[A-Z]/', $senha) || !preg_match('/[a-z]/', $senha) || !preg_match('/[0-9]/', $senha) || !preg_match('/[\W_]/', $senha)) {
            $mensagem = $nova
                ? 'A nova senha não atende aos requisitos mínimos de segurança.'
                : 'A senha não atende aos requisitos mínimos de segurança.';
            throw new InvalidArgumentException($mensagem);
        }
    }
}
