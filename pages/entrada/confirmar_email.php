<?php
require_once __DIR__ . '/../../backend/seguranca/sessao.php';
$csrfToken = pegarTokenDeSeguranca();
?>
<!doctype html>
<html lang="pt-BR">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Confirmar e-mail</title>
  <link rel="stylesheet" href="../../assets/css/entrada/login.css">
  <link rel="stylesheet" href="../../assets/css/utilidades/estilo_principal.css">
  <link rel="icon" type="image/png" href="../../assets/images/logo.png">
</head>

<body>
  <main>
    <section id="login-container">
      <div id="login-box">
        <h1 class="section-title">Confirme seu e-mail</h1>
        <p id="mensagem-confirmacao" role="status" aria-live="polite">
          Se você já criou uma conta, informe o e-mail para receber um novo link.
        </p>
        <form id="form-reenvio">
          <label for="email-confirmacao">E-mail</label>
          <input id="email-confirmacao" type="email" name="email" autocomplete="email" required>
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
          <button type="submit">Reenviar link</button>
        </form>
        <p><a href="login.html">Voltar ao login</a></p>
      </div>
    </section>
  </main>
  <script src="../../assets/js/entrada/confirmar_email.js"></script>
</body>

</html>
