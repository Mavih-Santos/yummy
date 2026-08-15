<?php
$base = '..';
$area = 'owner';
$active = 'estoque';

require_once __DIR__ . '/../app/bootstrap.php';

Auth::guardOwnerPage(
    '../login.php',
    '../cliente/cardapio.php'
);
?>

<!doctype html>

<html lang="pt-BR">

<head>

  <meta charset="utf-8">

  <meta
    name="viewport"
    content="width=device-width,initial-scale=1"
  >

  <title>Estoque | Yummy</title>

  <link
    rel="stylesheet"
    href="../assets/css/app.css"
  >

</head>

<body>

<?php include '../components/header.php'; ?>

<main class="owner-main">

  <div class="page-heading">

    <div>

      <p class="eyebrow">
        Painel da loja
      </p>

      <h1>
        Controle de estoque
      </h1>

      <p>
        Gerencie os produtos disponíveis no cardápio.
      </p>

    </div>

    <button
      class="btn btn-primary"
      data-add-product
    >
      + Adicionar produto
    </button>

  </div>

  <?php include '../components/alert.php'; ?>

  <div
    class="loading-state"
    data-products-loading
  >
    Carregando produtos…
  </div>

  <section
    class="inventory-grid"
    data-inventory
    hidden
  ></section>

  <div
    class="empty"
    data-products-empty
    hidden
  >
    <b>Nenhum produto cadastrado</b>
    Use “Adicionar produto” para começar.
  </div>

</main>

<?php
include '../components/modal-produto.php';
include '../components/modal-confirmacao.php';
include '../components/footer.php';
?>

<script src="../assets/js/estoque.js?v=20260814-1"></script>

</body>

</html>