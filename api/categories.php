<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../database/config.php";

$method = $_SERVER["REQUEST_METHOD"];

if ($method === "GET") {
    $result = $db->query("SELECT DISTINCT category FROM books ORDER BY category ASC");
    $categories = $result->fetch_all(MYSQLI_ASSOC);
    $category_list = array_column($categories, "category");
    echo json_encode(["status" => "success", "count" => count($category_list), "data" => $category_list]);
} else {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed"]);
}
