<?php
session_start();
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

require_once __DIR__ . "/../database/config.php";

$method = $_SERVER["REQUEST_METHOD"];
$input = json_decode(file_get_contents("php://input"), true) ?: $_POST;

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
} elseif ($method === "POST") {
    $title = trim($input["title"] ?? "");
    $author = trim($input["author"] ?? "");
    $category = $input["category"] ?? "Novel";
    $price = intval($input["price"] ?? 0);
    $pages = intval($input["pages"] ?? 0);
    $publisher = trim($input["publisher"] ?? "");
    $year = intval($input["year"] ?? date("Y"));
    $description = trim($input["description"] ?? "");
    $stock = intval($input["stock"] ?? 0);
    $sellerId = intval($input["seller_id"] ?? 0);

    if (!$title || !$author || $price <= 0 || $sellerId <= 0) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Data tidak lengkap"]);
        exit;
    }

    $coverColors = [
        'linear-gradient(135deg, #1e3a5f, #2d6a9f)',
        'linear-gradient(135deg, #1a1a2e, #e94560)',
        'linear-gradient(135deg, #0d1117, #238636)',
        'linear-gradient(135deg, #2d1b00, #c8860a)',
        'linear-gradient(135deg, #064e3b, #10b981)',
        'linear-gradient(135deg, #451a03, #d97706)',
    ];
    $coverColor = $coverColors[array_rand($coverColors)];

    $stmt = $db->prepare("INSERT INTO books (title, author, category, price, cover_color, seller_id, description, pages, publisher, year, stock) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssisssisis", $title, $author, $category, $price, $coverColor, $sellerId, $description, $pages, $publisher, $year, $stock);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Buku berhasil ditambahkan", "id" => $stmt->insert_id]);
    } else {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Gagal menambahkan buku"]);
    }
} elseif ($method === "PUT") {
    $id = intval($input["id"] ?? 0);
    $title = trim($input["title"] ?? "");
    $author = trim($input["author"] ?? "");
    $category = $input["category"] ?? "Novel";
    $price = intval($input["price"] ?? 0);
    $pages = intval($input["pages"] ?? 0);
    $publisher = trim($input["publisher"] ?? "");
    $year = intval($input["year"] ?? date("Y"));
    $description = trim($input["description"] ?? "");
    $stock = intval($input["stock"] ?? 0);
    $sellerId = intval($input["seller_id"] ?? 0);

    if (!$id || !$title || !$author || $price <= 0 || $sellerId <= 0) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Data tidak lengkap"]);
        exit;
    }

    $stmt = $db->prepare("UPDATE books SET title = ?, author = ?, category = ?, price = ?, description = ?, pages = ?, publisher = ?, year = ?, stock = ? WHERE id = ? AND seller_id = ?");
    $stmt->bind_param("sssisisiiii", $title, $author, $category, $price, $description, $pages, $publisher, $year, $stock, $id, $sellerId);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Buku berhasil diperbarui"]);
    } else {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Gagal memperbarui buku"]);
    }
} elseif ($method === "DELETE") {
    $id = intval($_GET["id"] ?? 0);
    $sellerId = intval($_GET["seller_id"] ?? 0);

    if (!$id || !$sellerId) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "ID tidak valid"]);
        exit;
    }

    $stmt = $db->prepare("DELETE FROM books WHERE id = ? AND seller_id = ?");
    $stmt->bind_param("ii", $id, $sellerId);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Buku berhasil dihapus"]);
    } else {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Gagal menghapus buku"]);
    }
} else {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed"]);
}
