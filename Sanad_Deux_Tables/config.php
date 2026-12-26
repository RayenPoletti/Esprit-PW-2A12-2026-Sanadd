<?php
declare(strict_types=1);

ini_set('session.use_strict_mode', '1');
session_name('SANAD_DEUX_TABLES');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

final class Database
{
    public static function getConnexion(): PDO
    {
        static $db = null;
        return $db ??= new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=sanad_module;charset=utf8mb4',
            'root',
            '',
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }
}
