<?php
require 'config.php';
header('Content-Type: application/json');

try {
    $stmt = $db->query("
        SELECT id, name, description, category, cost, icon, img_path, service_type
        FROM shop_items
        WHERE active = true
        ORDER BY sort_order, id
    ");
    echo json_encode(['success' => true, 'items' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
} catch (PDOException $e) {
    error_log('get_items error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al cargar items.']);
}
