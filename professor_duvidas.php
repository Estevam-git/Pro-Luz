<?php
require_once __DIR__ . '/../includes/auth.php';
$usuario = exigir_perfil('professor');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $resp = trim($_POST['resposta'] ?? '');
    if ($resp === '' || mb_strlen($resp) > 3000) {
        flash('Escreva a resposta (até 3.000 caracteres).', 'erro');
    } else {
        // só responde dúvidas de cursos que são dele
        $st = $pdo->prepare(
            'UPDATE duvidas d JOIN cursos c ON c.id = d.curso_id
                SET d.resposta = ?, d.respondida_por = ?, d.respondida_em = NOW()
              WHERE d.id = ? AND c.professor_id = ?'
        );
        $st->execute([$resp, $usuario['id'], (int) ($_POST['id'] ?? 0), $usuario['id']]);
        flash($st->rowCount() ? 'Resposta enviada ao aluno.' : 'Dúvida não encontrada.', $st->rowCount() ? 'ok' : 'erro');
    }
    header('Location: professor_duvidas.php');
    exit;
}

$duvidas = $pdo->prepare(
    'SELECT d.id, d.pergunta, d.resposta, d.criado_em, d.respondida_em,
            u.nome AS aluno, c.titulo AS curso, co.titulo AS conteudo
       FROM duvidas d
       JOIN cursos c   ON c.id = d.curso_id
       JOIN usuarios u ON u.id = d.aluno_id
  LEFT JOIN conteudos co ON co.id = d.conteudo_id
      WHERE c.professor_id = ?
      ORDER BY (d.resposta IS NOT NULL), d.criado_em DESC'
);
$duvidas->execute([$usuario['id']]);
$duvidas = $duvidas->fetchAll();

$titulo = 'Dúvidas dos alunos';
require __DIR__ . '/../includes/painel_topo.php';
?>
<?php if (!$duvidas): ?>
  <section class="painel-card"><p class="vazio">Nenhuma dúvida recebida ainda.</p></section>
<?php endif; ?>

<?php foreach ($duvidas as $d): $ok = $d['resposta'] !== null; ?>
  <section class="painel-card duvida <?= $ok ? 'respondida' : '' ?>">
    <div class="duvida-meta">
      <strong><?= e($d['aluno']) ?></strong> · <?= e($d['curso']) ?>
      <?php if ($d['conteudo']): ?> · sobre “<?= e($d['conteudo']) ?>”<?php endif; ?>
      · <?= e(date('d/m/Y H:i', strtotime($d['criado_em']))) ?>
      <span class="status <?= $ok ? 'on' : 'off' ?>"><?= $ok ? 'Respondida' : 'Pendente' ?></span>
    </div>
    <p class="pergunta"><?= nl2br(e($d['pergunta'])) ?></p>

    <?php if ($ok): ?>
      <div class="resposta"><strong>Sua resposta:</strong><br><?= nl2br(e($d['resposta'])) ?></div>
    <?php else: ?>
      <form method="post">
        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
        <div class="form-group"><textarea name="resposta" maxlength="3000" placeholder="Escreva a resposta..." required></textarea></div>
        <button class="btn-submit btn-pequeno">Enviar resposta</button>
      </form>
    <?php endif; ?>
  </section>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/painel_fim.php'; ?>
