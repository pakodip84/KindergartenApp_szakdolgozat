<?php
require_once 'config.php';

try {
    // Csak azokat az elemeket kéri le, akiknek az is_active mezője 1
    $sql = "SELECT id, last_name, first_name, birth_date, group_id, parent_name, parent_phone 
            FROM children 
            WHERE is_active = 1 
            ORDER BY last_name ASC, first_name ASC";

    $result = $conn->query($sql);

    if (!$result) {
        throw new Exception("Lekérdezési hiba: " . $conn->error);
    }

    $children = [];
    while ($row = $result->fetch_assoc()) {
        $children[] = $row;
    }

    http_response_code(200);
    echo json_encode($children, JSON_UNESCAPED_UNICODE);

    $conn->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Szerver oldali hiba: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>