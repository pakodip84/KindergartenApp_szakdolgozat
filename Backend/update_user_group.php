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
    $userId = isset($data['user_id']) ? (int)$data['user_id'] : 0;
    $rawGroupIds = $data['group_ids'] ?? [];

    if ($userId <= 0 || !is_array($rawGroupIds)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Érvénytelen felhasználó vagy csoport adat."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $groupIds = array_values(array_unique(array_filter(array_map('intval', $rawGroupIds), function ($id) {
        return $id > 0;
    })));

    $conn->begin_transaction();

    $delStmt = $conn->prepare("DELETE FROM user_groups WHERE user_id = ?");
    if (!$delStmt) {
        throw new Exception("Törlési előkészítési hiba: " . $conn->error);
    }
    $delStmt->bind_param("i", $userId);
    if (!$delStmt->execute()) {
        throw new Exception("Törlési hiba: " . $delStmt->error);
    }
    $delStmt->close();

    if (count($groupIds) > 0) {
        $insStmt = $conn->prepare("INSERT INTO user_groups (user_id, group_id) VALUES (?, ?)");
        if (!$insStmt) {
            throw new Exception("Beszúrási előkészítési hiba: " . $conn->error);
        }
        foreach ($groupIds as $gid) {
            $insStmt->bind_param("ii", $userId, $gid);
            if (!$insStmt->execute()) {
                throw new Exception("Csoport hozzárendelési hiba: " . $insStmt->error);
            }
        }
        $insStmt->close();
    }

    $conn->commit();
    $conn->close();

    http_response_code(200);
    echo json_encode(["success" => true, "message" => "Csoport-hozzárendelés frissítve."], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    if ($conn && $conn->errno) {
        $conn->rollback();
    }
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Szerver oldali hiba: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>