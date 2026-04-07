<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../database/config.php";

$method = $_SERVER["REQUEST_METHOD"];

if ($method === "GET") {
    $category = $_GET["category"] ?? null;
    $search = $_GET["search"] ?? null;
    $id = $_GET["id"] ?? null;

    if ($id) {
        $stmt = $db->prepare("SELECT * FROM books WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $book = $result->fetch_assoc();
        
        if ($book) {
            echo json_encode(["status" => "success", "data" => $book]);
        } else {
            http_response_code(404);
            echo json_encode(["status" => "error", "message" => "Book not found"]);
        }
    } else {
        $query = "SELECT * FROM books WHERE 1=1";
        $params = [];
        $types = "";

        if ($category) {
            $query .= " AND category = ?";
            $params[] = $category;
            $types .= "s";
        }

        if ($search) {
            $query .= " AND (title LIKE ? OR author LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= "ss";
        }

        $stmt = $db->prepare($query);
        if ($types) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $books = $result->fetch_all(MYSQLI_ASSOC);

        echo json_encode(["status" => "success", "count" => count($books), "data" => $books]);
    }
} else {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed"]);
}
