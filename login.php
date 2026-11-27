<?php
require_once __DIR__ . '/includes/auth.php';

if ($u = usuario_atual()) {
    header('Location: ' . url_painel($u['perfil']));
    exit;
}

$erro  = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $senha = $_POST['senha'] ?? '';

    $st = db()->prepare('SELECT id, nome, email, senha_hash, perfil, ativo FROM usuarios WHERE email = ?');
    $st->execute([$email]);
    $row = $st->fetch();

    if ($row && $row['ativo'] && password_verify($senha, $row['senha_hash'])) {
        session_regenerate_id(true); // evita fixação de sessão
        $_SESSION['usuario'] = [
            'id'     => (int) $row['id'],
            'nome'   => $row['nome'],
            'email'  => $row['email'],
            'perfil' => $row['perfil'],
        ];
        header('Location: ' . url_painel($row['perfil']));
        exit;
    }
    usleep(300000); // pequeno atraso contra tentativas em massa
    $erro = 'E-mail ou senha incorretos.';
}

$titulo = 'Entrar';
require __DIR__ . '/includes/site_topo.php';
?>
  <section class="auth-section">
    <div class="auth-card">
      <h1>Entrar na <span class="highlight">ProLuz</span></h1>
      <p class="auth-sub">Acesse o portal do aluno, do professor ou da administração.</p>

      <?= flash_exibir() ?>
      <?php if ($erro): ?><div class="alerta alerta-erro"><?= e($erro) ?></div><?php endif; ?>

      <form method="post" autocomplete="on">
        <?= csrf_campo() ?>
        <div class="form-group">
          <label for="email" class="required">E-mail</label>
          <input type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="seuemail@exemplo.com" required autofocus>
        </div>
        <div class="form-group">
          <label for="senha" class="required">Senha</label>
          <input type="password" id="senha" name="senha" placeholder="Sua senha" required>
        </div>
        <button type="submit" class="btn-submit btn-block">Entrar</button>
      </form>
      <p class="auth-alt">Ainda não tem conta? <a href="registrar.php">Registre-se</a></p>
    </div>
  </section>
<?php require __DIR__ . '/includes/site_rodape.php'; ?>
