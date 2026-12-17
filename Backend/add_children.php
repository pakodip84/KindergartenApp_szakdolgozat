<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Bármilyen hiba esetén is garantáljuk a JSON választ
try {
    require_once 'config.php';

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(["success" => false, "message" => "Csak POST kérés engedélyezett."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $rawInput = file_get_contents('php://input');
    $inputData = json_decode($rawInput, true);

    if (!$inputData) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Érvénytelen vagy hiányzó JSON adat."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $group_id     = isset($inputData['group_id']) ? intval($inputData['group_id']) : null;
    $first_name   = isset($inputData['first_name']) ? trim($inputData['first_name']) : '';
    $last_name    = isset($inputData['last_name']) ? trim($inputData['last_name']) : '';
    $birth_date   = isset($inputData['birth_date']) ? trim($inputData['birth_date']) : '';
    $parent_name  = isset($inputData['parent_name']) ? trim($inputData['parent_name']) : '';
    $parent_phone = isset($inputData['parent_phone']) ? trim($inputData['parent_phone']) : '';

    if (empty($first_name) || empty($last_name) || empty($birth_date) || empty($group_id)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Hiányzó kötelező adatok!"], JSON_UNESCAPED_UNICODE);
        exit();
    }

    // SQL beszúrás előkészítése
    $stmt = $conn->prepare("INSERT INTO children (group_id, first_name, last_name, birth_date, parent_name, parent_phone, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");

    if (!$stmt) {
        throw new Exception("SQL előkészítési hiba: " . $conn->error);
    }

    $stmt->bind_param("isssss", $group_id, $first_name, $last_name, $birth_date, $parent_name, $parent_phone);

    if ($stmt->execute()) {
        http_response_code(201);
        echo json_encode([
            "success" => true, 
            "message" => "Gyermek sikeresen rögzítve!",
            "child_id" => $stmt->insert_id
        ], JSON_UNESCAPED_UNICODE);
    } else {
        throw new Exception("Adatbázis beszúrási hiba: " . $stmt->error);
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false, 
        "message" => "Szerver oldali hiba történt: " . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>