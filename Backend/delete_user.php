<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

try {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'DIRECTOR') {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Hozzáférés megtagadva."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $data = json_decode(file_get_contents("php://input"), true);
    $ids = $data['ids'] ?? [];

    if (!is_array($ids) || count($ids) === 0) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Nincs megadva érvényes felhasználó azonosító."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    // Egész számokra szűrjük és tisztítjuk az azonosítókat
    $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), function ($id) {
        return $id > 0;
    })));

    if (count($cleanIds) === 0) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Érvénytelen azonosítók."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    // Opcionális védelem: ne inaktiválja a saját aktuális fiókját a bejelentkezett igazgató
    if (isset($_SESSION['user_id'])) {
        $currentUserId = (int)$_SESSION['user_id'];
        $cleanIds = array_values(array_filter($cleanIds, function ($id) use ($currentUserId) {
            return $id !== $currentUserId;
        }));
    }

    if (count($cleanIds) === 0) {
        echo json_encode(["success" => false, "message" => "A saját aktív fiókodat nem inaktiválhatod."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
    $types = str_repeat('i', count($cleanIds));

    $sql = "UPDATE users SET is_active = 0 WHERE id IN ($placeholders)";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new Exception("Előkészítési hiba: " . $conn->error);
    }

    $stmt->bind_param($types, ...$cleanIds);

    if (!$stmt->execute()) {
        throw new Exception("Frissítési hiba: " . $stmt->error);
    }

    $affected = $stmt->affected_rows;
    $stmt->close();
    $conn->close();

    http_response_code(200);
    echo json_encode([
        "success" => true,
        "message" => "{$affected} felhasználó sikeresen inaktiválva."
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Szerver oldali hiba: " . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>