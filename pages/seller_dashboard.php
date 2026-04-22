<?php
session_start();
require_once '../database/config.php';
require_once '../includes/functions.php';
requireRole('seller', 'login.php');

$user = getUser();

$message = '';
$error = '';

$books = [];
$result = $db->query("SELECT * FROM books ORDER BY id ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $books[] = $row;
    }
}

$searchOrder = trim($_GET['order_search'] ?? '');
$filterStatus = $_GET['order_status'] ?? '';
$filterBook = $_GET['order_book'] ?? '';

$query = "SELECT o.*, b.title, b.author, b.category, u.name as buyer_name 
          FROM orders o 
          JOIN books b ON o.book_id = b.id 
          JOIN users u ON o.buyer_id = u.id 
          WHERE b.seller_id = {$user['id']}";
$params = [];
$types = "";

if ($searchOrder) {
    $query .= " AND (u.name LIKE ? OR b.title LIKE ? OR o.id = ?)";
    $searchTerm = "%$searchOrder%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchOrder;
    $types .= "ssi";
}

if ($filterStatus) {
    $query .= " AND o.status = ?";
    $params[] = $filterStatus;
    $types .= "s";
}

if ($filterBook) {
    $query .= " AND b.id = ?";
    $params[] = $filterBook;
    $types .= "i";
}

$query .= " ORDER BY o.created_at DESC";

$stmt = $db->prepare($query);
if ($types) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$orders = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
}

$users = [];
$result = $db->query("SELECT * FROM users");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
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

$myBooks = array_filter($books, fn($b) => $b['seller_id'] == $user['id']);
$allOrders = $orders;
$totalRevenue = count($allOrders) > 0 ? array_sum(array_column($allOrders, 'total')) : 0;
$totalSold = count($allOrders);
$pendingOrders = count(array_filter($allOrders, fn($o) => $o['status'] === 'pending'));
$processingOrders = count(array_filter($allOrders, fn($o) => $o['status'] === 'processing'));

$sellerRatings = [];
$tableExists = $db->query("SHOW TABLES LIKE 'seller_ratings'")->num_rows > 0;
if ($tableExists) {
    $result = $db->query("SELECT sr.*, u.name as buyer_name, u.avatar as buyer_avatar 
                           FROM seller_ratings sr 
                           JOIN users u ON sr.buyer_id = u.id 
                           WHERE sr.seller_id = {$user['id']} 
                           ORDER BY sr.created_at DESC");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $sellerRatings[] = $row;
        }
    }
}
$sellerAvgRating = count($sellerRatings) > 0 ? round(array_sum(array_column($sellerRatings, 'rating')) / count($sellerRatings), 1) : 0;
$sellerTotalRatings = count($sellerRatings);

$revenueByMonth = [];
$monthlyOrders = [];
for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-{$i} months"));
    $monthName = date('M', strtotime("-{$i} months"));
    $revenueByMonth[] = $monthName;
    $monthlyOrders[] = 0;
}
foreach ($allOrders as $order) {
    $orderMonth = date('Y-m', strtotime($order['created_at']));
    $idx = array_search(date('M', strtotime($order['created_at'])), $revenueByMonth);
    if ($idx !== false) {
        $monthlyOrders[$idx] += floatval($order['total']);
    }
}
$categoryStats = [];
$catResult = $db->query("SELECT b.category, COUNT(*) as total_books, COALESCE(SUM(b.sold), 0) as total_sold 
                          FROM books b WHERE b.seller_id = {$user['id']} GROUP BY b.category");
if ($catResult) {
    while ($row = $catResult->fetch_assoc()) {
        $categoryStats[] = $row;
    }
}

if (isset($_SESSION['seller_message'])) {
      $message = $_SESSION['seller_message'];
      unset($_SESSION['seller_message']);
    }
    $error = $_SESSION['seller_error'] ?? '';
    unset($_SESSION['seller_error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['add_book'])) {
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $category = $_POST['category'] ?? 'Novel';
    $newCategory = trim($_POST['new_category'] ?? '');
    
    if ($newCategory) {
        $checkStmt = $db->prepare("SELECT id FROM categories WHERE name = ?");
        $checkStmt->bind_param("s", $newCategory);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        if (!$checkResult->fetch_assoc()) {
            $insertCat = $db->prepare("INSERT INTO categories (name) VALUES (?)");
            $insertCat->bind_param("s", $newCategory);
            $insertCat->execute();
        }
        $category = $newCategory;
    }
    
    $price = intval($_POST['price'] ?? 0);
    $pages = intval($_POST['pages'] ?? 0);
    $publisher = trim($_POST['publisher'] ?? '');
    $year = intval($_POST['year'] ?? date('Y'));
    $bookDescription = trim($_POST['description'] ?? '');
    $stock = intval($_POST['stock'] ?? 0);
    
    $coverColors = [
      'linear-gradient(135deg, #1e3a5f, #2d6a9f)',
      'linear-gradient(135deg, #1a1a2e, #e94560)',
      'linear-gradient(135deg, #0d1117, #238636)',
      'linear-gradient(135deg, #2d1b00, #c8860a)',
      'linear-gradient(135deg, #064e3b, #10b981)',
      'linear-gradient(135deg, #451a03, #d97706)',
      'linear-gradient(135deg, #1e3a5f, #3b82f6)',
      'linear-gradient(135deg, #7c2d12, #ef4444)',
      'linear-gradient(135deg, #1e1b4b, #7c3aed)',
      'linear-gradient(135deg, #14532d, #84cc16)',
      'linear-gradient(135deg, #0c4a6e, #06b6d4)',
      'linear-gradient(135deg, #18181b, #71717a)'
    ];
    $cover_color = $coverColors[array_rand($coverColors)];
    
    $titleEsc = $db->real_escape_string($title);
    $authorEsc = $db->real_escape_string($author);
    $catEsc = $db->real_escape_string($category);
    $descEsc = $db->real_escape_string($bookDescription);
    $pubEsc = $db->real_escape_string($publisher);
    $coverEsc = $db->real_escape_string($cover_color);
    $sellerId = intval($user['id']);
    
    $sql = "INSERT INTO books (title, author, category, price, cover_color, seller_id, description, pages, publisher, year, stock) VALUES ('$titleEsc', '$authorEsc', '$catEsc', $price, '$coverEsc', $sellerId, '$descEsc', $pages, '$pubEsc', $year, $stock)";
    
    if ($db->query($sql)) {
      $books = [];
      $result = $db->query("SELECT * FROM books ORDER BY id ASC");
      if ($result) {
          while ($row = $result->fetch_assoc()) {
              $books[] = $row;
          }
      }
      $message = 'Buku baru "' . htmlspecialchars($title) . '" berhasil ditambahkan!';
    } else {
      $error = 'Gagal menambahkan buku. Error: ' . $db->error;
    }
  }
  $myBooks = array_filter($books, fn($b) => $b['seller_id'] == $user['id']);
  
  if (isset($_POST['remove_book'])) {
    $bookId = intval($_POST['remove_book']);
    $sellerId = intval($user['id']);
    $sql = "DELETE FROM books WHERE id = $bookId AND seller_id = $sellerId";
    if ($db->query($sql)) {
      $books = [];
      $result = $db->query("SELECT * FROM books ORDER BY id ASC");
      if ($result) {
          while ($row = $result->fetch_assoc()) {
              $books[] = $row;
          }
      }
      $message = 'Buku berhasil dihapus!';
    } else {
      $error = 'Gagal menghapus buku. Error: ' . $db->error;
    }
  }
  $myBooks = array_filter($books, fn($b) => $b['seller_id'] == $user['id']);
  
  if (isset($_POST['update_book'])) {
    $bookId = intval($_POST['book_id']);
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $category = $_POST['category'] ?? 'Novel';
    $newCategory = trim($_POST['new_category'] ?? '');
    
    if ($newCategory) {
        $checkStmt = $db->prepare("SELECT id FROM categories WHERE name = ?");
        $checkStmt->bind_param("s", $newCategory);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        if (!$checkResult->fetch_assoc()) {
            $insertCat = $db->prepare("INSERT INTO categories (name) VALUES (?)");
            $insertCat->bind_param("s", $newCategory);
            $insertCat->execute();
        }
        $category = $newCategory;
    }
    
    $price = intval($_POST['price'] ?? 0);
    $pages = intval($_POST['pages'] ?? 0);
    $publisher = trim($_POST['publisher'] ?? '');
    $year = intval($_POST['year'] ?? date('Y'));
    $description = trim($_POST['description'] ?? '');
    $stock = intval($_POST['stock'] ?? 0);
    
    $bookId = intval($_POST['book_id']);
    $sellerId = intval($user['id']);
    
    $titleEsc = $db->real_escape_string($title);
    $authorEsc = $db->real_escape_string($author);
    $catEsc = $db->real_escape_string($category);
    $descEsc = $db->real_escape_string($description);
    $pubEsc = $db->real_escape_string($publisher);
    
    $sql = "UPDATE books SET title='$titleEsc', author='$authorEsc', category='$catEsc', price=$price, description='$descEsc', pages=$pages, publisher='$pubEsc', year=$year, stock=$stock WHERE id=$bookId AND seller_id=$sellerId";
    
    if ($db->query($sql)) {
      $books = [];
      $result = $db->query("SELECT * FROM books ORDER BY id ASC");
      if ($result) {
          while ($row = $result->fetch_assoc()) {
              $books[] = $row;
          }
      }
      $message = 'Buku "' . htmlspecialchars($title) . '" berhasil diperbarui!';
    } else {
      $error = 'Gagal memperbarui buku. Silakan coba lagi.';
    }
  }
  $myBooks = array_filter($books, fn($b) => $b['seller_id'] == $user['id']);
  
  if (isset($_POST['update_order_ajax'])) {
    header('Content-Type: application/json');
    $orderId = intval($_POST['order_id'] ?? 0);
    $newStatus = $_POST['status'] ?? 'pending';
    $orderDescription = trim($_POST['order_description'] ?? '');
    
    $validStatuses = ['pending', 'processing', 'completed', 'cancelled'];
    if (in_array($newStatus, $validStatuses) && $orderId > 0) {
        $stmt = $db->prepare("UPDATE orders SET status = ?, description = ? WHERE id = ? AND book_id IN (SELECT id FROM books WHERE seller_id = ?)");
        $stmt->bind_param("ssii", $newStatus, $orderDescription, $orderId, $user['id']);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Status pesanan berhasil diperbarui!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal memperbarui status pesanan.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Data tidak valid.']);
    }
    exit;
  }
  
  if (isset($_POST['fetch_orders_ajax'])) {
    header('Content-Type: application/json');
    $searchOrder = trim($_POST['search'] ?? '');
    $filterStatus = $_POST['status'] ?? '';
    $filterBook = $_POST['book'] ?? '';
    
    $query = "SELECT o.*, b.title, b.author, b.category, u.name as buyer_name 
              FROM orders o 
              JOIN books b ON o.book_id = b.id 
              JOIN users u ON o.buyer_id = u.id 
              WHERE b.seller_id = {$user['id']}";
    $params = [];
    $types = "";
    
    if ($searchOrder) {
        $query .= " AND (u.name LIKE ? OR b.title LIKE ? OR o.id = ?)";
        $searchTerm = "%$searchOrder%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchOrder;
        $types .= "ssi";
    }
    
    if ($filterStatus) {
        $query .= " AND o.status = ?";
        $params[] = $filterStatus;
        $types .= "s";
    }
    
    if ($filterBook) {
        $query .= " AND b.id = ?";
        $params[] = $filterBook;
        $types .= "i";
    }
    
    $query .= " ORDER BY o.created_at DESC";
    
    $stmt = $db->prepare($query);
    if ($types) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $orders = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $orders[] = $row;
        }
    }
    
    echo json_encode(['success' => true, 'orders' => $orders, 'count' => count($orders)]);
    exit;
  }
  
  if (isset($_POST['add_category'])) {
    $newCatName = trim($_POST['category_name'] ?? '');
    if ($newCatName) {
        $checkStmt = $db->prepare("SELECT id FROM categories WHERE name = ?");
        $checkStmt->bind_param("s", $newCatName);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->fetch_assoc()) {
            $error = "Kategori '$newCatName' sudah ada.";
        } else {
            $stmt = $db->prepare("INSERT INTO categories (name) VALUES (?)");
            $stmt->bind_param("s", $newCatName);
            if ($stmt->execute()) {
                $message = "Kategori '$newCatName' berhasil ditambahkan!";
                $categories[] = $newCatName;
                sort($categories);
            } else {
                $error = 'Gagal menambahkan kategori.';
            }
        }
    }
  }
}

$myOrders = $orders;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Seller Dashboard — E-BookStore</title>
  <link rel="stylesheet" href="/ebookstore/assets/css/tailwind.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-[#0f0e0b] text-[#e8e0d0] font-['DM_Sans']">
<?php include '../includes/navbar.php'; ?>

<div class="pt-24 pb-20">
  <div class="container mx-auto px-6">

    <!-- Header -->
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between mb-10 gap-4">
      <div>
        <span class="text-[#c8a96e] text-xs tracking-[0.3em] uppercase">Dashboard Penjual</span>
        <h1 class="font-['Playfair_Display'] text-4xl font-bold mt-1">
          <?= htmlspecialchars($user['store_name'] ?? $user['name']) ?> 🏪
        </h1>
        <p class="text-[#a09880] mt-1">Selamat datang kembali, <?= htmlspecialchars($user['name']) ?></p>
      </div>
      <div class="flex gap-3">
        <a href="profile.php" class="px-5 py-2.5 rounded-xl text-sm font-semibold bg-white/5 hover:bg-white/10 transition-all">⚙️ Profil</a>
        <button onclick="toggleAddBook()" class="btn-primary px-5 py-2.5 rounded-xl text-sm font-semibold">+ Tambah Buku</button>
        <a href="logout.php" class="px-5 py-2.5 rounded-xl text-sm font-semibold bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-all">Keluar</a>
      </div>
    </div>

    <?php if($message): ?>
    <div class="success-alert p-4 rounded-xl mb-6 text-sm">✅ <?= $message ?></div>
    <?php endif; ?>
    <?php if($error): ?>
    <div class="error-alert p-4 rounded-xl mb-6 text-sm">⚠️ <?= $error ?></div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-5 mb-10">
      <div class="stat-card p-6 rounded-2xl">
        <div class="text-3xl mb-3">💰</div>
        <div class="font-['Playfair_Display'] text-2xl font-bold text-[#c8a96e]"><?= formatRupiah($totalRevenue) ?></div>
        <div class="text-[#a09880] text-sm mt-1">Pendapatan</div>
      </div>
      <div class="stat-card p-6 rounded-2xl">
        <div class="text-3xl mb-3">📚</div>
        <div class="font-['Playfair_Display'] text-2xl font-bold"><?= count($myBooks) ?></div>
        <div class="text-[#a09880] text-sm mt-1">Buku Saya</div>
      </div>
      <div class="stat-card p-6 rounded-2xl">
        <div class="text-3xl mb-3">🛒</div>
        <div class="font-['Playfair_Display'] text-2xl font-bold"><?= $totalSold ?></div>
        <div class="text-[#a09880] text-sm mt-1">Pesanan</div>
      </div>
      <div class="stat-card p-6 rounded-2xl">
        <div class="text-3xl mb-3">⏳</div>
        <div class="font-['Playfair_Display'] text-2xl font-bold text-yellow-400"><?= $pendingOrders ?></div>
        <div class="text-[#a09880] text-sm mt-1">Pending</div>
      </div>
      <div class="stat-card p-6 rounded-2xl">
        <div class="text-3xl mb-3">⭐</div>
        <div class="font-['Playfair_Display'] text-2xl font-bold"><?= $sellerAvgRating ?></div>
        <div class="text-[#a09880] text-sm mt-1">Rating Seller (<?= $sellerTotalRatings ?>)</div>
      </div>
      <div class="stat-card p-6 rounded-2xl">
        <div class="text-3xl mb-3">👥</div>
        <div class="font-['Playfair_Display'] text-2xl font-bold"><?= $sellerTotalRatings ?></div>
        <div class="text-[#a09880] text-sm mt-1">Total Review</div>
      </div>
    </div>

    <!-- Charts -->
    <div class="grid lg:grid-cols-2 gap-6 mb-10">
      <div class="dashboard-card p-6 rounded-2xl">
        <h3 class="font-['Playfair_Display'] text-xl font-bold mb-4">Pendapatan <em class="italic">12 Bulan</em></h3>
        <canvas id="revenueChart" height="200"></canvas>
      </div>
      <div class="dashboard-card p-6 rounded-2xl">
        <h3 class="font-['Playfair_Display'] text-xl font-bold mb-4">Buku per <em class="italic">Kategori</em></h3>
        <canvas id="categoryChart" height="200"></canvas>
      </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-8">
      <!-- My Books -->
      <div class="lg:col-span-2">
        <div class="dashboard-card p-6 rounded-2xl mb-6">
          <div class="flex items-center justify-between mb-6">
            <h2 class="font-['Playfair_Display'] text-2xl font-bold">Buku <em class="italic">Saya</em></h2>
            <button onclick="toggleAddBook()" class="text-[#c8a96e] text-sm hover:underline">+ Tambah Baru</button>
          </div>
          
          <div class="flex gap-3 mb-4">
            <div class="relative flex-1">
              <input type="text" id="bookSearch" placeholder="Cari buku..." class="form-input w-full pl-4 pr-8 py-2.5 rounded-xl text-sm outline-none" oninput="filterBooks()"/>
              <svg xmlns="http://www.w3.org/2000/svg" class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-[#a09880]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
            <select id="bookCategoryFilter" class="form-input px-3 py-2.5 rounded-xl text-sm outline-none" onchange="filterBooks()">
              <option value="">Semua Kategori</option>
              <?php foreach($categories as $cat): ?>
              <option value="<?= $cat ?>"><?= $cat ?></option>
              <?php endforeach; ?>
            </select>
            <select id="bookStatusFilter" class="form-input px-3 py-2.5 rounded-xl text-sm outline-none" onchange="filterBooks()">
              <option value="">Semua Status</option>
              <option value="active">Aktif</option>
              <option value="out_of_stock">Stok Habis</option>
            </select>
          </div>
          <div id="booksCount" class="text-xs text-[#a09880] mb-3"><?= count($myBooks) ?> buku</div>
          
          <?php if(empty($myBooks)): ?>
          <div class="text-center py-12 text-[#a09880]">
            <div class="text-4xl mb-3">📦</div>
            <p>Belum ada buku. Tambahkan buku pertama Anda!</p>
          </div>
          <?php else: ?>
          <div id="booksList" class="space-y-4">
            <?php foreach($myBooks as $book): ?>
            <div class="book-item flex items-center gap-4 p-4 rounded-xl bg-white/2 hover:bg-white/4 transition-all" data-title="<?= strtolower(htmlspecialchars($book['title'])) ?>" data-category="<?= htmlspecialchars($book['category']) ?>" data-stock="<?= $book['stock'] > 0 ? 'active' : 'out_of_stock' ?>">
              <div class="w-14 h-20 rounded-xl overflow-hidden shrink-0" style="background: <?= $book['cover_color'] ?>">
                <div class="w-full h-full flex items-end p-1.5">
                  <div class="text-white text-[8px] font-bold leading-tight line-clamp-3"><?= htmlspecialchars($book['title']) ?></div>
                </div>
              </div>
              <div class="flex-1 min-w-0">
                <div class="font-semibold mb-1 line-clamp-1"><?= htmlspecialchars($book['title']) ?></div>
                <div class="text-[#a09880] text-xs mb-2"><?= $book['category'] ?> · <?= $book['pages'] ?> hal · <?= $book['year'] ?></div>
                <div class="flex items-center gap-3">
                  <span class="text-[#c8a96e] font-bold text-sm"><?= formatRupiah($book['price']) ?></span>
                  <span class="text-[#a09880] text-xs">★ <?= $book['rating'] ?></span>
                  <span class="text-[#a09880] text-xs"><?= $book['sold'] ?> terjual</span>
                </div>
              </div>
              <div class="flex gap-2 shrink-0">
                <button onclick="editBook(<?= $book['id'] ?>)" class="w-8 h-8 rounded-lg bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 flex items-center justify-center text-xs transition-all">✏️</button>
                <form method="POST" class="inline">
                  <input type="hidden" name="remove_book" value="<?= $book['id'] ?>"/>
                  <button type="submit" class="w-8 h-8 rounded-lg bg-red-500/10 text-red-400 hover:bg-red-500/20 flex items-center justify-center text-xs transition-all">🗑️</button>
                </form>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Right Panel -->
      <div class="space-y-6">
        <!-- Recent Orders -->
        <div class="dashboard-card p-6 rounded-2xl">
          <div class="flex items-center justify-between mb-4">
            <h2 class="font-['Playfair_Display'] text-xl font-bold">Pesanan <em class="italic">Masuk</em></h2>
            <?php if($pendingOrders > 0): ?>
            <span class="bg-yellow-500/20 text-yellow-400 text-xs font-bold px-2.5 py-1 rounded-full"><?= $pendingOrders ?> Pending</span>
            <?php endif; ?>
          </div>
          
          <div class="mb-4">
            <div class="relative">
              <input type="text" id="orderSearchInput" value="" placeholder="Ketik untuk mencari..." class="form-input w-full pl-4 pr-8 py-2.5 rounded-xl text-sm outline-none"/>
              <svg xmlns="http://www.w3.org/2000/svg" class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-[#a09880] pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
            <div class="flex gap-2 mt-2">
              <select id="orderStatusSelect" class="form-input flex-1 px-3 py-2 rounded-xl text-xs outline-none">
                <option value="">Semua Status</option>
                <option value="pending">Pending</option>
                <option value="processing">Diproses</option>
                <option value="completed">Selesai</option>
                <option value="cancelled">Dibatalkan</option>
              </select>
              <select id="orderBookSelect" class="form-input flex-1 px-3 py-2 rounded-xl text-xs outline-none">
                <option value="">Semua Buku</option>
                <?php foreach($myBooks as $b): ?>
                <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          
          <div class="mb-3 flex items-center justify-between">
            <span id="ordersCount" class="text-xs text-[#a09880]"><?= count($myOrders) ?> pesanan</span>
            <a href="#" id="resetFilterLink" onclick="return false" style="display: none;" class="text-xs text-[#c8a96e] hover:underline">Reset Filter</a>
          </div>
          
          <div id="ordersList" class="space-y-3 max-h-[400px] overflow-y-auto pr-1">
            <?php if(empty($myOrders)): ?>
            <div class="text-center py-8">
              <div class="text-4xl mb-3">📦</div>
              <p class="text-[#a09880] text-sm">Tidak ada pesanan.</p>
            </div>
            <?php else: ?>
            <?php foreach($myOrders as $order): ?>
            <div class="flex items-start gap-3 pb-3 border-b border-white/5">
              <div class="w-8 h-8 rounded-full bg-emerald-500/20 flex items-center justify-center text-emerald-400 text-xs font-bold shrink-0">
                <?= strtoupper(substr($order['buyer_name'] ?? 'U', 0, 1)) ?>
              </div>
              <div class="flex-1 min-w-0">
                <div class="text-xs font-medium line-clamp-1"><?= htmlspecialchars($order['title'] ?? '') ?></div>
                <div class="text-[#a09880] text-xs"><?= htmlspecialchars($order['buyer_name'] ?? '') ?> · <?= formatRupiah($order['total']) ?></div>
                <?php if(!empty($order['description'] ?? '')): ?>
<div class="text-xs text-[#c8a96e] mt-1 line-clamp-1">📝 <?= htmlspecialchars($order['description'] ?? '') ?></div>
<?php endif; ?>
              </div>
              <div class="flex flex-col items-end gap-1">
                <span class="order-status status-<?= $order['status'] ?> px-2 py-0.5 rounded-full text-xs shrink-0">
                  <?php 
                    $statusLabels = [
                      'pending' => 'Pending',
                      'processing' => 'Diproses', 
                      'completed' => 'Selesai',
                      'cancelled' => 'Batal'
                    ];
                    echo $statusLabels[$order['status']] ?? $order['status'];
                  ?>
                </span>
                <button onclick="openOrderModal(<?= $order['id'] ?>, '<?= $order['status'] ?>', '<?= htmlspecialchars(addslashes($order['description'] ?? '')) ?>')" class="text-[10px] text-[#c8a96e] hover:underline">Ubah</button>
              </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

        <!-- Store Profile -->
        <div class="dashboard-card p-6 rounded-2xl">
          <h2 class="font-['Playfair_Display'] text-xl font-bold mb-5">Profil <em class="italic">Toko</em></h2>
          <div class="flex items-center gap-3 mb-4">
            <div class="w-12 h-12 rounded-full bg-gradient-to-br from-emerald-500/40 to-emerald-700/40 border border-emerald-500/30 flex items-center justify-center text-emerald-400 font-bold text-lg">
              <?= strtoupper(substr($user['name'], 0, 1)) ?>
            </div>
            <div>
              <div class="font-semibold"><?= htmlspecialchars($user['store_name'] ?? $user['name']) ?></div>
              <div class="text-[#a09880] text-xs"><?= $user['email'] ?></div>
            </div>
          </div>
          <p class="text-[#a09880] text-sm leading-relaxed"><?= htmlspecialchars($user['bio'] ?? 'Penjual buku di E-BookStore.') ?></p>
          <a href="profile.php" class="btn-secondary w-full py-2.5 rounded-xl text-sm font-semibold text-center mt-4 block">⚙️ Edit Profil</a>
        </div>

        <!-- Reviews from Buyers -->
        <div class="dashboard-card p-6 rounded-2xl">
          <div class="flex items-center justify-between mb-5">
            <h2 class="font-['Playfair_Display'] text-xl font-bold">Review <em class="italic">Pembeli</em></h2>
            <a href="profile.php?tab=reviews" class="text-[#c8a96e] text-xs hover:underline">Lihat Semua →</a>
          </div>
          <?php if(empty($sellerRatings)): ?>
          <p class="text-[#a09880] text-sm">Belum ada review dari pembeli.</p>
          <?php else: ?>
          <div class="space-y-3 max-h-[300px] overflow-y-auto">
            <?php foreach(array_slice($sellerRatings, 0, 5) as $rating): ?>
            <div class="p-3 bg-white/5 rounded-xl">
              <div class="flex items-center gap-2 mb-2">
                <div class="w-7 h-7 rounded-full bg-gradient-to-br from-[#c8a96e] to-[#a07840] flex items-center justify-center text-black text-xs font-bold">
                  <?= strtoupper(substr($rating['buyer_name'], 0, 1)) ?>
                </div>
                <div class="flex-1 min-w-0">
                  <div class="text-xs font-medium truncate"><?= htmlspecialchars($rating['buyer_name']) ?></div>
                  <div class="flex">
                    <?php for($i=1;$i<=5;$i++): ?>
                    <span class="text-<?= $i <= $rating['rating'] ? 'yellow' : '[#a09880]' ?>-400 text-[10px]">★</span>
                    <?php endfor; ?>
                  </div>
                </div>
                <span class="text-[#a09880] text-[10px]"><?= date('d/m/Y', strtotime($rating['created_at'])) ?></span>
              </div>
              <?php if($rating['comment']): ?>
              <p class="text-xs text-[#a09880] leading-relaxed line-clamp-2"><?= htmlspecialchars($rating['comment']) ?></p>
              <?php else: ?>
              <p class="text-xs text-[#a09880] italic">Tanpa komentar</p>
              <?php endif; ?>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>

        <!-- Category Management -->
        <div class="dashboard-card p-6 rounded-2xl">
          <h2 class="font-['Playfair_Display'] text-xl font-bold mb-5">Kategori <em class="italic">Buku</em></h2>
          <form method="POST" class="mb-4">
            <div class="flex gap-2">
              <input type="text" name="category_name" placeholder="Kategori baru..." class="form-input flex-1 px-3 py-2.5 rounded-xl text-sm outline-none"/>
              <button type="submit" name="add_category" class="btn-primary px-4 py-2.5 rounded-xl text-sm font-semibold">+</button>
            </div>
          </form>
          <div class="flex flex-wrap gap-2">
            <?php foreach($categories as $cat): ?>
            <span class="bg-white/5 border border-white/5 px-3 py-1.5 rounded-lg text-xs"><?= htmlspecialchars($cat) ?></span>
            <?php endforeach; ?>
          </div>
          <p class="text-[#a09880] text-xs mt-3">Atau pilih "Lainnya" saat menambah buku</p>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Add Book Modal -->
<div id="addBookModal" class="modal-overlay fixed inset-0 z-[200] hidden items-center justify-center">
  <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="toggleAddBook()"></div>
  <div class="relative modal-card w-full max-w-lg mx-6 p-8 rounded-3xl max-h-[90vh] overflow-y-auto">
    <h3 class="font-['Playfair_Display'] text-3xl font-bold mb-6">Tambah <em class="italic">Buku Baru</em></h3>
    <form method="POST">
      <div class="grid grid-cols-2 gap-4 mb-4">
        <div class="col-span-2">
          <label class="form-label">Judul Buku</label>
          <input type="text" name="title" required class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5" placeholder="Judul buku..."/>
        </div>
        <div>
          <label class="form-label">Penulis</label>
          <input type="text" name="author" required class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5" placeholder="Nama penulis"/>
        </div>
        <div>
          <label class="form-label">Kategori</label>
          <select name="category" id="categorySelect" onchange="toggleNewCategory()" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5">
            <option value="">-- Pilih Kategori --</option>
            <?php foreach($categories as $cat): ?>
            <option value="<?= $cat ?>"><?= $cat ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-span-2" id="newCategoryWrapper" style="display: none;">
          <label class="form-label">Kategori Baru</label>
          <input type="text" name="new_category" id="newCategoryInput" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5" placeholder="Masukkan nama kategori baru..."/>
          <p class="text-xs text-[#a09880] mt-1">Kategori baru akan ditambahkan ke sistem</p>
        </div>
        <div>
          <label class="form-label">Harga (Rp)</label>
          <input type="number" name="price" required class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5" placeholder="75000"/>
        </div>
        <div>
          <label class="form-label">Jumlah Halaman</label>
          <input type="number" name="pages" required class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5" placeholder="200"/>
        </div>
        <div>
          <label class="form-label">Penerbit</label>
          <input type="text" name="publisher" required class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5" placeholder="Nama penerbit"/>
        </div>
        <div>
          <label class="form-label">Tahun Terbit</label>
          <input type="number" name="year" required class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5" placeholder="2024" value="2024"/>
        </div>
        <div class="col-span-2">
          <label class="form-label">Deskripsi</label>
          <textarea name="description" rows="3" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5 resize-none" placeholder="Deskripsi singkat buku..."></textarea>
        </div>
        <div>
          <label class="form-label">Stok</label>
          <input type="number" name="stock" required class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5" placeholder="50" value="50"/>
        </div>
      </div>
      <div class="flex gap-3">
        <button type="submit" name="add_book" class="btn-primary flex-1 py-3.5 rounded-xl font-semibold text-sm">Tambah Buku</button>
        <button type="button" onclick="toggleAddBook()" class="btn-secondary px-6 py-3.5 rounded-xl font-semibold text-sm">Batal</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Book Modal -->
<div id="editBookModal" class="modal-overlay fixed inset-0 z-[200] hidden items-center justify-center">
  <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="closeEditBookModal()"></div>
  <div class="relative modal-card w-full max-w-lg mx-6 p-8 rounded-3xl max-h-[90vh] overflow-y-auto">
    <h3 class="font-['Playfair_Display'] text-3xl font-bold mb-6">Edit <em class="italic">Buku</em></h3>
    <form method="POST" id="editBookForm">
      <input type="hidden" name="book_id" id="editBookId"/>
      <div class="grid grid-cols-2 gap-4 mb-4">
        <div class="col-span-2">
          <label class="form-label">Judul Buku</label>
          <input type="text" name="title" id="editTitle" required class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5" placeholder="Judul buku..."/>
        </div>
        <div>
          <label class="form-label">Penulis</label>
          <input type="text" name="author" id="editAuthor" required class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5" placeholder="Nama penulis"/>
        </div>
        <div>
          <label class="form-label">Kategori</label>
          <select name="category" id="editCategorySelect" onchange="toggleEditNewCategory()" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5">
            <option value="">-- Pilih Kategori --</option>
            <?php foreach($categories as $cat): ?>
            <option value="<?= $cat ?>"><?= $cat ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-span-2" id="editNewCategoryWrapper" style="display: none;">
          <label class="form-label">Kategori Baru</label>
          <input type="text" name="new_category" id="editNewCategoryInput" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5" placeholder="Masukkan nama kategori baru..."/>
        </div>
        <div>
          <label class="form-label">Harga (Rp)</label>
          <input type="number" name="price" id="editPrice" required class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5" placeholder="75000"/>
        </div>
        <div>
          <label class="form-label">Jumlah Halaman</label>
          <input type="number" name="pages" id="editPages" required class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5" placeholder="200"/>
        </div>
        <div>
          <label class="form-label">Penerbit</label>
          <input type="text" name="publisher" id="editPublisher" required class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5" placeholder="Nama penerbit"/>
        </div>
        <div>
          <label class="form-label">Tahun Terbit</label>
          <input type="number" name="year" id="editYear" required class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5" placeholder="2024"/>
        </div>
        <div class="col-span-2">
          <label class="form-label">Deskripsi</label>
          <textarea name="description" id="editDescription" rows="3" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5 resize-none" placeholder="Deskripsi singkat buku..."></textarea>
        </div>
        <div>
          <label class="form-label">Stok</label>
          <input type="number" name="stock" id="editStock" required class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5" placeholder="50"/>
        </div>
      </div>
      <div class="flex gap-3">
        <button type="submit" name="update_book" class="btn-primary flex-1 py-3.5 rounded-xl font-semibold text-sm">Simpan Perubahan</button>
        <button type="button" onclick="closeEditBookModal()" class="btn-secondary px-6 py-3.5 rounded-xl font-semibold text-sm">Batal</button>
      </div>
    </form>
  </div>
</div>

<!-- Update Order Modal -->
<div id="updateOrderModal" class="modal-overlay fixed inset-0 z-[200] hidden items-center justify-center">
  <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="closeOrderModal()"></div>
  <div class="relative modal-card w-full max-w-md mx-6 p-8 rounded-3xl">
    <h3 class="font-['Playfair_Display'] text-2xl font-bold mb-6">Ubah Status <em class="italic">Pesanan</em></h3>
    <form id="updateOrderForm">
      <input type="hidden" name="order_id" id="orderId"/>
      <div class="mb-4">
        <label class="form-label">Status Pesanan</label>
        <select name="status" id="orderStatus" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5">
          <option value="pending">Pending</option>
          <option value="processing">Sedang Diproses</option>
          <option value="completed">Selesai</option>
          <option value="cancelled">Dibatalkan</option>
        </select>
      </div>
      <div class="mb-6">
        <label class="form-label">Deskripsi / Catatan</label>
        <textarea name="order_description" id="orderDescription" rows="4" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none mt-1.5 resize-none" placeholder="Tambahkan deskripsi atau catatan untuk pesanan ini..."></textarea>
      </div>
      <div class="flex gap-3">
        <button type="submit" class="btn-primary flex-1 py-3.5 rounded-xl font-semibold text-sm">Simpan Perubahan</button>
        <button type="button" onclick="closeOrderModal()" class="btn-secondary px-6 py-3.5 rounded-xl font-semibold text-sm">Batal</button>
      </div>
    </form>
  </div>
</div>

<script>
const revenueData = <?= json_encode(array_map('floatval', $monthlyOrders)) ?>;
const revenueLabels = <?= json_encode($revenueByMonth) ?>;
const categoryData = <?= json_encode(array_map(fn($c) => intval($c['total_books']), $categoryStats)) ?>;
const categoryLabels = <?= json_encode(array_map(fn($c) => $c['category'], $categoryStats)) ?>;
const categoryColors = ['#c8a96e', '#e94560', '#10b981', '#3b82f6', '#7c3aed', '#f59e0b', '#ec4899', '#06b6d4'];

new Chart(document.getElementById('revenueChart'), {
  type: 'line',
  data: {
    labels: revenueLabels,
    datasets: [{
      label: 'Pendapatan',
      data: revenueData,
      borderColor: '#c8a96e',
      backgroundColor: 'rgba(200, 169, 110, 0.1)',
      fill: true,
      tension: 0.4,
      pointBackgroundColor: '#c8a96e',
      pointBorderColor: '#c8a96e'
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      x: { ticks: { color: '#a09880' }, grid: { color: 'rgba(255,255,255,0.05)' } },
      y: { ticks: { color: '#a09880', callback: v => 'Rp ' + (v/1000).toFixed(0) + 'k' }, grid: { color: 'rgba(255,255,255,0.05)' } }
    }
  }
});

new Chart(document.getElementById('categoryChart'), {
  type: 'doughnut',
  data: {
    labels: categoryLabels.length ? categoryLabels : ['Tidak ada data'],
    datasets: [{
      data: categoryData.length ? categoryData : [1],
      backgroundColor: categoryLabels.length ? categoryColors : ['#a09880'],
      borderWidth: 0
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { position: 'right', labels: { color: '#a09880', padding: 15 } } }
  }
});

let searchTimeout = null;

function toggleAddBook() {
  const modal = document.getElementById('addBookModal');
  modal.classList.toggle('hidden');
  modal.classList.toggle('flex');
  if (!modal.classList.contains('hidden')) {
    document.getElementById('categorySelect').value = '';
    document.getElementById('newCategoryWrapper').style.display = 'none';
    document.getElementById('newCategoryInput').value = '';
  }
}

function toggleNewCategory() {
  const select = document.getElementById('categorySelect');
  const wrapper = document.getElementById('newCategoryWrapper');
  if (select.value === '') {
    wrapper.style.display = 'block';
    document.getElementById('newCategoryInput').required = true;
  } else {
    wrapper.style.display = 'none';
    document.getElementById('newCategoryInput').required = false;
  }
}

function getStatusLabel(status) {
  const labels = {
    'pending': 'Pending',
    'processing': 'Diproses',
    'completed': 'Selesai',
    'cancelled': 'Batal'
  };
  return labels[status] || status;
}

function getStatusClass(status) {
  const classes = {
    'pending': 'bg-yellow-500/20 text-yellow-400',
    'processing': 'bg-blue-500/20 text-blue-400',
    'completed': 'bg-green-500/20 text-green-400',
    'cancelled': 'bg-red-500/20 text-red-400'
  };
  return classes[status] || 'bg-white/10 text-white';
}

function renderOrders(orders) {
  const container = document.getElementById('ordersList');
  const countEl = document.getElementById('ordersCount');
  const resetLink = document.getElementById('resetFilterLink');
  
  if (countEl) {
    countEl.textContent = orders.length + ' hasil';
  }
  
  if (resetLink) {
    const hasFilter = document.getElementById('orderSearchInput').value || 
                      document.getElementById('orderStatusSelect').value || 
                      document.getElementById('orderBookSelect').value;
    resetLink.style.display = hasFilter ? 'block' : 'none';
  }
  
  if (orders.length === 0) {
    container.innerHTML = `
      <div class="text-center py-8">
        <div class="text-4xl mb-3">📦</div>
        <p class="text-[#a09880] text-sm">Tidak ada pesanan.</p>
      </div>
    `;
    return;
  }
  
  container.innerHTML = orders.map(order => `
    <div class="flex items-start gap-3 pb-3 border-b border-white/5">
      <div class="w-8 h-8 rounded-full bg-emerald-500/20 flex items-center justify-center text-emerald-400 text-xs font-bold shrink-0">
        ${(order.buyer_name || 'U').charAt(0).toUpperCase()}
      </div>
      <div class="flex-1 min-w-0">
        <div class="text-xs font-medium line-clamp-1">${escapeHtml(order.title || '')}</div>
        <div class="text-[#a09880] text-xs">${escapeHtml(order.buyer_name || '')} · ${formatRupiahJS(order.total)}</div>
        ${order.description ? `<div class="text-xs text-[#c8a96e] mt-1 line-clamp-1">📝 ${escapeHtml(order.description)}</div>` : ''}
      </div>
      <div class="flex flex-col items-end gap-1">
        <span class="px-2 py-0.5 rounded-full text-xs shrink-0 ${getStatusClass(order.status)}">
          ${getStatusLabel(order.status)}
        </span>
        <button onclick="openOrderModal(${order.id}, '${order.status}', '${escapeHtml(order.description || '').replace(/'/g, "\\'")}')" 
                class="text-[10px] text-[#c8a96e] hover:underline">Ubah</button>
      </div>
    </div>
  `).join('');
}

function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = text || '';
  return div.innerHTML;
}

function formatRupiahJS(amount) {
  return 'Rp ' + Number(amount).toLocaleString('id-ID').replace(',', '.');
}

function fetchOrders() {
  const search = document.getElementById('orderSearchInput').value;
  const status = document.getElementById('orderStatusSelect').value;
  const book = document.getElementById('orderBookSelect').value;
  
  const formData = new FormData();
  formData.append('fetch_orders_ajax', '1');
  formData.append('search', search);
  formData.append('status', status);
  formData.append('book', book);
  
  fetch(window.location.pathname.split('/').pop(), {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      renderOrders(data.orders);
    }
  })
  .catch(err => console.error('Error fetching orders:', err));
}

function submitOrderFilter() {
  fetchOrders();
}

function openOrderModal(orderId, status, description) {
  document.getElementById('orderId').value = orderId;
  document.getElementById('orderStatus').value = status;
  document.getElementById('orderDescription').value = description || '';
  document.getElementById('updateOrderModal').classList.remove('hidden');
  document.getElementById('updateOrderModal').classList.add('flex');
}

function closeOrderModal() {
  document.getElementById('updateOrderModal').classList.add('hidden');
  document.getElementById('updateOrderModal').classList.remove('flex');
}

document.getElementById('updateOrderForm').addEventListener('submit', function(e) {
  e.preventDefault();
  
  const formData = new FormData(this);
  formData.append('update_order_ajax', '1');
  
  const submitBtn = this.querySelector('button[type="submit"]');
  const originalText = submitBtn.textContent;
  submitBtn.disabled = true;
  submitBtn.textContent = 'Menyimpan...';
  
  fetch(window.location.pathname.split('/').pop(), {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      closeOrderModal();
      fetchOrders();
      showToast(data.message, 'success');
    } else {
      showToast(data.message, 'error');
    }
  })
  .catch(err => {
    console.error('Error:', err);
    showToast('Terjadi kesalahan. Silakan coba lagi.', 'error');
  })
  .finally(() => {
    submitBtn.disabled = false;
    submitBtn.textContent = originalText;
  });
});

function showToast(message, type) {
  const toast = document.createElement('div');
  toast.className = `fixed bottom-4 right-4 px-6 py-3 rounded-xl text-sm font-semibold z-[300] ${type === 'success' ? 'bg-green-500/90 text-white' : 'bg-red-500/90 text-white'}`;
  toast.textContent = type === 'success' ? '✅ ' + message : '⚠️ ' + message;
  document.body.appendChild(toast);
  setTimeout(() => toast.remove(), 3000);
}

document.getElementById('orderSearchInput').addEventListener('input', function() {
  clearTimeout(searchTimeout);
  searchTimeout = setTimeout(fetchOrders, 400);
});

document.getElementById('orderSearchInput').addEventListener('keypress', function(e) {
  if (e.key === 'Enter') {
    e.preventDefault();
    clearTimeout(searchTimeout);
    fetchOrders();
  }
});

document.getElementById('orderStatusSelect').addEventListener('change', fetchOrders);
document.getElementById('orderBookSelect').addEventListener('change', fetchOrders);

document.getElementById('resetFilterLink').addEventListener('click', function(e) {
  e.preventDefault();
  document.getElementById('orderSearchInput').value = '';
  document.getElementById('orderStatusSelect').value = '';
  document.getElementById('orderBookSelect').value = '';
  fetchOrders();
});

function editBook(id) {
  fetch('../api/books.php?id=' + id)
    .then(res => res.json())
    .then(response => {
      if (response.status === 'success' && response.data) {
        const book = response.data;
        document.getElementById('editBookId').value = book.id;
        document.getElementById('editTitle').value = book.title || '';
        document.getElementById('editAuthor').value = book.author || '';
        document.getElementById('editCategorySelect').value = book.category || '';
        document.getElementById('editPrice').value = book.price || '';
        document.getElementById('editPages').value = book.pages || '';
        document.getElementById('editPublisher').value = book.publisher || '';
        document.getElementById('editYear').value = book.year || '';
        document.getElementById('editDescription').value = book.description || '';
        document.getElementById('editStock').value = book.stock || '';
        
        document.getElementById('editNewCategoryWrapper').style.display = 'none';
        document.getElementById('editBookModal').classList.remove('hidden');
        document.getElementById('editBookModal').classList.add('flex');
      } else {
        alert('Buku tidak ditemukan');
      }
    })
    .catch(err => {
      console.error(err);
      alert('Gagal memuat data buku');
    });
}

function closeEditBookModal() {
  document.getElementById('editBookModal').classList.add('hidden');
  document.getElementById('editBookModal').classList.remove('flex');
}

function toggleEditNewCategory() {
  const select = document.getElementById('editCategorySelect');
  const wrapper = document.getElementById('editNewCategoryWrapper');
  if (select.value === '') {
    wrapper.style.display = 'block';
  } else {
    wrapper.style.display = 'none';
  }
}

function filterBooks() {
  const search = document.getElementById('bookSearch').value.toLowerCase();
  const category = document.getElementById('bookCategoryFilter').value;
  const status = document.getElementById('bookStatusFilter').value;
  const items = document.querySelectorAll('.book-item');
  let visible = 0;
  
  items.forEach(item => {
    const title = item.dataset.title;
    const itemCategory = item.dataset.category;
    const itemStatus = item.dataset.stock;
    
    const matchSearch = !search || title.includes(search);
    const matchCategory = !category || itemCategory === category;
    const matchStatus = !status || itemStatus === status;
    
    if (matchSearch && matchCategory && matchStatus) {
      item.style.display = 'flex';
      visible++;
    } else {
      item.style.display = 'none';
    }
  });
  
  document.getElementById('booksCount').textContent = visible + ' buku';
}
</script>
<script src="../assets/js/main.js"></script>
<?php include '../includes/footer.php'; ?>
</body>
</html>
