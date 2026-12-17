<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

try {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'DIRECTOR') {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Hozzáférés megtagadva. Csak az igazgató törölhet programot."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $data = json_decode(file_get_contents("php://input"), true);
    $id = isset($data['id']) ? (int)$data['id'] : 0;

    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Érvénytelen program azonosító."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $stmt = $conn->prepare("DELETE FROM programs WHERE id = ?");
    if (!$stmt) {
        throw new Exception("Előkészítési hiba: " . $conn->error);
    }

    $stmt->bind_param("i", $id);
    if (!$stmt->execute()) {
        throw new Exception("Törlési hiba: " . $stmt->error);
    }

    if ($stmt->affected_rows === 0) {
        $stmt->close();
        $conn->close();
        http_response_code(404);
        echo json_encode(["success" => false, "message" => "A program nem található."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $stmt->close();
    $conn->close();

    http_response_code(200);
    echo json_encode(["success" => true, "message" => "Program törölve az adatbázisból."], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Szerver oldali hiba: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>