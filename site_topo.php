<?php /* Espera $titulo definido antes do include */ ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($titulo) ?> — ProLuz</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/style.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/css/painel.css">
</head>
<body>
  <header class="header">
    <div class="container header-inner">
      <a href="<?= BASE_URL ?>/index.html" class="logo"><img src="<?= BASE_URL ?>/img/logo.png" alt="ProLuz" height="32"></a>
      <nav class="nav-desktop">
        <a href="<?= BASE_URL ?>/index.html">Home</a>
        <a href="<?= BASE_URL ?>/sobre.html">Sobre</a>
        <a href="<?= BASE_URL ?>/cursos.html">Cursos</a>
        <a href="<?= BASE_URL ?>/contato.html">Contato</a>
      </nav>
      <div class="header-actions">
        <a href="<?= BASE_URL ?>/login.php" class="btn-login">Login</a>
        <a href="<?= BASE_URL ?>/registrar.php" class="btn-register">Registrar</a>
      </div>
    </div>
  </header>
