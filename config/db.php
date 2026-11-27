<?php
// Configuração do banco — detecta sozinho se está no XAMPP (localhost) ou na hospedagem.
//
// LOCAL (XAMPP): usa root / senha vazia e a pasta /proluz-site.
// HOSPEDAGEM:    lê as credenciais de config/db.producao.php, que NÃO vai para o GitHub
//                (está no .gitignore). Crie-o a partir de config/db.producao.exemplo.php
//                e envie-o pelo File Manager da hospedagem.

$__host  = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? 'localhost')[0]);
$__local = in_array($__host, ['localhost', '127.0.0.1', '::1', '[::1]'], true);

if ($__local) {
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'proluz');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    // Nome da pasta do projeto dentro de htdocs (sem barra no final).
    define('BASE_URL', '/proluz-site');
} else {
    $__prod = __DIR__ . '/db.producao.php';
    if (!is_file($__prod)) {
        http_response_code(500);
        exit('Configuração ausente: envie o arquivo config/db.producao.php para o servidor.');
    }
    require $__prod; // define DB_HOST, DB_NAME, DB_USER, DB_PASS e BASE_URL
}
unset($__host, $__local, $__prod);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            error_log('ProLuz DB: ' . $e->getMessage());
            http_response_code(500);
            exit('Erro ao conectar no banco de dados. Verifique as credenciais em config/ e se o banco foi importado.');
        }
    }
    return $pdo;
}
