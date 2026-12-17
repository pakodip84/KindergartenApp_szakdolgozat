<?php

header("Acces-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'kindergarten_db';

$conn = new mysqli($host, $user, $pass, $db);

if($conn->connect_error){
    http_response_code(500);
    echo json_encode (["error" => "Adatbázis csatlakozási hiba: " . $conn->connect_error]);
    exit();
}

$conn->set_charset("utf8mb4");

?>