<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

try {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'DIRECTOR') {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Hozzáférés megtagadva. Csak az igazgató módosíthat programot."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $data = json_decode(file_get_contents("php://input"), true);
    $id = isset($data['id']) ? (int)$data['id'] : 0;

    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Érvénytelen program azonosító."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $status = isset($data['status']) ? strtoupper(trim($data['status'])) : null;
    if ($status !== null && !in_array($status, ['SUBMITTED', 'APPROVED', 'REJECTED'], true)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Érvénytelen státusz."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $reviewerId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

    if ($status !== null && count($data) <= 2) {
        $reviewedAt = $status === 'SUBMITTED' ? null : date('Y-m-d H:i:s');
        $reviewedByParam = $status === 'SUBMITTED' ? null : $reviewerId;

        $stmt = $conn->prepare("UPDATE programs SET status = ?, reviewed_by = ?, reviewed_at = ? WHERE id = ?");
        if (!$stmt) {
            throw new Exception("Előkészítési hiba: " . $conn->error);
        }
        $stmt->bind_param("sisi", $status, $reviewedByParam, $reviewedAt, $id);
        if (!$stmt->execute()) {
            throw new Exception("Frissítési hiba: " . $stmt->error);
        }
        $stmt->close();
        $conn->close();

        http_response_code(200);
        echo json_encode(["success" => true, "message" => "Program státusza frissítve."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $title = trim($data['title'] ?? '');
    $eventDate = trim($data['event_date'] ?? '');
    $startTime = isset($data['start_time']) && trim($data['start_time']) !== '' ? trim($data['start_time']) : null;
    $locationType = strtoupper(trim($data['location_type'] ?? 'INTERNAL'));
    $targetStatus = $status ?? 'SUBMITTED';
    $rawGroupIds = $data['group_ids'] ?? [];

    if ($title === '' || $eventDate === '' || !in_array($locationType, ['INTERNAL', 'EXTERNAL'], true)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Hiányzó vagy érvénytelen mezők."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $groupIds = is_array($rawGroupIds)
        ? array_values(array_unique(array_filter(array_map('intval', $rawGroupIds), function ($gid) { return $gid > 0; })))
        : [];

    $reviewedAt = $targetStatus === 'SUBMITTED' ? null : date('Y-m-d H:i:s');
    $reviewedByParam = $targetStatus === 'SUBMITTED' ? null : $reviewerId;

    $conn->begin_transaction();

    $stmt = $conn->prepare("
        UPDATE programs
        SET title = ?, event_date = ?, start_time = ?, location_type = ?, status = ?, reviewed_by = ?, reviewed_at = ?
        WHERE id = ?
    ");
    if (!$stmt) {
        throw new Exception("Előkészítési hiba: " . $conn->error);
    }
    $stmt->bind_param("sssssisi", $title, $eventDate, $startTime, $locationType, $targetStatus, $reviewedByParam, $reviewedAt, $id);
    if (!$stmt->execute()) {
        throw new Exception("Frissítési hiba: " . $stmt->error);
    }
    $stmt->close();

    $delStmt = $conn->prepare("DELETE FROM program_groups WHERE program_id = ?");
    $delStmt->bind_param("i", $id);
    $delStmt->execute();
    $delStmt->close();

    if (count($groupIds) > 0) {
        $insStmt = $conn->prepare("INSERT INTO program_groups (program_id, group_id) VALUES (?, ?)");
        foreach ($groupIds as $gid) {
            $insStmt->bind_param("ii", $id, $gid);
            $insStmt->execute();
        }
        $insStmt->close();
    }

    $conn->commit();
    $conn->close();

    http_response_code(200);
    echo json_encode(["success" => true, "message" => "Program sikeresen módosítva."], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    if ($conn && $conn->errno) {
        $conn->rollback();
    }
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Szerver oldali hiba: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>