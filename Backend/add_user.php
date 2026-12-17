<?php
session_start();
require_once 'config.php';

try {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'DIRECTOR') {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Hozzáférés megtagadva."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $data = json_decode(file_get_contents("php://input"), true);

    $fullName = trim($data['full_name'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $role = trim($data['role'] ?? '');
    $groupId = isset($data['group_id']) && $data['group_id'] !== '' ? (int)$data['group_id'] : null;

    if (empty($fullName) || empty($email) || empty($password) || empty($role)) {
        echo json_encode(["success" => false, "message" => "Minden kötelező mezőt ki kell tölteni!"], JSON_UNESCAPED_UNICODE);
        exit();
    }

    // Jelszó hash-elése
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

    // Felhasználó beszúrása
    $stmt = $conn->prepare("INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $fullName, $email, $passwordHash, $role);

    if ($stmt->execute()) {
        $userId = $stmt->insert_id;
        $stmt->close();

        // Ha választott csoportot, beillesztjük a user_groups táblába
        if ($groupId) {
            $groupStmt = $conn->prepare("INSERT INTO user_groups (user_id, group_id) VALUES (?, ?)");
            $groupStmt->bind_param("ii", $userId, $groupId);
            $groupStmt->execute();
            $groupStmt->close();
        }

        echo json_encode(["success" => true, "message" => "Felhasználó sikeresen rögzítve!"], JSON_UNESCAPED_UNICODE);
    } else {
        throw new Exception("Hiba az adatbázisba írás során: " . $stmt->error);
    }

    $conn->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Szerver oldali hiba: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>