<?php
declare(strict_types=1);

const UPLOAD_DIR = __DIR__ . '/../uploads/';
const UPLOAD_MAX = 10 * 1024 * 1024; // 10 MB

// tipo MIME real (lido do conteúdo do arquivo) => [extensão, categoria]
const MIMES_PERMITIDOS = [
    'application/pdf' => ['pdf',  'pdf'],
    'image/jpeg'      => ['jpg',  'imagem'],
    'image/png'       => ['png',  'imagem'],
    'image/gif'       => ['gif',  'imagem'],
    'image/webp'      => ['webp', 'imagem'],
];

/** Valida e guarda o arquivo enviado. Retorna [nome_original, nome_salvo, tipo]. */
function salvar_upload(array $f): array
{
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('O arquivo é grande demais (máximo 10 MB).');
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Falha no envio do arquivo. Tente novamente.');
    }
    if ($f['size'] > UPLOAD_MAX) {
        throw new RuntimeException('O arquivo é grande demais (máximo 10 MB).');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset(MIMES_PERMITIDOS[$mime])) {
        throw new RuntimeException('Formato não permitido. Envie PDF, JPG, PNG, GIF ou WEBP.');
    }
    [$ext, $tipo] = MIMES_PERMITIDOS[$mime];

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }
    $salvo = bin2hex(random_bytes(16)) . '.' . $ext; // nome aleatório: ignora o nome enviado
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $salvo)) {
        throw new RuntimeException('Não foi possível salvar o arquivo no servidor.');
    }
    return [mb_substr(basename($f['name']), 0, 200), $salvo, $tipo];
}

function remover_arquivo(?string $salvo): void
{
    if ($salvo && preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png|gif|webp)$/', $salvo)) {
        @unlink(UPLOAD_DIR . $salvo);
    }
}

/** Exibe o conteúdo (texto + anexo) de uma aula. $c precisa ter id, titulo, texto, arquivo_*, criado_em. */
function render_conteudo(array $c, string $acoesHtml = ''): string
{
    $h  = '<article class="conteudo">';
    $h .= '<div class="conteudo-topo"><h3>' . e($c['titulo']) . '</h3><small>' . e(date('d/m/Y H:i', strtotime($c['criado_em']))) . '</small></div>';
    if (!empty($c['texto'])) {
        $h .= '<div class="texto">' . nl2br(e($c['texto'])) . '</div>';
    }
    if (!empty($c['arquivo_path'])) {
        $url = 'arquivo.php?id=' . (int) $c['id'];
        if ($c['arquivo_tipo'] === 'imagem') {
            $h .= '<a href="' . $url . '" target="_blank"><img class="imagem" src="' . $url . '" alt="' . e($c['arquivo_nome']) . '"></a>';
        }
        $h .= '<div class="anexo">📎 ' . e($c['arquivo_nome'])
            . ' — <a href="' . $url . '" target="_blank">Abrir</a> · <a href="' . $url . '&baixar=1">Baixar</a></div>';
    }
    return $h . $acoesHtml . '</article>';
}
