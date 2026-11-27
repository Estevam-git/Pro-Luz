<?php
// Configuração do banco. No XAMPP padrão: usuário "root" e senha vazia.
const DB_HOST = 'localhost';
const DB_NAME = 'proluz';
const DB_USER = 'root';
const DB_PASS = '';

// Nome da pasta do projeto dentro de htdocs (sem barra no final).
// Se você renomear a pasta, altere aqui também.
const BASE_URL = '/proluz-site';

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
            http_response_code(500);
            exit('Erro ao conectar no banco. Verifique se o MySQL do XAMPP está ligado e se o banco "proluz" foi importado.');
        }
    }
    return $pdo;
}
