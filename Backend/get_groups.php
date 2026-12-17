<?php
session_start();
require_once 'config.php';

try {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'DIRECTOR') {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Hozzáférés megtagadva."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $sql = "SELECT id, name, room_number FROM `groups` ORDER BY id ASC";
    $result = $conn->query($sql);

    if (!$result) {
        throw new Exception("Lekérdezési hiba: " . $conn->error);
    }

    $groups = [];
    while ($row = $result->fetch_assoc()) {
        $groups[] = $row;
    }

    http_response_code(200);
    echo json_encode($groups, JSON_UNESCAPED_UNICODE);
    $conn->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Szerver oldali hiba: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>