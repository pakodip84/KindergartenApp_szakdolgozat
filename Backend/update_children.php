<?php
require_once 'config.php';

try {
    // 1. Kérésmetódus ellenőrzése (PUT vagy POST fogadása)
    if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(["success" => false, "message" => "Csak PUT vagy POST kérés engedélyezett."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    // 2. Beérkező JSON adatok feldolgozása
    $rawInput = file_get_contents('php://input');
    $inputData = json_decode($rawInput, true);

    if (!$inputData) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Érvénytelen vagy hiányzó JSON adat."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    // 3. Mezők kiolvasása és tisztítása
    $id           = isset($inputData['id']) ? intval($inputData['id']) : 0;
    $group_id     = isset($inputData['group_id']) ? intval($inputData['group_id']) : null;
    $first_name   = isset($inputData['first_name']) ? trim($inputData['first_name']) : '';
    $last_name    = isset($inputData['last_name']) ? trim($inputData['last_name']) : '';
    $birth_date   = isset($inputData['birth_date']) ? trim($inputData['birth_date']) : '';
    $parent_name  = isset($inputData['parent_name']) ? trim($inputData['parent_name']) : '';
    $parent_phone = isset($inputData['parent_phone']) ? trim($inputData['parent_phone']) : '';

    // 4. Validáció: ID és kötelező mezők meglétének ellenőrzése
    if ($id <= 0 || empty($first_name) || empty($last_name) || empty($birth_date) || empty($group_id)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Hiányzó vagy érvénytelen kötelező adatok (ID, nevek, születési dátum, csoport)!"], JSON_UNESCAPED_UNICODE);
        exit();
    }

    // 5. Biztonságos SQL UPDATE utasítás előkészítése (Prepared Statement)
    $stmt = $conn->prepare("UPDATE children SET group_id = ?, first_name = ?, last_name = ?, birth_date = ?, parent_name = ?, parent_phone = ? WHERE id = ?");

    if (!$stmt) {
        throw new Exception("SQL előkészítési hiba: " . $conn->error);
    }

    // Paraméterek kötése: i = integer, s = string (isssssi -> 1 int, 5 string, 1 int)
    $stmt->bind_param("isssssi", $group_id, $first_name, $last_name, $birth_date, $parent_name, $parent_phone, $id);

    // 6. Végrehajtás és válaszadás
    if ($stmt->execute()) {
        http_response_code(200);
        echo json_encode(["success" => true, "message" => "Gyermek adatai sikeresen frissítve!"], JSON_UNESCAPED_UNICODE);
    } else {
        throw new Exception("Adatbázis módosítási hiba: " . $stmt->error);
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Szerver oldali hiba történt: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>