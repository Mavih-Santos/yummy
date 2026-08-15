<?php
$base = $base ?? '..';
$area = $area ?? 'cliente';
$active = $active ?? '';
?>
<header class="client-header">
  <a class="client-brand" href="<?= $area === 'owner' ? $base . '/owner/dashboard.php' : $base . '/cliente/cardapio.php' ?>">
    <img src="<?= $base ?>/assets/images/logo-yummy.png" alt=""><span>Yummy</span>
  </a>
  <?php if ($area === 'owner'): ?>
    <button class="mobile-menu" type="button" data-menu-toggle aria-expanded="false" aria-label="Abrir menu">☰</button>
    <nav class="owner-nav" data-menu>
      <a class="<?= $active === 'dashboard' ? 'active' : '' ?>" href="<?= $base ?>/owner/dashboard.php">Dashboard</a>
      <a class="<?= $active === 'estoque' ? 'active' : '' ?>" href="<?= $base ?>/owner/estoque.php">Estoque</a>
      <a class="<?= $active === 'pedidos' ? 'active' : '' ?>" href="<?= $base ?>/owner/pedidos.php">Pedidos</a>
      <a href="<?= $base ?>/logout.php">Sair</a>
    </nav>
  <?php else: ?>
    <nav class="client-nav">
      <a href="<?= $base ?>/cliente/cardapio.php">Cardápio</a>
      <a href="<?= $base ?>/cliente/pedido.php">Meu pedido</a>
      <a class="<?= $active === 'perfil' ? 'active' : '' ?>" href="<?= $base ?>/cliente/perfil.php">Perfil</a>
      <a class="cart-pill" href="<?= $base ?>/cliente/checkout.php">Carrinho <b data-cart-count>0</b></a>
      <a href="<?= $base ?>/logout.php">Sair</a>
    </nav>
  <?php endif; ?>
</header>
