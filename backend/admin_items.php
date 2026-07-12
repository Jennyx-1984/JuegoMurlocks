<?php
require 'config.php';
require 'admin_check.php';

header('Content-Type: application/json');
requireAdmin();

$method = $_SERVER['REQUEST_METHOD'];
$body = json_decode(file_get_contents('php://input'), true) ?? [];

function toBool($val)
{
    return $val ? 't' : 'f';
}

try {
    switch ($method) {

        case 'GET':
            $stmt = $db->query("SELECT * FROM shop_items ORDER BY sort_order, id");
            echo json_encode(['success' => true, 'items' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'POST':
            $stmt = $db->prepare("
                INSERT INTO shop_items (name, description, category, cost, icon, img_path, service_type, active, sort_order, updated_at)
                VALUES (:name, :desc, :cat, :cost, :icon, :img, :stype, :active, :order, NOW())
                RETURNING id
            ");
            $stmt->execute([
                ':name' => trim($body['name'] ?? ''),
                ':desc' => trim($body['description'] ?? ''),
                ':cat'  => $body['category'] ?? 'montura',
                ':cost' => max(0, (int)($body['cost'] ?? 0)),
                ':icon' => $body['icon'] ?? '🎁',
                ':img'  => !empty($body['img_path']) ? trim($body['img_path']) : null,
                ':stype' => !empty($body['service_type']) ? trim($body['service_type']) : null,
                ':active' => toBool($body['active'] ?? true),
                ':order' => (int)($body['sort_order'] ?? 99),
            ]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'id' => $row['id']]);
            break;

        case 'PUT':
            $id = (int)($body['id'] ?? 0);
            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'ID requerido.']);
                break;
            }

            $current = $db->prepare("SELECT * FROM shop_items WHERE id = :id");
            $current->execute([':id' => $id]);
            $existing = $current->fetch(PDO::FETCH_ASSOC);

            if (!$existing) {
                echo json_encode(['success' => false, 'message' => 'Item no encontrado.']);
                break;
            }

            $activeVal = isset($body['active']) ? toBool($body['active']) : toBool($existing['active']);

            $stmt = $db->prepare("
                UPDATE shop_items SET
                    name  = :name,
                    description  = :desc,
                    category  = :cat,
                    cost = :cost,
                    icon = :icon,
                    img_path = :img,
                    service_type = :stype,
                    active = :active,
                    sort_order = :order,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                ':name' => trim($body['name'] ?? $existing['name']),
                ':desc' => trim($body['description'] ?? $existing['description']),
                ':cat'  => $body['category'] ?? $existing['category'],
                ':cost' => max(0, (int)($body['cost'] ?? $existing['cost'])),
                ':icon' => $body['icon'] ?? $existing['icon'],
                ':img'  => !empty($body['img_path']) ? trim($body['img_path']) : $existing['img_path'],
                ':stype' => !empty($body['service_type']) ? trim($body['service_type']) : $existing['service_type'],
                ':active' => $activeVal,
                ':order' => (int)($body['sort_order'] ?? $existing['sort_order']),
                ':id' => $id,
            ]);
            echo json_encode(['success' => true]);
            break;

        case 'DELETE':
            $id = (int)($body['id'] ?? 0);
            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'ID requerido.']);
                break;
            }
            $db->prepare("UPDATE shop_items SET active = 'f', updated_at = NOW() WHERE id = :id")
                ->execute([':id' => $id]);
            echo json_encode(['success' => true]);
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    }
} catch (PDOException $e) {
    error_log('admin_items error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
