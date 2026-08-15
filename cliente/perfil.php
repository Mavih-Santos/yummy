<?php $base = '..'; $area = 'cliente'; $active = 'perfil'; require_once __DIR__ . '/../app/bootstrap.php'; Auth::guardClientPage('login.php', '../owner/dashboard.php'); ?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Meu perfil | Yummy</title>
  <link rel="stylesheet" href="../assets/css/app.css">
</head>
<body class="client-shell">
  <?php include '../components/header.php'; ?>
  <main class="client-main narrow profile-page">
    <div class="page-heading">
      <div>
        <p class="eyebrow">Cliente</p>
        <h1>Meu perfil</h1>
        <p>Complete ou atualize seus dados de acesso e contato.</p>
      </div>
    </div>

    <form class="form-panel profile-form" data-profile-form novalidate>
      <section class="profile-section">
        <div class="profile-section-heading">
          <h2>Dados pessoais</h2>
          <p>Seu nome é obrigatório. O e-mail é opcional.</p>
        </div>
        <div class="field">
          <label for="nome">Nome *</label>
          <input id="nome" name="nome" autocomplete="name" maxlength="80" required placeholder="Seu nome">
        </div>
        <div class="field">
          <label for="email">E-mail <span class="optional-label">Opcional</span></label>
          <input id="email" name="email" type="email" autocomplete="email" placeholder="voce@exemplo.com">
        </div>
      </section>

      <section class="profile-section">
        <div class="profile-section-heading">
          <h2>Acesso</h2>
          <p>Você pode atualizar o telefone usado no login e definir uma nova senha.</p>
        </div>
        <div class="field">
          <label for="telefone">Telefone *</label>
          <input id="telefone" name="telefone" type="tel" autocomplete="tel" inputmode="tel" required placeholder="(11) 99999-9999">
        </div>
        <div class="field">
          <label for="nova-senha">Nova senha <span class="optional-label">Opcional</span></label>
          <div class="password-field">
            <input id="nova-senha" name="nova_senha" type="password" autocomplete="new-password" minlength="4" placeholder="Deixe em branco para manter a atual">
            <button class="password-toggle" type="button" data-password-toggle="nova-senha" aria-label="Mostrar nova senha">Mostrar</button>
          </div>
          <small>Por segurança, a senha atual não é exibida.</small>
        </div>
        <div class="field" data-confirm-password-field hidden>
          <label for="confirmar-senha">Confirmar nova senha</label>
          <div class="password-field">
            <input id="confirmar-senha" name="confirmar_senha" type="password" autocomplete="new-password" minlength="4">
            <button class="password-toggle" type="button" data-password-toggle="confirmar-senha" aria-label="Mostrar confirmação da senha">Mostrar</button>
          </div>
          <small class="field-error" data-password-error></small>
        </div>
      </section>

      <div class="alert error" data-profile-error hidden></div>
      <div class="alert success" data-profile-success hidden></div>
      <div class="profile-actions">
        <a class="btn btn-secondary" href="cardapio.php">Cancelar</a>
        <button class="btn btn-primary" type="submit">Salvar alterações</button>
      </div>
    </form>
  </main>
  <?php include '../components/footer.php'; ?>
  <script src="../assets/js/perfil.js"></script>
</body>
</html>
