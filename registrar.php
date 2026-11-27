<?php
require_once __DIR__ . '/includes/auth.php';

if ($u = usuario_atual()) {
    header('Location: ' . url_painel($u['perfil']));
    exit;
}

$erros = [];
$nome  = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $nome      = trim($_POST['nome'] ?? '');
    $email     = strtolower(trim($_POST['email'] ?? ''));
    $senha     = $_POST['senha'] ?? '';
    $confirmar = $_POST['confirmar'] ?? '';

    if (mb_strlen($nome) < 3)                       $erros[] = 'Informe seu nome completo.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erros[] = 'E-mail inválido.';
    if (strlen($senha) < 8)                         $erros[] = 'A senha precisa ter pelo menos 8 caracteres.';
    if ($senha !== $confirmar)                      $erros[] = 'As senhas não conferem.';

    if (!$erros) {
        try {
            // O perfil NUNCA vem do formulário: quem se registra pelo site é sempre "aluno".
            $st = db()->prepare('INSERT INTO usuarios (nome, email, senha_hash, perfil) VALUES (?, ?, ?, "aluno")');
            $st->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT)]);
            flash('Conta criada! Agora é só entrar.');
            header('Location: login.php');
            exit;
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                $erros[] = 'Este e-mail já está cadastrado.';
            } else {
                throw $ex;
            }
        }
    }
}

$titulo = 'Registrar';
require __DIR__ . '/includes/site_topo.php';
?>
  <section class="auth-section">
    <div class="auth-card">
      <h1>Crie sua <span class="highlight">conta</span></h1>
      <p class="auth-sub">Cadastro de aluno. Professores são cadastrados pela administração.</p>

      <?php foreach ($erros as $m): ?><div class="alerta alerta-erro"><?= e($m) ?></div><?php endforeach; ?>

      <form method="post">
        <?= csrf_campo() ?>
        <div class="form-group">
          <label for="nome" class="required">Nome completo</label>
          <input type="text" id="nome" name="nome" value="<?= e($nome) ?>" required>
        </div>
        <div class="form-group">
          <label for="email" class="required">E-mail</label>
          <input type="email" id="email" name="email" value="<?= e($email) ?>" required>
        </div>
        <div class="form-group">
          <label for="senha" class="required">Senha (mín. 8 caracteres)</label>
          <input type="password" id="senha" name="senha" minlength="8" required>
        </div>
        <div class="form-group">
          <label for="confirmar" class="required">Confirmar senha</label>
          <input type="password" id="confirmar" name="confirmar" minlength="8" required>
        </div>
        <button type="submit" class="btn-submit btn-block">Criar conta</button>
      </form>
      <p class="auth-alt">Já tem conta? <a href="login.php">Entrar</a></p>
    </div>
  </section>
<?php require __DIR__ . '/includes/site_rodape.php'; ?>
