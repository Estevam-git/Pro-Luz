<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/arquivos.php';
$usuario = exigir_perfil('professor');
$pdo = db();

$cursoId = (int) ($_GET['id'] ?? $_POST['curso_id'] ?? 0);
$st = $pdo->prepare('SELECT id, titulo, nivel FROM cursos WHERE id = ? AND professor_id = ?');
$st->execute([$cursoId, $usuario['id']]);
$curso = $st->fetch();
if (!$curso) {
    flash('Curso não encontrado.', 'erro');
    header('Location: professor.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'publicar') {
        $tit   = trim($_POST['titulo'] ?? '');
        $texto = trim($_POST['texto'] ?? '');
        $temArquivo = isset($_FILES['arquivo']) && $_FILES['arquivo']['error'] !== UPLOAD_ERR_NO_FILE;

        if ($tit === '' || mb_strlen($tit) > 160) {
            flash('Informe um título (até 160 caracteres).', 'erro');
        } elseif ($texto === '' && !$temArquivo) {
            flash('Escreva um texto ou anexe um arquivo.', 'erro');
        } elseif (mb_strlen($texto) > 10000) {
            flash('O texto passa de 10.000 caracteres.', 'erro');
        } else {
            try {
                $orig = $salvo = $tipo = null;
                if ($temArquivo) {
                    [$orig, $salvo, $tipo] = salvar_upload($_FILES['arquivo']);
                }
                $pdo->prepare(
                    'INSERT INTO conteudos (curso_id, titulo, texto, arquivo_nome, arquivo_path, arquivo_tipo) VALUES (?,?,?,?,?,?)'
                )->execute([$curso['id'], $tit, $texto !== '' ? $texto : null, $orig, $salvo, $tipo]);
                flash('Conteúdo publicado!');
            } catch (RuntimeException $ex) {
                flash($ex->getMessage(), 'erro');
            }
        }
    } elseif ($acao === 'excluir') {
        $s = $pdo->prepare('SELECT id, arquivo_path FROM conteudos WHERE id = ? AND curso_id = ?');
        $s->execute([(int) ($_POST['id'] ?? 0), $curso['id']]);
        if ($row = $s->fetch()) {
            $pdo->prepare('DELETE FROM conteudos WHERE id = ?')->execute([$row['id']]);
            remover_arquivo($row['arquivo_path']);
            flash('Conteúdo excluído.');
        }
    }
    header('Location: professor_curso.php?id=' . $curso['id']);
    exit;
}

$conteudos = $pdo->prepare('SELECT * FROM conteudos WHERE curso_id = ? ORDER BY criado_em DESC');
$conteudos->execute([$curso['id']]);
$conteudos = $conteudos->fetchAll();

$titulo = 'Conteúdos — ' . $curso['titulo'];
require __DIR__ . '/../includes/painel_topo.php';
?>
<a class="voltar" href="professor.php">← Voltar às turmas</a>

<section class="painel-card">
  <h2>Publicar novo conteúdo</h2>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_campo() ?>
    <input type="hidden" name="acao" value="publicar">
    <input type="hidden" name="curso_id" value="<?= (int) $curso['id'] ?>">
    <div class="form-group">
      <label class="required">Título da aula</label>
      <input name="titulo" maxlength="160" placeholder="Ex.: Aula 1 — Introdução ao HTML" required>
    </div>
    <div class="form-group">
      <label>Texto / explicação</label>
      <textarea name="texto" maxlength="10000" placeholder="Escreva o conteúdo da aula (opcional se enviar arquivo)"></textarea>
    </div>
    <div class="form-group">
      <label>Arquivo (PDF ou imagem — até 10 MB)</label>
      <input type="file" name="arquivo" accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,application/pdf,image/*">
    </div>
    <button class="btn-submit btn-pequeno">Publicar</button>
  </form>
</section>

<section class="painel-card">
  <h2>Conteúdos publicados (<?= count($conteudos) ?>)</h2>
  <?php if (!$conteudos): ?>
    <p class="vazio">Nenhum conteúdo ainda. Publique o primeiro acima.</p>
  <?php endif; ?>
  <?php foreach ($conteudos as $c):
      $acoes = '<form method="post" class="inline" onsubmit="return confirm(\'Excluir este conteúdo?\')">'
             . csrf_campo()
             . '<input type="hidden" name="acao" value="excluir"><input type="hidden" name="curso_id" value="' . (int) $curso['id'] . '">'
             . '<input type="hidden" name="id" value="' . (int) $c['id'] . '">'
             . '<button class="link-btn perigo">Excluir conteúdo</button></form>';
      echo render_conteudo($c, $acoes);
  endforeach; ?>
</section>
<?php require __DIR__ . '/../includes/painel_fim.php'; ?>
