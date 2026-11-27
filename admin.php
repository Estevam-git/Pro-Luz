<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/arquivos.php';
$usuario = exigir_perfil('admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $acao = $_POST['acao'] ?? '';
    $id   = (int) ($_POST['id'] ?? 0);
    $ehEu = ($id === $usuario['id']);

    try {
        switch ($acao) {
            case 'criar_usuario':
                $nome   = trim($_POST['nome'] ?? '');
                $email  = strtolower(trim($_POST['email'] ?? ''));
                $senha  = $_POST['senha'] ?? '';
                $perfil = $_POST['perfil'] ?? '';
                if (mb_strlen($nome) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($senha) < 8 || !in_array($perfil, PERFIS, true)) {
                    flash('Dados inválidos (senha mínima de 8 caracteres).', 'erro');
                    break;
                }
                $pdo->prepare('INSERT INTO usuarios (nome, email, senha_hash, perfil) VALUES (?,?,?,?)')
                    ->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT), $perfil]);
                flash('Usuário criado.');
                break;

            case 'mudar_perfil':
                $perfil = $_POST['perfil'] ?? '';
                if ($ehEu)                              { flash('Você não pode alterar seu próprio perfil.', 'erro'); break; }
                if (!in_array($perfil, PERFIS, true))   { flash('Perfil inválido.', 'erro'); break; }
                $pdo->prepare('UPDATE usuarios SET perfil = ? WHERE id = ?')->execute([$perfil, $id]);
                flash('Perfil atualizado.');
                break;

            case 'alternar_ativo':
                if ($ehEu) { flash('Você não pode desativar a si mesmo.', 'erro'); break; }
                $pdo->prepare('UPDATE usuarios SET ativo = 1 - ativo WHERE id = ?')->execute([$id]);
                flash('Situação da conta atualizada.');
                break;

            case 'excluir_usuario':
                if ($ehEu) { flash('Você não pode excluir a si mesmo.', 'erro'); break; }
                $pdo->prepare('DELETE FROM usuarios WHERE id = ?')->execute([$id]);
                flash('Usuário excluído.');
                break;

            case 'criar_curso':
                $tituloC = trim($_POST['titulo'] ?? '');
                $nivel   = $_POST['nivel'] ?? '';
                $prof    = (int) ($_POST['professor_id'] ?? 0) ?: null;
                if ($tituloC === '' || !in_array($nivel, ['Beginner', 'Intermediate', 'Advanced'], true)) {
                    flash('Informe título e nível.', 'erro');
                    break;
                }
                $pdo->prepare('INSERT INTO cursos (titulo, nivel, professor_id) VALUES (?,?,?)')->execute([$tituloC, $nivel, $prof]);
                flash('Curso criado.');
                break;

            case 'definir_professor':
                $prof = (int) ($_POST['professor_id'] ?? 0) ?: null;
                $pdo->prepare('UPDATE cursos SET professor_id = ? WHERE id = ?')->execute([$prof, $id]);
                flash('Professor do curso atualizado.');
                break;

            case 'excluir_curso':
                $arqs = $pdo->prepare('SELECT arquivo_path FROM conteudos WHERE curso_id = ? AND arquivo_path IS NOT NULL');
                $arqs->execute([$id]);
                foreach ($arqs->fetchAll(PDO::FETCH_COLUMN) as $a) remover_arquivo($a);
                $pdo->prepare('DELETE FROM cursos WHERE id = ?')->execute([$id]);
                flash('Curso excluído.');
                break;
        }
    } catch (PDOException $ex) {
        flash($ex->getCode() === '23000' ? 'Registro duplicado ou em uso (ex.: e-mail já cadastrado).' : 'Erro ao salvar no banco.', 'erro');
    }
    header('Location: admin.php');
    exit;
}

$cont = $pdo->query(
    "SELECT SUM(perfil='aluno') AS alunos, SUM(perfil='professor') AS professores, SUM(perfil='admin') AS admins FROM usuarios"
)->fetch();
$totalCursos = (int) $pdo->query('SELECT COUNT(*) FROM cursos')->fetchColumn();
$usuarios    = $pdo->query('SELECT id, nome, email, perfil, ativo FROM usuarios ORDER BY perfil, nome')->fetchAll();
$professores = $pdo->query("SELECT id, nome FROM usuarios WHERE perfil = 'professor' AND ativo = 1 ORDER BY nome")->fetchAll();
$cursos      = $pdo->query(
    'SELECT c.id, c.titulo, c.nivel, c.professor_id,
            (SELECT COUNT(*) FROM matriculas m WHERE m.curso_id = c.id) AS alunos
       FROM cursos c ORDER BY c.titulo'
)->fetchAll();

$titulo = 'Painel Administrativo';
require __DIR__ . '/../includes/painel_topo.php';
?>
<div class="stats">
  <div class="stat"><strong><?= (int) $cont['alunos'] ?></strong><span>Alunos</span></div>
  <div class="stat"><strong><?= (int) $cont['professores'] ?></strong><span>Professores</span></div>
  <div class="stat"><strong><?= (int) $cont['admins'] ?></strong><span>Admins</span></div>
  <div class="stat"><strong><?= $totalCursos ?></strong><span>Cursos</span></div>
</div>

<section class="painel-card">
  <h2>Novo usuário</h2>
  <form method="post" class="form-linha">
    <?= csrf_campo() ?><input type="hidden" name="acao" value="criar_usuario">
    <div class="form-group"><label>Nome</label><input name="nome" required></div>
    <div class="form-group"><label>E-mail</label><input type="email" name="email" required></div>
    <div class="form-group"><label>Senha</label><input type="password" name="senha" minlength="8" required></div>
    <div class="form-group"><label>Perfil</label>
      <select name="perfil">
        <option value="aluno">Aluno</option>
        <option value="professor">Professor</option>
        <option value="admin">Administrador</option>
      </select>
    </div>
    <button class="btn-submit btn-pequeno">Criar</button>
  </form>
</section>

<section class="painel-card">
  <h2>Usuários</h2>
  <div class="tabela-wrap">
    <table class="tabela">
      <thead><tr><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Situação</th><th>Ações</th></tr></thead>
      <tbody>
      <?php foreach ($usuarios as $u): $eu = ((int) $u['id'] === $usuario['id']); ?>
        <tr>
          <td><?= e($u['nome']) ?><?= $eu ? ' <small>(você)</small>' : '' ?></td>
          <td><?= e($u['email']) ?></td>
          <td>
            <form method="post" class="inline">
              <?= csrf_campo() ?><input type="hidden" name="acao" value="mudar_perfil"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
              <select name="perfil" onchange="this.form.submit()" <?= $eu ? 'disabled' : '' ?>>
                <?php foreach (PERFIS as $p): ?>
                  <option value="<?= $p ?>" <?= $u['perfil'] === $p ? 'selected' : '' ?>><?= ucfirst($p) ?></option>
                <?php endforeach; ?>
              </select>
            </form>
          </td>
          <td><span class="status <?= $u['ativo'] ? 'on' : 'off' ?>"><?= $u['ativo'] ? 'Ativo' : 'Inativo' ?></span></td>
          <td class="acoes">
            <?php if (!$eu): ?>
              <form method="post" class="inline">
                <?= csrf_campo() ?><input type="hidden" name="acao" value="alternar_ativo"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                <button class="link-btn"><?= $u['ativo'] ? 'Desativar' : 'Ativar' ?></button>
              </form>
              <form method="post" class="inline" onsubmit="return confirm('Excluir este usuário?')">
                <?= csrf_campo() ?><input type="hidden" name="acao" value="excluir_usuario"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                <button class="link-btn perigo">Excluir</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="painel-card">
  <h2>Cursos</h2>
  <form method="post" class="form-linha">
    <?= csrf_campo() ?><input type="hidden" name="acao" value="criar_curso">
    <div class="form-group"><label>Título</label><input name="titulo" required></div>
    <div class="form-group"><label>Nível</label>
      <select name="nivel"><option>Beginner</option><option>Intermediate</option><option>Advanced</option></select>
    </div>
    <div class="form-group"><label>Professor</label>
      <select name="professor_id">
        <option value="0">— a definir —</option>
        <?php foreach ($professores as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['nome']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <button class="btn-submit btn-pequeno">Adicionar curso</button>
  </form>

  <div class="tabela-wrap">
    <table class="tabela">
      <thead><tr><th>Curso</th><th>Nível</th><th>Professor</th><th>Alunos</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($cursos as $c): ?>
        <tr>
          <td><?= e($c['titulo']) ?></td>
          <td><?= e($c['nivel']) ?></td>
          <td>
            <form method="post" class="inline">
              <?= csrf_campo() ?><input type="hidden" name="acao" value="definir_professor"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
              <select name="professor_id" onchange="this.form.submit()">
                <option value="0">— a definir —</option>
                <?php foreach ($professores as $p): ?>
                  <option value="<?= (int) $p['id'] ?>" <?= (int) $c['professor_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['nome']) ?></option>
                <?php endforeach; ?>
              </select>
            </form>
          </td>
          <td><?= (int) $c['alunos'] ?></td>
          <td>
            <form method="post" class="inline" onsubmit="return confirm('Excluir este curso e suas matrículas?')">
              <?= csrf_campo() ?><input type="hidden" name="acao" value="excluir_curso"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
              <button class="link-btn perigo">Excluir</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php require __DIR__ . '/../includes/painel_fim.php'; ?>
