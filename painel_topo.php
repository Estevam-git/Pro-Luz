<?php
/* Espera $usuario (array da sessão) e $titulo definidos antes do include */
$pendentes = 0;
if ($usuario['perfil'] === 'professor') {
    $q = db()->prepare('SELECT COUNT(*) FROM duvidas d JOIN cursos c ON c.id = d.curso_id WHERE c.professor_id = ? AND d.resposta IS NULL');
    $q->execute([$usuario['id']]);
    $pendentes = (int) $q->fetchColumn();
}
$menus = [
    'aluno'     => ['Meus cursos' => ['aluno.php', 'aluno_curso.php']],
    'professor' => ['Turmas' => ['professor.php', 'professor_curso.php'], 'Dúvidas' => ['professor_duvidas.php']],
    'admin'     => ['Visão geral' => ['admin.php']],
];
$atual = basename($_SERVER['SCRIPT_NAME']);
$rotulos = ['aluno' => 'Aluno', 'professor' => 'Professor', 'admin' => 'Administrador'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($titulo) ?> — ProLuz</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/style.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/css/painel.css">
</head>
<body class="painel-body">
  <header class="painel-topo">
    <a href="<?= BASE_URL ?>/index.html" class="logo"><img src="<?= BASE_URL ?>/img/logo.png" alt="ProLuz" height="28"></a>
    <nav class="painel-nav">
      <?php foreach ($menus[$usuario['perfil']] as $rotulo => $arqs): ?>
        <a href="<?= BASE_URL ?>/painel/<?= $arqs[0] ?>" class="<?= in_array($atual, $arqs, true) ? 'ativo' : '' ?>">
          <?= e($rotulo) ?><?php if ($rotulo === 'Dúvidas' && $pendentes): ?><span class="contador"><?= $pendentes ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="painel-user">
      <span class="badge-perfil perfil-<?= e($usuario['perfil']) ?>"><?= e($rotulos[$usuario['perfil']]) ?></span>
      <span class="painel-nome"><?= e($usuario['nome']) ?></span>
      <a href="<?= BASE_URL ?>/logout.php" class="btn-sair">Sair</a>
    </div>
  </header>
  <main class="painel-main">
    <h1 class="painel-titulo"><?= e($titulo) ?></h1>
    <?= flash_exibir() ?>
