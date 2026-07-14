<?php
session_start();
require_once __DIR__ . '/env.php';

// ============================================================
//  CONFIGURACIÓN – edita el archivo .env en la raíz del proyecto
//  con los datos de tu servidor MySQL.
// ============================================================

define('DB_WOW_HOST', $_ENV['DB_WOW_HOST']);
define('DB_WOW_PORT', $_ENV['DB_WOW_PORT'] ?? '3306');
define('DB_WOW_NAME', $_ENV['DB_WOW_NAME']);
define('DB_WOW_USER', $_ENV['DB_WOW_USER']);
define('DB_WOW_PASS', $_ENV['DB_WOW_PASS']);

define('DB_GAME_HOST', $_ENV['DB_GAME_HOST']);
define('DB_GAME_PORT', $_ENV['DB_GAME_PORT'] ?? '3306');
define('DB_GAME_NAME', $_ENV['DB_GAME_NAME']);
define('DB_GAME_USER', $_ENV['DB_GAME_USER']);
define('DB_GAME_PASS', $_ENV['DB_GAME_PASS']);

define('MIN_SCORE_FOR_POINTS', (int)($_ENV['MIN_SCORE_FOR_POINTS'] ?? 10));

// ============================================================
//  Conexiones MySQL (no tocar)
// ============================================================

try {
    $dbWow = new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            DB_WOW_HOST, DB_WOW_PORT, DB_WOW_NAME),
        DB_WOW_USER,
        DB_WOW_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    http_response_code(500);
    error_log('DB_WOW connection error: ' . $e->getMessage());
    die(json_encode(['error' => 'Error de conexión a la base de datos WoW.']));
}

try {
    $db = new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            DB_GAME_HOST, DB_GAME_PORT, DB_GAME_NAME),
        DB_GAME_USER,
        DB_GAME_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    http_response_code(500);
    error_log('DB_GAME connection error: ' . $e->getMessage());
    die(json_encode(['error' => 'Error de conexión a la base de datos del minijuego.']));
}