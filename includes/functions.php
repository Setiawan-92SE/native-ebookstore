<?php
function isLoggedIn() {
  return isset($_SESSION['user']);
}

function getUser() {
  return $_SESSION['user'] ?? null;
}

function hasRole($role) {
  return isset($_SESSION['user']) && $_SESSION['user']['role'] === $role;
}

function requireRole($role, $redirect = 'login.php') {
  if (!hasRole($role)) {
    header("Location: $redirect");
    exit;
  }
}

function requireLogin($redirect = '../pages/login.php') {
  if (!isLoggedIn()) {
    header("Location: $redirect");
    exit;
  }
}

function formatRupiah($amount) {
  return 'Rp ' . number_format($amount, 0, ',', '.');
}

function getBookById($id, $books) {
  foreach ($books as $book) {
    if ($book['id'] == $id) return $book;
  }
  return null;
}

function getUserById($id, $users) {
  foreach ($users as $user) {
    if ($user['id'] == $id) return $user;
  }
  return null;
}

function getCartTotal($cart, $books) {
  $total = 0;
  foreach ($cart as $item) {
    $book = getBookById($item['book_id'], $books);
    if ($book) $total += $book['price'] * $item['qty'];
  }
  return $total;
}

function getCartCount($cart) {
  return array_sum(array_column($cart, 'qty'));
}

function getOrdersByBuyer($buyerId, $orders) {
  return array_filter($orders, fn($o) => $o['buyer_id'] == $buyerId);
}

function getOrdersBySeller($sellerId, $orders, $books) {
  $sellerBookIds = array_column(array_filter($books, fn($b) => $b['seller_id'] == $sellerId), 'id');
  return array_filter($orders, fn($o) => in_array($o['book_id'], $sellerBookIds));
}

function addToCart($bookId) {
  if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
  foreach ($_SESSION['cart'] as &$item) {
    if ($item['book_id'] == $bookId) {
      $item['qty']++;
      return;
    }
  }
  $_SESSION['cart'][] = ['book_id' => $bookId, 'qty' => 1];
}

function removeFromCart($bookId) {
  if (!isset($_SESSION['cart'])) return;
  $_SESSION['cart'] = array_values(array_filter($_SESSION['cart'], fn($i) => $i['book_id'] != $bookId));
}
