<?php
require_once __DIR__ . "/../database/config.php";

try {
    $db = getDB();
    
    $users = [];
    $result = $db->query("SELECT * FROM users ORDER BY id ASC");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
    }

    $books = [];
    $result = $db->query("SELECT * FROM books ORDER BY id ASC");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $books[] = $row;
        }
    }

    $orders = [];
    $result = $db->query("SELECT * FROM orders ORDER BY created_at DESC");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $orders[] = $row;
        }
    }

    $categories = [];
    $tableExists = $db->query("SHOW TABLES LIKE 'categories'")->num_rows > 0;
    if ($tableExists) {
        $result = $db->query("SELECT name FROM categories ORDER BY name ASC");
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $categories[] = $row['name'];
            }
        }
    }
    if (empty($categories)) {
        $result = $db->query("SELECT DISTINCT category FROM books ORDER BY category ASC");
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $categories[] = $row['category'];
            }
        }
    }
    if (empty($categories)) {
        $categories = ['Novel', 'Self-Help', 'Teknologi', 'Sejarah', 'Bisnis', 'Fiksi', 'Sains', 'Pendidikan'];
    }

    $cart = $_SESSION['cart'] ?? [];

} catch (Exception $e) {
    $users = [];
    $books = [];
    $orders = [];
    $categories = ['Novel', 'Self-Help', 'Teknologi', 'Sejarah', 'Bisnis', 'Fiksi', 'Sains'];
    $cart = $_SESSION['cart'] ?? [];
}
