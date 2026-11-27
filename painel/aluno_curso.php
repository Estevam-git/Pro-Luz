<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/arquivos.php';
$usuario = exigir_perfil('aluno');
$pdo = db();

$cursoId = (int) ($_GET['id'] ?? $_POST['curso_id'] ?? 0);
$st = $pdo->prepare(
    'SELECT c.id, c.titulo, c.nivel, p.nome AS professor
       FROM cursos c
       JOIN matriculas m ON m.curso_id = c.id AND m.aluno_id = ?
  LEFT JOIN usuarios p ON p.id = c.professor_id
      WHERE c.id = ?'
);
$st->execute([$usuario['id'], $cursoId]);
$curso = $st->fetch();
if (!$curso) {
    flash('Você não está matriculado neste curso.', 'erro');
    header('Location: aluno.php');
    exit;
}

$conteudos = $pdo->prepare('SELECT * FROM conteudos WHERE curso_id = ? ORDER BY criado_em DESC');
$conteudos->execute([$curso['id']]);
$conteudos = $conteudos->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $pergunta = trim($_POST['pergunta'] ?? '');
    $contId   = (int) ($_POST['conteudo_id'] ?? 0);
    $idsValidos = array_column($conteudos, 'id');
    $contId = in_array($contId, array_map('intval', $idsValidos), true) ? $contId : null;

    if (mb_strlen($pergunta) < 5 || mb_strlen($pergunta) > 2000) {
        flash('Escreva sua dúvida (de 5 a 2.000 caracteres).', 'erro');
    } else {
        $pdo->prepare('INSERT INTO duvidas (curso_id, aluno_id, conteudo_id, pergunta) VALUES (?,?,?,?)')
            ->execute([$curso['id'], $usuario['id'], $contId, $pergunta]);
        flash('Dúvida enviada! O professor será notificado no painel dele.');
    }
    header('Location: aluno_curso.php?id=' . $curso['id']);
    exit;
}

$duvidas = $pdo->prepare(
    'SELECT d.pergunta, d.resposta, d.criado_em, d.respondida_em, p.nome AS professor, co.titulo AS conteudo
       FROM duvidas d
  LEFT JOIN usuarios p   ON p.id  = d.respondida_por
  LEFT JOIN conteudos co ON co.id = d.conteudo_id
      WHERE d.curso_id = ? AND d.aluno_id = ?
      ORDER BY d.criado_em DESC'
);
$duvidas->execute([$curso['id'], $usuario['id']]);
$duvidas = $duvidas->fetchAll();

$titulo = $curso['titulo'];
require __DIR__ . '/../includes/painel_topo.php';
?>
<a class="voltar" href="aluno.php">← Voltar aos meus cursos</a>
<p class="painel-boasvindas">
  <span class="tag"><?= e($curso['nivel']) ?></span> Professor: <strong><?= e($curso['professor'] ?? 'a definir') ?></strong>
</p>

<section class="painel-card">
  <h2>Conteúdo das aulas</h2>
  <?php if (!$conteudos): ?>
    <p class="vazio">O professor ainda não publicou conteúdos neste curso.</p>
  <?php endif; ?>
  <?php foreach ($conteudos as $c) echo render_conteudo($c); ?>
</section>

<section class="painel-card">
  <h2>Enviar uma dúvida</h2>
  <form method="post">
    <?= csrf_campo() ?><input type="hidden" name="curso_id" value="<?= (int) $curso['id'] ?>">
    <?php if ($conteudos): ?>
    <div class="form-group">
      <label>Sobre qual aula? (opcional)</label>
      <select name="conteudo_id">
        <option value="0">— dúvida geral do curso —</option>
        <?php foreach ($conteudos as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['titulo']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <?php endif; ?>
    <div class="form-group">
      <label class="required">Sua dúvida</label>
      <textarea name="pergunta" maxlength="2000" placeholder="Explique com detalhes o que você não entendeu..." required></textarea>
    </div>
    <button class="btn-submit btn-pequeno">Enviar dúvida</button>
  </form>
</section>

<section class="painel-card">
  <h2>Minhas dúvidas neste curso</h2>
  <?php if (!$duvidas): ?><p class="vazio">Você ainda não enviou dúvidas.</p><?php endif; ?>
  <?php foreach ($duvidas as $d): $ok = $d['resposta'] !== null; ?>
    <div class="duvida <?= $ok ? 'respondida' : '' ?>">
      <div class="duvida-meta">
        <?= e(date('d/m/Y H:i', strtotime($d['criado_em']))) ?>
        <?php if ($d['conteudo']): ?> · sobre “<?= e($d['conteudo']) ?>”<?php endif; ?>
        <span class="status <?= $ok ? 'on' : 'off' ?>"><?= $ok ? 'Respondida' : 'Aguardando resposta' ?></span>
      </div>
      <p class="pergunta"><?= nl2br(e($d['pergunta'])) ?></p>
      <?php if ($ok): ?>
        <div class="resposta"><strong>Resposta<?= $d['professor'] ? ' de ' . e($d['professor']) : '' ?>:</strong><br><?= nl2br(e($d['resposta'])) ?></div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</section>
<?php require __DIR__ . '/../includes/painel_fim.php'; ?>
