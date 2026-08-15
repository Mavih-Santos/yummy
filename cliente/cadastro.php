<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';
Auth::redirectAuthenticated('cardapio.php', '../owner/dashboard.php');
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Criar conta | Yummy</title>
  <link rel="stylesheet" href="../assets/css/app.css">
</head>
<body class="auth">
  <main class="auth-card auth-card-client">
    <div class="auth-brand"><img src="../assets/images/logo-yummy.png" alt=""><span>Yummy</span></div>
    <p class="eyebrow auth-eyebrow">Cliente</p>
    <h1>Criar conta</h1>
    <p>Cadastre seus dados para fazer pedidos.</p>
    <form data-client-register-form novalidate>
      <div class="field"><label for="nome">Nome</label><input id="nome" name="nome" autocomplete="name" maxlength="100" required></div>
      <div class="field"><label for="email">E-mail <span class="optional-label">Opcional</span></label><input id="email" name="email" type="email" autocomplete="email"></div>
      <div class="field"><label for="telefone">Telefone</label><input id="telefone" name="telefone" type="tel" autocomplete="tel" inputmode="tel" placeholder="(11) 99999-9999" required></div>
      <div class="field"><label for="senha">Senha</label><input id="senha" name="senha" type="password" autocomplete="new-password" minlength="6" required></div>
      <div class="field"><label for="confirmar-senha">Confirmar senha</label><input id="confirmar-senha" name="confirmar_senha" type="password" autocomplete="new-password" minlength="6" required></div>
      <div class="alert error" data-register-alert hidden></div>
      <button class="btn btn-primary full" type="submit">Criar conta</button>
    </form>
    <p class="auth-note">Já tem conta? <a class="link" href="login.php">Entrar</a></p>
  </main>
  <script src="../assets/js/api.js"></script>
  <script src="../assets/js/cliente-cadastro.js"></script>
</body>
</html>
