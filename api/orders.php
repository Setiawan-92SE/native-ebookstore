<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../database/config.php";

$method = $_SERVER["REQUEST_METHOD"];

if ($method === "GET") {
    $buyer_id = $_GET["buyer_id"] ?? null;
    $seller_id = $_GET["seller_id"] ?? null;

    if ($buyer_id) {
        $stmt = $db->prepare("SELECT o.*, b.title, b.author, b.cover_color FROM orders o JOIN books b ON o.book_id = b.id WHERE o.buyer_id = ? ORDER BY o.created_at DESC");
        $stmt->bind_param("i", $buyer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $orders = $result->fetch_all(MYSQLI_ASSOC);
        echo json_encode(["status" => "success", "count" => count($orders), "data" => $orders]);
    } elseif ($seller_id) {
        $stmt = $db->prepare("SELECT o.*, b.title, b.author, u.name as buyer_name FROM orders o JOIN books b ON o.book_id = b.id JOIN users u ON o.buyer_id = u.id WHERE b.seller_id = ? ORDER BY o.created_at DESC");
        $stmt->bind_param("i", $seller_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $orders = $result->fetch_all(MYSQLI_ASSOC);
        echo json_encode(["status" => "success", "count" => count($orders), "data" => $orders]);
    } else {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Please provide buyer_id or seller_id"]);
    }
} elseif ($method === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (isset($data["buyer_id"]) && isset($data["book_id"]) && isset($data["quantity"])) {
        $buyer_id = $data["buyer_id"];
        $book_id = $data["book_id"];
        $quantity = $data["quantity"];

        // Get book price and seller_id
        $stmt = $db->prepare("SELECT price, seller_id FROM books WHERE id = ?");
        $stmt->bind_param("i", $book_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $book = $result->fetch_assoc();

        if ($book) {
            $total = $book["price"] * $quantity;
            $date = date("Y-m-d");

            $stmt = $db->prepare("INSERT INTO orders (buyer_id, book_id, quantity, total, status, date) VALUES (?, ?, ?, ?, \"pending\", ?)");
            $stmt->bind_param("iiiis", $buyer_id, $book_id, $quantity, $total, $date);
            
            if ($stmt->execute()) {
                $order_id = $db->insert_id;
                echo json_encode(["status" => "success", "message" => "Order created successfully", "order_id" => $order_id]);
            } else {
                http_response_code(500);
                echo json_encode(["status" => "error", "message" => "Failed to create order"]);
            }
        } else {
            http_response_code(404);
            echo json_encode(["status" => "error", "message" => "Book not found"]);
        }
    } else {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Incomplete order data"]);
    }
} else {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed"]);
}
