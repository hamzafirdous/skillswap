<?php
// SkillSwap database connection. Change these values for your XAMPP setup.
const DB_HOST = 'localhost';
const DB_NAME = 'skillswap';
const DB_USER = 'root';
const DB_PASS = '';

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        http_response_code(500);
        exit('SkillSwap could not connect to MySQL. Check config/database.php and make sure MySQL is running.');
    }
}
