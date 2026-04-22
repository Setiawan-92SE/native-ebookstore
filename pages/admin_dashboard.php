<?php
session_start();
require_once '../database/config.php';
require_once '../includes/functions.php';
requireRole('admin', 'login.php');

$user = getUser();

// AJAX Handlers
if (isset($_POST['ajax_admin'])) {
    header('Content-Type: application/json');
    $type = $_POST['type'] ?? '';
    
    if ($type === 'users') {
        $search = trim($_POST['search'] ?? '');
        $role = $_POST['role'] ?? '';
        
        $query = "SELECT * FROM users WHERE 1=1";
        $params = [];
        $types = "";
        
        if ($search) {
            $query .= " AND (name LIKE ? OR email LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= "ss";
        }
        if ($role) {
            $query .= " AND role = ?";
            $params[] = $role;
            $types .= "s";
        }
        $query .= " ORDER BY id ASC";
        
        $stmt = $db->prepare($query);
        if ($types) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        $users = [];
        while ($row = $result->fetch_assoc()) $users[] = $row;
        echo json_encode(['success' => true, 'users' => $users, 'count' => count($users)]);
        exit;
    }
    
    if ($type === 'books') {
        $search = trim($_POST['search'] ?? '');
        $category = $_POST['category'] ?? '';
        
        $query = "SELECT * FROM books WHERE 1=1";
        $params = [];
        $types = "";
        
        if ($search) {
            $query .= " AND (title LIKE ? OR author LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= "ss";
        }
        if ($category) {
            $query .= " AND category = ?";
            $params[] = $category;
            $types .= "s";
        }
        $query .= " ORDER BY id DESC";
        
        $stmt = $db->prepare($query);
        if ($types) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        $books = [];
        while ($row = $result->fetch_assoc()) $books[] = $row;
        echo json_encode(['success' => true, 'books' => $books, 'count' => count($books)]);
        exit;
    }
    
    if ($type === 'orders') {
        $result = $db->query("SELECT o.*, b.title, b.author, u.name as buyer_name 
                               FROM orders o 
                               JOIN books b ON o.book_id = b.id 
                               JOIN users u ON o.buyer_id = u.id 
                               ORDER BY o.created_at DESC LIMIT 10");
        $orders = [];
        while ($row = $result->fetch_assoc()) $orders[] = $row;
        echo json_encode(['success' => true, 'orders' => $orders]);
        exit;
    }
    
    if ($type === 'stats') {
        $totalUsers = $db->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
        $totalBooks = $db->query("SELECT COUNT(*) as c FROM books")->fetch_assoc()['c'];
        $totalOrders = $db->query("SELECT COUNT(*) as c FROM orders")->fetch_assoc()['c'];
        $totalRevenue = $db->query("SELECT COALESCE(SUM(total), 0) as t FROM orders")->fetch_assoc()['t'];
        echo json_encode([
            'success' => true,
            'stats' => [
                'users' => $totalUsers,
                'books' => $totalBooks,
                'orders' => $totalOrders,
                'revenue' => $totalRevenue
            ]
        ]);
        exit;
    }
    
    if ($type === 'add_category') {
        $name = trim($_POST['name'] ?? '');
        $check = $db->prepare("SELECT id FROM categories WHERE name = ?");
        $check->bind_param("s", $name);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            echo json_encode(['success' => false, 'message' => "Kategori '$name' sudah ada."]);
        } else {
            $stmt = $db->prepare("INSERT INTO categories (name) VALUES (?)");
            $stmt->bind_param("s", $name);
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => "Kategori '$name' berhasil ditambahkan!"]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Gagal menambahkan kategori.']);
            }
        }
        exit;
    }
    
    if ($type === 'remove_category') {
        $name = $_POST['name'] ?? '';
        $stmt = $db->prepare("DELETE FROM categories WHERE name = ?");
        $stmt->bind_param("s", $name);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => "Kategori '$name' berhasil dihapus!"]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menghapus kategori.']);
        }
        exit;
    }
    
    if ($type === 'remove_book') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM books WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Buku berhasil dihapus!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menghapus buku.']);
        }
        exit;
    }

    if ($type === 'add_book') {
        $title = trim($_POST['title'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $category = trim($_POST['category'] ?? '');
        
        if (!$title || !$author || !$price || !$category) {
            echo json_encode(['success' => false, 'message' => 'Mohon isi semua field yang wajib.']);
            exit;
        }
        
        $cover_colors = ['#2d3436', '#636e72', '#b2bec3', '#dfe6e9', '#74b9ff', '#0984e3', '#a29bfe', '#6c5ce7', '#fd79a8', '#e84393', '#fab1a0', '#e17055'];
        $cover_color = $cover_colors[array_rand($cover_colors)];
        $is_new = 1;
        
        $stmt = $db->prepare("INSERT INTO books (title, author, description, price, category, cover_color, is_new, rating, sold, seller_id) VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0, ?)");
        $stmt->bind_param("ssdssiiii", $title, $author, $description, $price, $category, $cover_color, $is_new, $user['id']);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Buku berhasil ditambahkan!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menambahkan buku.']);
        }
        exit;
    }

    if ($type === 'edit_book') {
        $id = intval($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $category = trim($_POST['category'] ?? '');
        
        if (!$title || !$author || !$price || !$category) {
            echo json_encode(['success' => false, 'message' => 'Mohon isi semua field yang wajib.']);
            exit;
        }
        
        $stmt = $db->prepare("UPDATE books SET title = ?, author = ?, description = ?, price = ?, category = ? WHERE id = ?");
        $stmt->bind_param("sssdsi", $title, $author, $description, $price, $category, $id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Buku berhasil diperbarui!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal memperbarui buku.']);
        }
        exit;
    }

    if ($type === 'get_book') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $db->prepare("SELECT * FROM books WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $book = $result->fetch_assoc();
        if ($book) {
            echo json_encode(['success' => true, 'book' => $book]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Buku tidak ditemukan.']);
        }
        exit;
    }
    
    echo json_encode(['success' => false, 'message' => 'Unknown action']);
    exit;
}

$users = [];
$result = $db->query("SELECT * FROM users");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}

$books = [];
$result = $db->query("SELECT * FROM books");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $books[] = $row;
    }
}

$orders = [];
$result = $db->query("SELECT * FROM orders");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
}

$categories = [];
$tableExists = $db->query("SHOW TABLES LIKE 'categories'")->num_rows > 0;
if ($tableExists) {
    $result = $db->query("SELECT * FROM categories ORDER BY name ASC");
    if ($result) {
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

$totalRevenue = array_sum(array_column($orders, 'total'));
$totalBooks = count($books);
$totalUsers = count($users);
$totalOrders = count($orders);
$sellers = array_filter($users, fn($u) => $u['role'] === 'seller');
$buyers = array_filter($users, fn($u) => $u['role'] === 'buyer');

$adminRevenueByMonth = [];
$adminMonthlyOrders = [];
for ($i = 11; $i >= 0; $i--) {
    $adminRevenueByMonth[] = date('M', strtotime("-{$i} months"));
    $adminMonthlyOrders[] = 0;
}
foreach ($orders as $order) {
    $idx = array_search(date('M', strtotime($order['created_at'])), $adminRevenueByMonth);
    if ($idx !== false) {
        $adminMonthlyOrders[$idx] += floatval($order['total']);
    }
}

$adminCategoryStats = [];
$catResult = $db->query("SELECT category, COUNT(*) as total_books FROM books GROUP BY category ORDER BY total_books DESC");
if ($catResult) {
    while ($row = $catResult->fetch_assoc()) {
        $adminCategoryStats[] = $row;
    }
}

$statusCounts = ['pending' => 0, 'processing' => 0, 'completed' => 0, 'cancelled' => 0];
foreach ($orders as $order) {
    $status = $order['status'];
    if (isset($statusCounts[$status])) $statusCounts[$status]++;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Dashboard — E-BookStore</title>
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
        <span class="text-[#c8a96e] text-xs tracking-[0.3em] uppercase">Panel Kontrol</span>
        <h1 class="font-['Playfair_Display'] text-4xl font-bold mt-1">Admin <em class="italic">Dashboard</em></h1>
        <p class="text-[#a09880] mt-1">Selamat datang, <?= htmlspecialchars($user['name']) ?> 👑</p>
      </div>
      <div class="flex gap-3">
        <a href="profile.php" class="px-5 py-2.5 rounded-xl text-sm font-semibold bg-white/5 hover:bg-white/10 transition-all">⚙️ Profil</a>
        <a href="catalog.php" class="btn-secondary px-5 py-2.5 rounded-xl text-sm font-semibold">Lihat Toko</a>
        <a href="logout.php" class="px-5 py-2.5 rounded-xl text-sm font-semibold bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-all">Keluar</a>
      </div>
    </div>

    <div id="toastContainer"></div>

    <!-- Stats Cards -->
    <div id="statsGrid" class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-10">
      <div class="stat-card p-6 rounded-2xl">
        <div class="text-3xl mb-3">💰</div>
        <div class="font-['Playfair_Display'] text-3xl font-bold text-[#c8a96e] mb-1"><?= formatRupiah($totalRevenue) ?></div>
        <div class="text-[#a09880] text-sm">Total Pendapatan</div>
      </div>
      <div class="stat-card p-6 rounded-2xl">
        <div class="text-3xl mb-3">📚</div>
        <div class="font-['Playfair_Display'] text-3xl font-bold mb-1"><?= $totalBooks ?></div>
        <div class="text-[#a09880] text-sm">Total Buku</div>
      </div>
      <div class="stat-card p-6 rounded-2xl">
        <div class="text-3xl mb-3">👥</div>
        <div class="font-['Playfair_Display'] text-3xl font-bold mb-1"><?= $totalUsers ?></div>
        <div class="text-[#a09880] text-sm">Total Pengguna</div>
      </div>
      <div class="stat-card p-6 rounded-2xl">
        <div class="text-3xl mb-3">🛒</div>
        <div class="font-['Playfair_Display'] text-3xl font-bold mb-1"><?= $totalOrders ?></div>
        <div class="text-[#a09880] text-sm">Total Pesanan</div>
      </div>
    </div>

    <!-- Charts -->
    <div class="grid lg:grid-cols-3 gap-6 mb-10">
      <div class="dashboard-card p-6 rounded-2xl">
        <h3 class="font-['Playfair_Display'] text-xl font-bold mb-4">Pendapatan <em class="italic">12 Bulan</em></h3>
        <canvas id="revenueChart" height="220"></canvas>
      </div>
      <div class="dashboard-card p-6 rounded-2xl">
        <h3 class="font-['Playfair_Display'] text-xl font-bold mb-4">Buku per <em class="italic">Kategori</em></h3>
        <canvas id="categoryChart" height="220"></canvas>
      </div>
      <div class="dashboard-card p-6 rounded-2xl">
        <h3 class="font-['Playfair_Display'] text-xl font-bold mb-4">Status <em class="italic">Pesanan</em></h3>
        <canvas id="orderStatusChart" height="220"></canvas>
      </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-8">
      <!-- All Users -->
      <div class="lg:col-span-2">
        <div class="dashboard-card p-6 rounded-2xl mb-6">
          <div class="flex items-center justify-between mb-6">
            <h2 class="font-['Playfair_Display'] text-2xl font-bold">Manajemen <em class="italic">Pengguna</em></h2>
            <span id="usersCount" class="text-[#a09880] text-sm"><?= count($users) ?> total</span>
          </div>
          <div class="mb-4 flex gap-3">
            <input type="text" id="userSearch" placeholder="Cari pengguna..." class="form-input flex-1 px-4 py-2.5 rounded-xl text-sm outline-none"/>
            <select id="userRoleFilter" class="form-input px-4 py-2.5 rounded-xl text-sm outline-none">
              <option value="">Semua Role</option>
              <option value="admin">Admin</option>
              <option value="seller">Seller</option>
              <option value="buyer">Buyer</option>
            </select>
          </div>
          <div class="overflow-x-auto max-h-[300px] overflow-y-auto">
            <table class="w-full text-sm">
              <thead>
                <tr class="border-b border-white/5">
                  <th class="text-left py-3 text-[#a09880] font-medium text-xs uppercase tracking-wide">Nama</th>
                  <th class="text-left py-3 text-[#a09880] font-medium text-xs uppercase tracking-wide">Email</th>
                  <th class="text-left py-3 text-[#a09880] font-medium text-xs uppercase tracking-wide">Role</th>
                </tr>
              </thead>
              <tbody id="usersTableBody">
                <?php foreach($users as $u): ?>
                <tr class="border-b border-white/5 hover:bg-white/2 transition-colors">
                  <td class="py-3 font-medium"><?= htmlspecialchars($u['name']) ?></td>
                  <td class="py-3 text-[#a09880]"><?= htmlspecialchars($u['email']) ?></td>
                  <td class="py-3">
                    <span class="role-pill role-<?= $u['role'] ?> px-2.5 py-1 rounded-full text-xs font-semibold">
                      <?= ucfirst($u['role']) ?>
                    </span>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- All Books -->
        <div class="dashboard-card p-6 rounded-2xl mb-6">
          <div class="flex items-center justify-between mb-6">
            <h2 class="font-['Playfair_Display'] text-2xl font-bold">Manajemen <em class="italic">Buku</em></h2>
            <button onclick="openBookModal()" class="btn-primary px-4 py-2 rounded-xl text-sm font-semibold">+ Tambah Buku</button>
          </div>
          <div class="mb-4 flex gap-3">
            <input type="text" id="bookSearch" placeholder="Cari buku..." class="form-input flex-1 px-4 py-2.5 rounded-xl text-sm outline-none"/>
          </div>
          <div id="booksList" class="space-y-3 max-h-[400px] overflow-y-auto">
            <?php foreach(array_slice($books, 0, 6) as $book): ?>
            <div class="flex items-center gap-4 book-item" data-id="<?= $book['id'] ?>">
              <div class="w-10 h-14 rounded-lg shrink-0" style="background: <?= $book['cover_color'] ?>"></div>
              <div class="flex-1 min-w-0">
                <div class="font-medium text-sm line-clamp-1"><?= htmlspecialchars($book['title']) ?></div>
                <div class="text-[#a09880] text-xs"><?= $book['author'] ?> · <?= $book['category'] ?></div>
              </div>
              <div class="text-right">
                <div class="text-[#c8a96e] text-sm font-bold"><?= formatRupiah($book['price']) ?></div>
                <div class="text-[#a09880] text-xs"><?= $book['sold'] ?> terjual</div>
              </div>
              <div class="flex gap-1">
                <button onclick="editBook(<?= $book['id'] ?>)" class="w-7 h-7 rounded-full bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 flex items-center justify-center text-xs transition-all">✎</button>
                <button onclick="removeBook(<?= $book['id'] ?>, '<?= htmlspecialchars(addslashes($book['title'])) ?>')" class="w-7 h-7 rounded-full bg-red-500/10 text-red-400 hover:bg-red-500/20 flex items-center justify-center text-xs transition-all">✕</button>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Category Management -->
        <div class="dashboard-card p-6 rounded-2xl">
          <div class="flex items-center justify-between mb-6">
            <h2 class="font-['Playfair_Display'] text-2xl font-bold">Manajemen <em class="italic">Kategori</em></h2>
            <span id="categoriesCount" class="text-[#a09880] text-sm"><?= count($categories) ?> total</span>
          </div>
          <div class="mb-8">
            <div class="flex gap-3">
              <input type="text" id="newCategoryInput" placeholder="Tambah kategori baru..." class="form-input flex-1 px-4 py-3 rounded-xl text-sm outline-none"/>
              <button onclick="addCategory()" class="btn-primary px-6 py-3 rounded-xl text-sm font-semibold">Tambah</button>
            </div>
          </div>
          <div id="categoriesList" class="flex flex-wrap gap-2">
            <?php foreach($categories as $cat): ?>
            <div class="flex items-center gap-2 bg-white/5 border border-white/5 px-3 py-1.5 rounded-lg text-sm">
              <span><?= htmlspecialchars($cat) ?></span>
              <button onclick="removeCategory('<?= htmlspecialchars(addslashes($cat)) ?>')" class="text-[#a09880] hover:text-red-400 transition-colors">✕</button>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Right Panel -->
      <div class="space-y-6">
        <!-- Recent Orders -->
        <div class="dashboard-card p-6 rounded-2xl">
          <h2 class="font-['Playfair_Display'] text-xl font-bold mb-5">Pesanan <em class="italic">Terbaru</em></h2>
          <div id="ordersList" class="space-y-3 max-h-[300px] overflow-y-auto">
            <?php foreach(array_slice($orders, 0, 5) as $order):
              $book = getBookById($order['book_id'], $books);
              $buyer = getUserById($order['buyer_id'], $users);
            ?>
            <div class="flex items-start gap-3 pb-3 border-b border-white/5">
              <div class="w-8 h-8 rounded-full bg-gradient-to-br from-[#c8a96e] to-[#a07840] flex items-center justify-center text-black text-xs font-bold shrink-0">
                <?= strtoupper(substr($buyer['name'] ?? 'U', 0, 1)) ?>
              </div>
              <div class="flex-1 min-w-0">
                <div class="text-xs font-medium line-clamp-1"><?= htmlspecialchars($book['title'] ?? '') ?></div>
                <div class="text-[#a09880] text-xs"><?= $buyer['name'] ?? '' ?></div>
              </div>
              <span class="order-status status-<?= $order['status'] ?> px-2 py-0.5 rounded-full text-xs shrink-0">
                <?= $order['status'] === 'completed' ? 'Selesai' : 'Proses' ?>
              </span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Seller Summary -->
        <div class="dashboard-card p-6 rounded-2xl">
          <h2 class="font-['Playfair_Display'] text-xl font-bold mb-5">Seller <em class="italic">Aktif</em></h2>
          <div class="space-y-3">
            <?php foreach($sellers as $seller):
              $sellerBooks = array_filter($books, fn($b) => $b['seller_id'] === $seller['id']);
            ?>
            <div class="flex items-center gap-3">
              <div class="w-9 h-9 rounded-full bg-gradient-to-br from-emerald-500/30 to-emerald-700/30 border border-emerald-500/20 flex items-center justify-center text-emerald-400 font-bold text-sm">
                <?= strtoupper(substr($seller['name'], 0, 1)) ?>
              </div>
              <div class="flex-1">
                <div class="text-sm font-medium"><?= htmlspecialchars($seller['store_name'] ?? $seller['name']) ?></div>
                <div class="text-[#a09880] text-xs"><?= count($sellerBooks) ?> buku</div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Quick Actions -->
        <div class="dashboard-card p-6 rounded-2xl">
          <h2 class="font-['Playfair_Display'] text-xl font-bold mb-5">Aksi <em class="italic">Cepat</em></h2>
          <div class="space-y-2">
            <a href="catalog.php" class="quick-action-btn flex items-center gap-3 p-3 rounded-xl text-sm transition-all">
              <span>📚</span> Kelola Katalog
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- Book Modal -->
    <div id="bookModal" class="fixed inset-0 z-[200] hidden items-center justify-center">
      <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="closeBookModal()"></div>
      <div class="relative w-full max-w-md mx-6 bg-[#1a1915] border border-white/10 rounded-2xl p-6">
        <h3 id="bookModalTitle" class="font-['Playfair_Display'] text-2xl font-bold mb-6">Tambah Buku</h3>
        <form id="bookForm" onsubmit="event.preventDefault(); saveBook();">
          <div class="space-y-4">
            <div>
              <label class="block text-xs text-[#a09880] mb-2">Judul *</label>
              <input type="text" id="bookTitle" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none" required/>
            </div>
            <div>
              <label class="block text-xs text-[#a09880] mb-2">Penulis *</label>
              <input type="text" id="bookAuthor" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none" required/>
            </div>
            <div>
              <label class="block text-xs text-[#a09880] mb-2">Deskripsi</label>
              <textarea id="bookDescription" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none" rows="3"></textarea>
            </div>
            <div>
              <label class="block text-xs text-[#a09880] mb-2">Harga *</label>
              <input type="number" id="bookPrice" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none" min="0" step="1000" required/>
            </div>
            <div>
              <label class="block text-xs text-[#a09880] mb-2">Kategori *</label>
              <select id="bookCategory" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none" required>
                <option value="">Pilih Kategori</option>
                <?php foreach($categories as $cat): ?>
                <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="flex gap-3 mt-6">
            <button type="button" onclick="closeBookModal()" class="flex-1 px-5 py-3 rounded-xl text-sm font-semibold bg-white/5 hover:bg-white/10 transition-all">Batal</button>
            <button type="submit" class="flex-1 btn-primary px-5 py-3 rounded-xl text-sm font-semibold">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
function showToast(message, type) {
  const toast = document.createElement('div');
  toast.className = `fixed bottom-4 right-4 px-6 py-3 rounded-xl text-sm font-semibold z-[300] ${type === 'success' ? 'bg-green-500/90 text-white' : 'bg-red-500/90 text-white'}`;
  toast.textContent = (type === 'success' ? '✅' : '⚠️') + ' ' + message;
  document.body.appendChild(toast);
  setTimeout(() => toast.remove(), 3000);
}

function formatRupiah(num) {
  return 'Rp ' + num.toLocaleString('id-ID').replace(',', '.');
}

function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = text || '';
  return div.innerHTML;
}

const adminRevenueData = <?= json_encode(array_map('floatval', $adminMonthlyOrders)) ?>;
const adminRevenueLabels = <?= json_encode($adminRevenueByMonth) ?>;
const adminCategoryData = <?= json_encode(array_map(fn($c) => intval($c['total_books']), $adminCategoryStats)) ?>;
const adminCategoryLabels = <?= json_encode(array_map(fn($c) => $c['category'], $adminCategoryStats)) ?>;
const adminStatusData = <?= json_encode(array_values($statusCounts)) ?>;
const adminStatusLabels = ['Pending', 'Diproses', 'Selesai', 'Batal'];
const chartColors = ['#f59e0b', '#3b82f6', '#10b981', '#ef4444'];

new Chart(document.getElementById('revenueChart'), {
  type: 'bar',
  data: {
    labels: adminRevenueLabels,
    datasets: [{
      label: 'Pendapatan',
      data: adminRevenueData,
      backgroundColor: '#c8a96e',
      borderRadius: 6
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      x: { ticks: { color: '#a09880' }, grid: { display: false } },
      y: { ticks: { color: '#a09880', callback: v => 'Rp ' + (v/1000000).toFixed(1) + 'M' }, grid: { color: 'rgba(255,255,255,0.05)' } }
    }
  }
});

new Chart(document.getElementById('categoryChart'), {
  type: 'doughnut',
  data: {
    labels: adminCategoryLabels.length ? adminCategoryLabels : ['Tidak ada data'],
    datasets: [{
      data: adminCategoryData.length ? adminCategoryData : [1],
      backgroundColor: adminCategoryLabels.length ? ['#c8a96e', '#e94560', '#10b981', '#3b82f6', '#7c3aed', '#f59e0b', '#ec4899', '#06b6d4'] : ['#a09880'],
      borderWidth: 0
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { position: 'right', labels: { color: '#a09880', padding: 10 } } }
  }
});

new Chart(document.getElementById('orderStatusChart'), {
  type: 'pie',
  data: {
    labels: adminStatusLabels,
    datasets: [{
      data: adminStatusData,
      backgroundColor: chartColors,
      borderWidth: 0
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { position: 'right', labels: { color: '#a09880', padding: 10 } } }
  }
});

function ajaxRequest(data, callback) {
  const formData = new FormData();
  formData.append('ajax_admin', '1');
  for (const key in data) formData.append(key, data[key]);
  
  fetch(window.location.pathname.split('/').pop(), {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(callback)
  .catch(err => { console.error(err); showToast('Terjadi kesalahan', 'error'); });
}

let userSearchTimeout = null;
document.getElementById('userSearch').addEventListener('input', function() {
  clearTimeout(userSearchTimeout);
  userSearchTimeout = setTimeout(() => {
    ajaxRequest({
      type: 'users',
      search: this.value,
      role: document.getElementById('userRoleFilter').value
    }, function(data) {
      if (data.success) {
        const tbody = document.getElementById('usersTableBody');
        tbody.innerHTML = data.users.map(u => `
          <tr class="border-b border-white/5 hover:bg-white/2">
            <td class="py-3 font-medium">${escapeHtml(u.name)}</td>
            <td class="py-3 text-[#a09880]">${escapeHtml(u.email)}</td>
            <td class="py-3"><span class="role-pill role-${u.role} px-2.5 py-1 rounded-full text-xs font-semibold">${u.role.charAt(0).toUpperCase() + u.role.slice(1)}</span></td>
          </tr>
        `).join('');
        document.getElementById('usersCount').textContent = data.count + ' ditemukan';
      }
    });
  }, 300);
});

document.getElementById('userRoleFilter').addEventListener('change', function() {
  ajaxRequest({
    type: 'users',
    search: document.getElementById('userSearch').value,
    role: this.value
  }, function(data) {
    if (data.success) {
      const tbody = document.getElementById('usersTableBody');
      tbody.innerHTML = data.users.map(u => `
        <tr class="border-b border-white/5 hover:bg-white/2">
          <td class="py-3 font-medium">${escapeHtml(u.name)}</td>
          <td class="py-3 text-[#a09880]">${escapeHtml(u.email)}</td>
          <td class="py-3"><span class="role-pill role-${u.role} px-2.5 py-1 rounded-full text-xs font-semibold">${u.role.charAt(0).toUpperCase() + u.role.slice(1)}</span></td>
        </tr>
      `).join('');
      document.getElementById('usersCount').textContent = data.count + ' ditemukan';
    }
  });
});

let bookSearchTimeout = null;
document.getElementById('bookSearch').addEventListener('input', function() {
  clearTimeout(bookSearchTimeout);
  bookSearchTimeout = setTimeout(() => {
    ajaxRequest({
      type: 'books',
      search: this.value
    }, function(data) {
      if (data.success) {
        const list = document.getElementById('booksList');
        list.innerHTML = data.books.slice(0, 10).map(b => `
          <div class="flex items-center gap-4 book-item" data-id="${b.id}">
            <div class="w-10 h-14 rounded-lg shrink-0" style="background: ${b.cover_color}"></div>
            <div class="flex-1 min-w-0">
              <div class="font-medium text-sm line-clamp-1">${escapeHtml(b.title)}</div>
              <div class="text-[#a09880] text-xs">${escapeHtml(b.author)} · ${escapeHtml(b.category)}</div>
            </div>
            <div class="text-right">
              <div class="text-[#c8a96e] text-sm font-bold">${formatRupiah(parseInt(b.price))}</div>
              <div class="text-[#a09880] text-xs">${b.sold} terjual</div>
            </div>
            <div class="flex gap-1">
              <button onclick="editBook(${b.id})" class="w-7 h-7 rounded-full bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 flex items-center justify-center text-xs transition-all">✎</button>
              <button onclick="removeBook(${b.id}, '${escapeHtml(b.title).replace(/'/g, "\\'")}')" class="w-7 h-7 rounded-full bg-red-500/10 text-red-400 hover:bg-red-500/20 flex items-center justify-center text-xs transition-all">✕</button>
            </div>
          </div>
        `).join('');
      }
    });
  }, 300);
});

function addCategory() {
  const name = document.getElementById('newCategoryInput').value.trim();
  if (!name) return;
  
  ajaxRequest({ type: 'add_category', name }, function(data) {
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) {
      document.getElementById('newCategoryInput').value = '';
      const list = document.getElementById('categoriesList');
      const newTag = document.createElement('div');
      newTag.className = 'flex items-center gap-2 bg-white/5 border border-white/5 px-3 py-1.5 rounded-lg text-sm';
      newTag.innerHTML = `<span>${escapeHtml(name)}</span><button onclick="removeCategory('${escapeHtml(name).replace(/'/g, "\\'")}')" class="text-[#a09880] hover:text-red-400 transition-colors">✕</button>`;
      list.appendChild(newTag);
      document.getElementById('categoriesCount').textContent = (parseInt(document.getElementById('categoriesCount').textContent) + 1) + ' total';
    }
  });
}

function removeCategory(name) {
  if (!confirm('Hapus kategori "' + name + '"?')) return;
  
  ajaxRequest({ type: 'remove_category', name }, function(data) {
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) {
      const list = document.getElementById('categoriesList');
      list.querySelectorAll('span').forEach(span => {
        if (span.textContent === name) span.parentElement.remove();
      });
      document.getElementById('categoriesCount').textContent = (parseInt(document.getElementById('categoriesCount').textContent) - 1) + ' total';
    }
  });
}

function removeBook(id, title) {
  if (!confirm('Hapus buku "' + title + '"?')) return;
  
  ajaxRequest({ type: 'remove_book', id }, function(data) {
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) {
      document.querySelector(`.book-item[data-id="${id}"]`)?.remove();
    }
  });
}

let currentEditBookId = null;

function openBookModal(book = null) {
  currentEditBookId = book ? book.id : null;
  const modal = document.getElementById('bookModal');
  const form = document.getElementById('bookForm');
  const title = document.getElementById('bookModalTitle');
  
  if (book) {
    title.textContent = 'Edit Buku';
    document.getElementById('bookTitle').value = book.title;
    document.getElementById('bookAuthor').value = book.author;
    document.getElementById('bookDescription').value = book.description || '';
    document.getElementById('bookPrice').value = book.price;
    document.getElementById('bookCategory').value = book.category;
  } else {
    title.textContent = 'Tambah Buku';
    form.reset();
  }
  
  modal.classList.remove('hidden');
  modal.classList.add('flex');
}

function closeBookModal() {
  const modal = document.getElementById('bookModal');
  modal.classList.add('hidden');
  modal.classList.remove('flex');
  currentEditBookId = null;
}

function editBook(id) {
  ajaxRequest({ type: 'get_book', id }, function(data) {
    if (data.success) {
      openBookModal(data.book);
    } else {
      showToast(data.message, 'error');
    }
  });
}

function saveBook() {
  const title = document.getElementById('bookTitle').value.trim();
  const author = document.getElementById('bookAuthor').value.trim();
  const description = document.getElementById('bookDescription').value.trim();
  const price = document.getElementById('bookPrice').value;
  const category = document.getElementById('bookCategory').value;
  
  if (!title || !author || !price || !category) {
    showToast('Mohon isi semua field yang wajib.', 'error');
    return;
  }
  
  const type = currentEditBookId ? 'edit_book' : 'add_book';
  const data = { type, title, author, description, price, category };
  if (currentEditBookId) data.id = currentEditBookId;
  
  ajaxRequest(data, function(response) {
    showToast(response.message, response.success ? 'success' : 'error');
    if (response.success) {
      closeBookModal();
      document.getElementById('bookSearch').dispatchEvent(new Event('input'));
    }
  });
}
</script>
<?php include '../includes/footer.php'; ?>
<script src="../assets/js/main.js"></script>
</body>
</html>
