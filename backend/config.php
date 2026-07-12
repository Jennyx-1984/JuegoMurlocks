<?php
session_start();
require_once __DIR__ . '/env.php';
// ============================================================
//  CONFIGURACIÓN – edita este bloque con los datos de tu servidor. Este template utiliza postgreSQL con TrinityCore. Si tu server
//utiliza otro emulador y base de datos hay que reconfigurar las querys de los scripts.
// ============================================================

// -- Base de datos del servidor WoW (solo lectura, para autenticar
// Aquí están los usuarios del servidor (tabla "account" con sha_pass_hash)
define('DB_WOW_HOST', $_ENV['DB_WOW_HOST']);
define('DB_WOW_PORT', $_ENV['DB_WOW_PORT']);
define('DB_WOW_NAME', $_ENV['DB_WOW_NAME']);
define('DB_WOW_USER', $_ENV['DB_WOW_USER']);
define('DB_WOW_PASS', $_ENV['DB_WOW_PASS']);

define('DB_GAME_HOST', $_ENV['DB_GAME_HOST']);
define('DB_GAME_PORT', $_ENV['DB_GAME_PORT']);
define('DB_GAME_NAME', $_ENV['DB_GAME_NAME']);
define('DB_GAME_USER', $_ENV['DB_GAME_USER']);
define('DB_GAME_PASS', $_ENV['DB_GAME_PASS']);

define('MIN_SCORE_FOR_POINTS', (int) $_ENV['MIN_SCORE_FOR_POINTS']);

// ============================================================
//  Conexiones (no tocar)
// ============================================================

try {
    // Conexión a la BD WoW (para login)
    $dbWow = new PDO(
        sprintf('pgsql:host=%s;port=%s;dbname=%s', DB_WOW_HOST, DB_WOW_PORT, DB_WOW_NAME),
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
        sprintf('pgsql:host=%s;port=%s;dbname=%s', DB_GAME_HOST, DB_GAME_PORT, DB_GAME_NAME),
        DB_GAME_USER,
        DB_GAME_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    http_response_code(500);
    error_log('DB_GAME connection error: ' . $e->getMessage());
    die(json_encode(['error' => 'Error de conexión a la base de datos del minijuego.']));
}
