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
        SELECT rp.id, rp.season, rp.title, rp.location_type, rp.recommended_group_id, rp.description,
               g.name AS group_name
        FROM recommended_programs rp
        LEFT JOIN `groups` g ON rp.recommended_group_id = g.id
        ORDER BY FIELD(rp.season, 'SPRING', 'SUMMER', 'AUTUMN', 'WINTER'), rp.id ASC
    ";
    $result = $conn->query($sql);
    if (!$result) {
        throw new Exception("Lekérdezési hiba: " . $conn->error);
    }

    $grouped = [
        'SPRING' => [],
        'SUMMER' => [],
        'AUTUMN' => [],
        'WINTER' => []
    ];

    while ($row = $result->fetch_assoc()) {
        $s = $row['season'];
        if (isset($grouped[$s])) {
            $grouped[$s][] = $row;
        }
    }

    http_response_code(200);
    echo json_encode($grouped, JSON_UNESCAPED_UNICODE);
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Szerver oldali hiba: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>