<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Érvénytelen kérésmetódus."
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

$inputData = json_decode(file_get_contents('php://input'), true);

$idsToDelete = [];

if (isset($inputData['ids']) && is_array($inputData['ids'])) {
    $idsToDelete = array_map('intval', $inputData['ids']);
} elseif (isset($inputData['id'])) {
    $idsToDelete[] = intval($inputData['id']);
}

$idsToDelete = array_filter($idsToDelete, function($id) {
    return $id > 0;
});

if (empty($idsToDelete)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Nincs megadva érvényes gyermek azonosító a művelethez!"
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

// Dinamikus kérdőjelek
$placeholders = implode(',', array_fill(0, count($idsToDelete), '?'));
$types = str_repeat('i', count($idsToDelete));

// Logikai inaktiválás (UPDATE)
$stmt = $conn->prepare("UPDATE children SET is_active = 0 WHERE id IN ($placeholders)");
$stmt->bind_param($types, ...$idsToDelete);

if ($stmt->execute()) {
    $updatedCount = $stmt->affected_rows;
    http_response_code(200);
    echo json_encode([
        "success" => true,
        "message" => "Sikeresen inaktiválva {$updatedCount} gyermek a rendszerből!",
        "deleted_count" => $updatedCount
    ], JSON_UNESCAPED_UNICODE);
} else {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Adatbázis hiba az inaktiválás során: " . $stmt->error
    ], JSON_UNESCAPED_UNICODE);
}

$stmt->close();
$conn->close();
?>