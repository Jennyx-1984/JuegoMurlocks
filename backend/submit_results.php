<?php
require 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['account_id'])) {
    echo json_encode(['success' => false, 'message' => 'No has iniciado sesión.']);
    exit;
}

$accountId = (int)$_SESSION['account_id'];
$body = json_decode(file_get_contents('php://input'), true);
$score = isset($body['score']) ? max(0, (int)$body['score']) : 0;
$today = date('Y-m-d');

try {
    $check = $db->prepare(
        "SELECT score FROM daily_minigame_log WHERE account_id = :id AND play_date = :date"
    );
    $check->execute([':id' => $accountId, ':date' => $today]);
    $existing = $check->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        echo json_encode([
            'success' => false,
            'message' => 'Ya jugaste hoy. ¡Vuelve mañana!',
            'score' => (int)$existing['score'],
        ]);
        exit;
    }

    $db->prepare(
        "INSERT INTO daily_minigame_log (account_id, play_date, score)
         VALUES (:id, :date, :score)"
    )->execute([':id' => $accountId, ':date' => $today, ':score' => $score]);

    $pointsEarned = ($score >= MIN_SCORE_FOR_POINTS) ? $score : 0;

    if ($pointsEarned > 0) {
        $db->prepare("
            INSERT INTO minigame_points (account_id, total_points, updated_at)
            VALUES (:id, :pts, NOW())
            ON CONFLICT (account_id)
            DO UPDATE SET
                total_points = minigame_points.total_points + EXCLUDED.total_points,
                updated_at   = NOW()
        ")->execute([':id' => $accountId, ':pts' => $pointsEarned]);
    }

    $totStmt = $db->prepare(
        "SELECT total_points FROM minigame_points WHERE account_id = :id"
    );
    $totStmt->execute([':id' => $accountId]);
    $totRow = $totStmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'score' => $score,
        'points_earned' => $pointsEarned,
        'total_points'  => $totRow ? (int)$totRow['total_points'] : 0,
    ]);
} catch (PDOException $e) {
    error_log('submit_results error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor.']);
}
