<?php
require_once __DIR__ . '/../includes/auth.php';
$usuario = exigir_perfil('professor');
$pdo = db();

$cursos = $pdo->prepare('SELECT id, titulo, nivel FROM cursos WHERE professor_id = ? ORDER BY titulo');
$cursos->execute([$usuario['id']]);
$cursos = $cursos->fetchAll();

$alunosStmt = $pdo->prepare(
    'SELECT u.nome, u.email, m.criado_em
       FROM matriculas m JOIN usuarios u ON u.id = m.aluno_id
      WHERE m.curso_id = ? ORDER BY u.nome'
);

$titulo = 'Portal do Professor';
require __DIR__ . '/../includes/painel_topo.php';
?>
<p class="painel-boasvindas">Olá, <strong><?= e($usuario['nome']) ?></strong>. Estas são as turmas sob sua responsabilidade.</p>

<?php if (!$cursos): ?>
  <section class="painel-card"><p class="vazio">Você ainda não foi vinculado a nenhum curso. Peça à administração.</p></section>
<?php endif; ?>

<?php foreach ($cursos as $c):
    $alunosStmt->execute([$c['id']]);
    $alunos = $alunosStmt->fetchAll(); ?>
  <section class="painel-card">
    <h2><?= e($c['titulo']) ?> <span class="tag"><?= e($c['nivel']) ?></span></h2>
    <p class="sub"><?= count($alunos) ?> aluno(s) matriculado(s)</p>
    <p><a class="btn-submit btn-pequeno" href="professor_curso.php?id=<?= (int) $c['id'] ?>">Gerenciar conteúdos</a></p>
    <?php if ($alunos): ?>
      <div class="tabela-wrap">
        <table class="tabela">
          <thead><tr><th>Nome</th><th>E-mail</th><th>Matrícula</th></tr></thead>
          <tbody>
          <?php foreach ($alunos as $a): ?>
            <tr>
              <td><?= e($a['nome']) ?></td>
              <td><?= e($a['email']) ?></td>
              <td><?= e(date('d/m/Y', strtotime($a['criado_em']))) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/painel_fim.php'; ?>
