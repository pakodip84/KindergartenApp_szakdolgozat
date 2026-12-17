<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'config.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(["success" => false, "message" => "Csak POST kérés engedélyezett."], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $rawInput = file_get_contents('php://input');
    $inputData = json_decode($rawInput, true);

    if (!$inputData) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Érvénytelen JSON adat érkezett!"], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $email    = isset($inputData['email']) ? trim($inputData['email']) : '';
    $password = isset($inputData['password']) ? trim($inputData['password']) : '';

    if (empty($email) || empty($password)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Hiányzó e-mail vagy jelszó!"], JSON_UNESCAPED_UNICODE);
        exit();
    }

    //Csak az aktív (is_active = 1) felhasználók jelentkezhetnek be
    $stmt = $conn->prepare("SELECT id, full_name, email, password_hash, role, is_active FROM users WHERE email = ? AND is_active = 1");
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "SQL előkészítési hiba: " . $conn->error], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        
        if (password_verify($password, $user['password_hash'])) {
            
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email']     = $user['email'];
            $_SESSION['role']      = $user['role'];

            http_response_code(200);
            echo json_encode([
                "success" => true,
                "message" => "Sikeres bejelentkezés!",
                "user" => [
                    "id"        => $user['id'],
                    "full_name" => $user['full_name'],
                    "email"     => $user['email'],
                    "role"      => $user['role']
                ]
            ], JSON_UNESCAPED_UNICODE);

        } else {
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "Hibás e-mail cím vagy jelszó!"], JSON_UNESCAPED_UNICODE);
        }

    } else {
        http_response_code(401);
        echo json_encode(["success" => false, "message" => "Hibás e-mail cím vagy jelszó!"], JSON_UNESCAPED_UNICODE);
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Szerver oldali hiba: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>