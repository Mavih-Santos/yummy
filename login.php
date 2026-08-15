<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
Auth::redirectAuthenticated('cliente/cardapio.php', 'owner/dashboard.php');
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Acesso da loja | Yummy</title>
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="auth">
  <main class="auth-card">
    <div class="auth-brand"><img src="assets/images/logo-yummy.png" alt=""><span>Yummy</span></div>
    <h1>Acesso da loja</h1>
    <p>Entre com o e-mail e a senha cadastrados para o estabelecimento.</p>
    <form data-owner-login-form novalidate>
      <div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" autocomplete="email" required></div>
      <div class="field"><label for="senha">Senha</label><input id="senha" name="senha" type="password" autocomplete="current-password" required minlength="6"></div>
      <div class="alert error" data-login-alert hidden></div>
      <button class="btn btn-primary full" type="submit">Entrar</button>
    </form>
    <p class="auth-note"><a class="link" href="cliente/login.php">Acesso do cliente</a></p>
  </main>
  <script src="assets/js/api.js"></script>
  <script src="assets/js/owner-login.js"></script>
</body>
</html>
