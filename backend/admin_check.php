<?php
require_once 'config.php';

function requireAdmin()
{
    global $dbWow;

    if (!isset($_SESSION['account_id'])) {
        http_response_code(403);
        die(json_encode(['success' => false, 'message' => 'No autenticado.']));
    }

    $stmt = $dbWow->prepare("SELECT is_admin FROM account WHERE id = :id");
    $stmt->execute([':id' => $_SESSION['account_id']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || (int)$row['is_admin'] !== 1) {
        http_response_code(403);
        die(json_encode(['success' => false, 'message' => 'Acceso denegado.']));
    }
}
