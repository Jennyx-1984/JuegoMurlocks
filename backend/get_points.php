<?php
require 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['account_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autenticado.']);
    exit;
}

$accountId = (int)$_SESSION['account_id'];

try {
    $stmt = $db->prepare(
        "SELECT total_points FROM minigame_points WHERE account_id = :id"
    );
    $stmt->execute([':id' => $accountId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    $hist = $db->prepare("
        SELECT play_date, score
        FROM daily_minigame_log
        WHERE account_id = :id
        ORDER BY play_date DESC
        LIMIT 30
    ");
    $hist->execute([':id' => $accountId]);

    echo json_encode([
        'success' => true,
        'username' => $_SESSION['username'],
        'total_points' => $row ? (int)$row['total_points'] : 0,
        'history' => $hist->fetchAll(PDO::FETCH_ASSOC),
    ]);
} catch (PDOException $e) {
    error_log('get_points error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor.']);
}
