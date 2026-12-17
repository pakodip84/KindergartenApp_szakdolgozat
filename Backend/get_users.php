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

    $sql = "SELECT id, full_name, email, role, created_at FROM users WHERE is_active = 1 ORDER BY id ASC";
    $result = $conn->query($sql);

    if (!$result) {
        throw new Exception("Lekérdezési hiba a users táblából: " . $conn->error);
    }

    $users = [];
    while ($row = $result->fetch_assoc()) {
        $userId = (int)$row['id'];

        $groupSql = "SELECT g.id, g.name FROM `groups` g
                     JOIN user_groups ug ON g.id = ug.group_id
                     WHERE ug.user_id = $userId";
        $groupResult = $conn->query($groupSql);

        $groupNames = [];
        $groupIds = [];
        if ($groupResult) {
            while ($gRow = $groupResult->fetch_assoc()) {
                $groupNames[] = $gRow['name'];
                $groupIds[] = (int)$gRow['id'];
            }
        }

        $row['assigned_groups'] = count($groupNames) > 0 ? implode(', ', $groupNames) : null;
        $row['group_ids'] = $groupIds;

        $users[] = $row;
    }

    http_response_code(200);
    echo json_encode($users, JSON_UNESCAPED_UNICODE);

    $conn->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Szerver oldali hiba: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>