<?php
require 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['account_id'])) {
    echo json_encode(['success' => false, 'message' => 'No has iniciado sesión.']);
    exit;
}

$accountId = (int)$_SESSION['account_id'];
$body = json_decode(file_get_contents('php://input'), true);
$itemId = isset($body['item_id'])        ? (int)$body['item_id']            : 0;
$characterName = isset($body['character_name']) ? trim($body['character_name'])     : '';

const NEEDS_CHARACTER = ['montura', 'mascota', 'moneda', 'cosmetico'];

try {
    $itemStmt = $db->prepare("SELECT * FROM shop_items WHERE id = :id AND active = true");
    $itemStmt->execute([':id' => $itemId]);
    $item = $itemStmt->fetch(PDO::FETCH_ASSOC);
    if (!$item) {
        echo json_encode(['success' => false, 'message' => 'Producto no encontrado o no disponible.']);
        exit;
    }
    $cost = (int)$item['cost'];
    $category = $item['category'];
    $needsChar = in_array($category, NEEDS_CHARACTER);

    if ($needsChar && $characterName === '') {
        echo json_encode(['success' => false, 'message' => 'Debes indicar el nombre del personaje.']);
        exit;
    }

    $stmt = $db->prepare("SELECT total_points FROM minigame_points WHERE account_id = :id");
    $stmt->execute([':id' => $accountId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $currentPoints = $row ? (int)$row['total_points'] : 0;

    if ($currentPoints < $cost) {
        echo json_encode([
            'success' => false,
            'message' => 'No tienes suficientes puntos.',
            'current_points' => $currentPoints,
            'needed' => $cost,
        ]);
        exit;
    }

    $db->prepare("
        UPDATE minigame_points
        SET total_points = total_points - :cost, updated_at = NOW()
        WHERE account_id = :id
    ")->execute([':cost' => $cost, ':id' => $accountId]);

    if (!empty($item['service_type'])) {
        $db->prepare("
            INSERT INTO pending_services (account_id, service_type, status, created_at)
            VALUES (:id, :type, 'pending', NOW())
        ")->execute([':id' => $accountId, ':type' => $item['service_type']]);
    } elseif ($needsChar) {
        $db->prepare("
            INSERT INTO pending_deliveries (account_id, item_id, item_name, character_name, status, created_at)
            VALUES (:account, :item, :name, :char, 'pending', NOW())
        ")->execute([
            ':account' => $accountId,
            ':item' => $itemId,
            ':name' => $item['name'],
            ':char' => $characterName,
        ]);
    }

    $stmt2 = $db->prepare("SELECT total_points FROM minigame_points WHERE account_id = :id");
    $stmt2->execute([':id' => $accountId]);
    $updated = $stmt2->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'  => true,
        'message'  => '¡Compra realizada! ' . $item['name'] . ' será enviado a tu personaje.',
        'total_points' => $updated ? (int)$updated['total_points'] : 0,
        'item' => $item['name'],
        'pending' => !empty($item['service_type']),
        'needs_delivery' => $needsChar,
        'character' => $characterName,
    ]);
} catch (PDOException $e) {
    error_log('purchase error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
