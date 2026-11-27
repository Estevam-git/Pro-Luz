<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
require_once __DIR__ . '/../config/db.php';

const PERFIS = ['aluno', 'professor', 'admin'];

function e(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

function usuario_atual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function url_painel(string $perfil): string
{
    return BASE_URL . '/painel/' . $perfil . '.php';
}

function exigir_login(): array
{
    $u = usuario_atual();
    if (!$u) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
    return $u;
}

/** Só deixa passar quem tem um dos perfis informados; os demais vão para o painel deles. */
function exigir_perfil(string ...$perfis): array
{
    $u = exigir_login();
    if (!in_array($u['perfil'], $perfis, true)) {
        header('Location: ' . url_painel($u['perfil']));
        exit;
    }
    return $u;
}

// ----- CSRF -----
function csrf_campo(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function csrf_validar(): void
{
    $ok = isset($_SESSION['csrf'], $_POST['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
    if (!$ok) {
        http_response_code(400);
        exit('Requisição inválida. Volte e tente novamente.');
    }
}

// ----- Mensagens (flash) -----
function flash(string $msg, string $tipo = 'ok'): void
{
    $_SESSION['flash'] = ['msg' => $msg, 'tipo' => $tipo];
}

function flash_exibir(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return '<div class="alerta alerta-' . e($f['tipo']) . '">' . e($f['msg']) . '</div>';
}
