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

    $role = $_SESSION['role'];
    if (!in_array($role, ['TEACHER', 'HEAD_TEACHER', 'DIRECTOR'], true)) {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Hozzáférés megtagadva."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $data = json_decode(file_get_contents("php://input"), true);

    $title = trim($data['title'] ?? '');
    $eventDate = trim($data['event_date'] ?? '');
    $startTime = isset($data['start_time']) && trim($data['start_time']) !== '' ? trim($data['start_time']) : null;
    $locationType = strtoupper(trim($data['location_type'] ?? 'INTERNAL'));
    $rawGroupIds = $data['group_ids'] ?? [];

    if ($title === '' || $eventDate === '') {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "A program neve és dátuma kötelező."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if (!in_array($locationType, ['INTERNAL', 'EXTERNAL'], true)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Érvénytelen helyszín típus."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if (!is_array($rawGroupIds)) {
        $rawGroupIds = [];
    }

    $groupIds = array_values(array_unique(array_filter(array_map('intval', $rawGroupIds), function ($id) {
        return $id > 0;
    })));

    $createdBy = (int)$_SESSION['user_id'];
    $status = 'SUBMITTED';
    $reviewedBy = null;
    $reviewedAt = null;

    if ($role === 'DIRECTOR' && isset($data['status']) && in_array(strtoupper($data['status']), ['SUBMITTED', 'APPROVED', 'REJECTED'], true)) {
        $status = strtoupper($data['status']);
        if ($status !== 'SUBMITTED') {
            $reviewedBy = $createdBy;
            $reviewedAt = date('Y-m-d H:i:s');
        }
    }

    $conn->begin_transaction();

    $stmt = $conn->prepare("
        INSERT INTO programs (title, event_date, start_time, location_type, status, created_by, reviewed_by, reviewed_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    if (!$stmt) {
        throw new Exception("Előkészítési hiba: " . $conn->error);
    }

    $stmt->bind_param("sssssiis", $title, $eventDate, $startTime, $locationType, $status, $createdBy, $reviewedBy, $reviewedAt);
    if (!$stmt->execute()) {
        throw new Exception("Mentési hiba: " . $stmt->error);
    }

    $programId = (int)$stmt->insert_id;
    $stmt->close();

    if (count($groupIds) > 0) {
        $gStmt = $conn->prepare("INSERT INTO program_groups (program_id, group_id) VALUES (?, ?)");
        if (!$gStmt) {
            throw new Exception("Csoport hozzárendelési előkészítési hiba: " . $conn->error);
        }
        foreach ($groupIds as $gid) {
            $gStmt->bind_param("ii", $programId, $gid);
            if (!$gStmt->execute()) {
                throw new Exception("Csoport mentési hiba: " . $gStmt->error);
            }
        }
        $gStmt->close();
    }

    $conn->commit();
    $conn->close();

    http_response_code(201);
    echo json_encode([
        "success" => true,
        "message" => "Program sikeresen létrehozva.",
        "id" => $programId
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    if ($conn && $conn->errno) {
        $conn->rollback();
    }
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Szerver oldali hiba: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>