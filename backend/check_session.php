<?php
require 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['account_id'])) {
    echo json_encode(['logged' => false]);
    exit;
}

$stmtAdmin = $dbWow->prepare("SELECT is_admin FROM account WHERE id = :id");
$stmtAdmin->execute([':id' => $_SESSION['account_id']]);
$adminRow = $stmtAdmin->fetch(PDO::FETCH_ASSOC);

$stmtPts = $db->prepare("SELECT total_points FROM minigame_points WHERE account_id = :id");
$stmtPts->execute([':id' => $_SESSION['account_id']]);
$ptsRow = $stmtPts->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'logged'  => true,
    'username' => $_SESSION['username'],
    'total_points' => $ptsRow ? (int)$ptsRow['total_points'] : 0,
    'is_admin' => $adminRow ? (int)$adminRow['is_admin'] === 1 : false,
]);
