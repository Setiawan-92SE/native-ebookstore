<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../database/config.php";

$method = $_SERVER["REQUEST_METHOD"];

if ($method === "GET") {
    $id = $_GET["id"] ?? null;

    if ($id) {
        $stmt = $db->prepare("SELECT id, name, email, role, avatar, store_name, bio, joined FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if ($user) {
            echo json_encode(["status" => "success", "data" => $user]);
        } else {
            http_response_code(404);
            echo json_encode(["status" => "error", "message" => "User not found"]);
        }
    } else {
        $result = $db->query("SELECT id, name, email, role, joined FROM users");
        $users = $result->fetch_all(MYSQLI_ASSOC);
        echo json_encode(["status" => "success", "count" => count($users), "data" => $users]);
    }
} elseif ($method === "POST") {
    // Basic Login API
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (isset($data["email"]) && isset($data["password"])) {
        $email = $data["email"];
        $password = $data["password"];

        $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && ($password === $user["password"] || password_verify($password, $user["password"]))) {
            unset($user["password"]); // Jangan kirim password kembali
            echo json_encode(["status" => "success", "message" => "Login successful", "data" => $user]);
        } else {
            http_response_code(401);
            echo json_encode(["status" => "error", "message" => "Invalid email or password"]);
        }
    } else {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Incomplete login data"]);
    }
} else {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed"]);
}
