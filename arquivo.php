<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/arquivos.php';
$usuario = exigir_login();
$pdo = db();

$st = $pdo->prepare(
    'SELECT c.arquivo_nome, c.arquivo_path, cu.professor_id, c.curso_id
       FROM conteudos c JOIN cursos cu ON cu.id = c.curso_id
      WHERE c.id = ? AND c.arquivo_path IS NOT NULL'
);
$st->execute([(int) ($_GET['id'] ?? 0)]);
$c = $st->fetch();
if (!$c) { http_response_code(404); exit('Arquivo não encontrado.'); }

// Quem pode ver: admin, o professor do curso e alunos matriculados nele.
$pode = false;
if ($usuario['perfil'] === 'admin') {
    $pode = true;
} elseif ($usuario['perfil'] === 'professor') {
    $pode = ((int) $c['professor_id'] === $usuario['id']);
} else {
    $m = $pdo->prepare('SELECT 1 FROM matriculas WHERE aluno_id = ? AND curso_id = ?');
    $m->execute([$usuario['id'], $c['curso_id']]);
    $pode = (bool) $m->fetchColumn();
}
if (!$pode) { http_response_code(403); exit('Você não tem acesso a este arquivo.'); }

$caminho = UPLOAD_DIR . $c['arquivo_path'];
if (!preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png|gif|webp)$/', $c['arquivo_path']) || !is_file($caminho)) {
    http_response_code(404); exit('Arquivo não encontrado.');
}
$tipos = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'];
$ext = pathinfo($caminho, PATHINFO_EXTENSION);
$nomeSeguro = preg_replace('/[^A-Za-z0-9._ -]/', '_', $c['arquivo_nome']);

header('Content-Type: ' . $tipos[$ext]);
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($caminho));
header('Content-Disposition: ' . (isset($_GET['baixar']) ? 'attachment' : 'inline') . '; filename="' . $nomeSeguro . '"');
readfile($caminho);
