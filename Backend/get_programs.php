<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

try {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        http_response_code(401);
        echo json_encode(["success" => false, "message" => "Bejelentkezés szükséges."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $sql = "
        SELECT p.id, p.title, p.event_date, p.start_time, p.location_type, p.status,
               p.created_by, p.reviewed_by, p.reviewed_at, p.created_at,
               u.full_name AS created_by_name
        FROM programs p
        LEFT JOIN users u ON p.created_by = u.id
        ORDER BY p.event_date ASC, p.start_time ASC, p.id DESC
    ";
    $result = $conn->query($sql);

    if (!$result) {
        throw new Exception("Lekérdezési hiba: " . $conn->error);
    }

    $programs = [];
    while ($row = $result->fetch_assoc()) {
        $programId = (int)$row['id'];

        $gSql = "
            SELECT g.id, g.name
            FROM `groups` g
            JOIN program_groups pg ON g.id = pg.group_id
            WHERE pg.program_id = $programId
            ORDER BY g.id ASC
        ";
        $gResult = $conn->query($gSql);

        $groupNames = [];
        $groupIds = [];
        if ($gResult) {
            while ($gRow = $gResult->fetch_assoc()) {
                $groupNames[] = $gRow['name'];
                $groupIds[] = (int)$gRow['id'];
            }
        }

        $row['group_names'] = count($groupNames) > 0 ? implode(', ', $groupNames) : null;
        $row['group_ids'] = $groupIds;
        $programs[] = $row;
    }

    http_response_code(200);
    echo json_encode($programs, JSON_UNESCAPED_UNICODE);
    $conn->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Szerver oldali hiba: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>