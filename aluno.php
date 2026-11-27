<?php
require_once __DIR__ . '/../includes/auth.php';
$usuario = exigir_perfil('aluno');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $cursoId = (int) ($_POST['curso_id'] ?? 0);
    $st = $pdo->prepare('INSERT IGNORE INTO matriculas (aluno_id, curso_id) SELECT ?, id FROM cursos WHERE id = ?');
    $st->execute([$usuario['id'], $cursoId]);
    flash($st->rowCount() ? 'Matrícula realizada!' : 'Você já está matriculado neste curso.', $st->rowCount() ? 'ok' : 'erro');
    header('Location: aluno.php');
    exit;
}

$meus = $pdo->prepare(
    'SELECT c.id, c.titulo, c.nivel, p.nome AS professor, m.criado_em
       FROM matriculas m
       JOIN cursos c ON c.id = m.curso_id
  LEFT JOIN usuarios p ON p.id = c.professor_id
      WHERE m.aluno_id = ? ORDER BY m.criado_em DESC'
);
$meus->execute([$usuario['id']]);
$meus = $meus->fetchAll();

$disp = $pdo->prepare(
    'SELECT c.id, c.titulo, c.nivel FROM cursos c
      WHERE c.id NOT IN (SELECT curso_id FROM matriculas WHERE aluno_id = ?) ORDER BY c.titulo'
);
$disp->execute([$usuario['id']]);
$disp = $disp->fetchAll();

$titulo = 'Portal do Aluno';
require __DIR__ . '/../includes/painel_topo.php';
?>
<p class="painel-boasvindas">Olá, <strong><?= e(explode(' ', $usuario['nome'])[0]) ?></strong>! Veja seus cursos e matricule-se em novos.</p>

<section class="painel-card">
  <h2>Meus cursos</h2>
  <?php if (!$meus): ?>
    <p class="vazio">Você ainda não está matriculado em nenhum curso.</p>
  <?php else: ?>
    <div class="grade-cards">
      <?php foreach ($meus as $c): ?>
        <article class="mini-card">
          <h3><?= e($c['titulo']) ?></h3>
          <span class="tag"><?= e($c['nivel']) ?></span>
          <p>Professor: <?= e($c['professor'] ?? 'a definir') ?></p>
          <small>Matrícula em <?= e(date('d/m/Y', strtotime($c['criado_em']))) ?></small>
          <a class="btn-submit btn-pequeno" href="aluno_curso.php?id=<?= (int) $c['id'] ?>">Abrir curso</a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<section class="painel-card">
  <h2>Cursos disponíveis</h2>
  <?php if (!$disp): ?>
    <p class="vazio">Você já está em todos os cursos disponíveis. 🎉</p>
  <?php else: ?>
    <div class="grade-cards">
      <?php foreach ($disp as $c): ?>
        <article class="mini-card">
          <h3><?= e($c['titulo']) ?></h3>
          <span class="tag"><?= e($c['nivel']) ?></span>
          <form method="post">
            <?= csrf_campo() ?>
            <input type="hidden" name="curso_id" value="<?= (int) $c['id'] ?>">
            <button class="btn-submit btn-pequeno">Matricular-me</button>
          </form>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/painel_fim.php'; ?>
