<?php
session_start();
require_once '../database/config.php';
require_once '../includes/functions.php';
requireRole('buyer', 'login.php');

$user = getUser();

if (isset($_POST['ajax_buyer'])) {
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    $type = $_POST['type'] ?? '';
    $buyerId = intval($user['id']);
    
    if ($buyerId <= 0) {
        echo json_encode(['success' => false, 'message' => 'User tidaklogin. Login dulu.']);
        exit;
    }
    
    error_log("ajax_buyer type: $type, buyerId: $buyerId");
    
    if ($type === 'orders') {
        $result = $db->query("SELECT o.*, b.title, b.author, b.cover_color, b.seller_id, u.name as seller_name 
                               FROM orders o 
                               JOIN books b ON o.book_id = b.id 
                               JOIN users u ON b.seller_id = u.id 
                               WHERE o.buyer_id = {$user['id']} 
                               ORDER BY o.created_at DESC");
        $orders = [];
        while ($row = $result->fetch_assoc()) $orders[] = $row;
        
        $totalOrders = count($orders);
        $completedOrders = count(array_filter($orders, fn($o) => $o['status'] === 'completed'));
        $totalSpent = $totalOrders > 0 ? array_sum(array_column($orders, 'total')) : 0;
        
        echo json_encode([
            'success' => true,
            'orders' => $orders,
            'stats' => [
                'total' => $totalOrders,
                'completed' => $completedOrders,
                'spent' => $totalSpent
            ]
        ]);
        exit;
    }
    
    if ($type === 'submit_rating') {
        $tableExists = $db->query("SHOW TABLES LIKE 'seller_ratings'")->num_rows > 0;
        if (!$tableExists) {
            echo json_encode(['success' => false, 'message' => 'Fitur rating belum tersedia.']);
            exit;
        }
        
        $sellerId = intval($_POST['seller_id'] ?? 0);
        $orderId = intval($_POST['order_id'] ?? 0);
        $rating = intval($_POST['rating'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');
        $buyerId = intval($user['id']);
        
        if ($sellerId > 0 && $rating >= 1 && $rating <= 5) {
            $check = $db->query("SELECT id FROM seller_ratings WHERE buyer_id = $buyerId AND seller_id = $sellerId AND order_id = $orderId");
            
            if ($check && $check->num_rows > 0) {
                $sql = "UPDATE seller_ratings SET rating = $rating, comment = '$comment' WHERE buyer_id = $buyerId AND seller_id = $sellerId AND order_id = $orderId";
            } else {
                $sql = "INSERT INTO seller_ratings (seller_id, buyer_id, order_id, rating, comment) VALUES ($sellerId, $buyerId, $orderId, $rating, '$comment')";
            }
            
            error_log("Rating SQL: $sql");
            $result = $db->query($sql);
            
            if ($result) {
                $output = ['success' => true, 'message' => 'Rating berhasil dikirim! Terima kasih atas review Anda.'];
                error_log("Rating success, outputting: " . json_encode($output));
                echo json_encode($output);
            } else {
                error_log("Rating error: " . $db->error);
                echo json_encode(['success' => false, 'message' => 'Gagal: ' . $db->error]);
            }
        } else {
            error_log("Invalid data: sellerId=$sellerId, rating=$rating");
            echo json_encode(['success' => false, 'message' => 'Data tidak valid.']);
        }
        exit;
    }
    
    if ($type === 'check_rating') {
        $tableExists = $db->query("SHOW TABLES LIKE 'seller_ratings'")->num_rows > 0;
        if (!$tableExists) {
            echo json_encode(['success' => true, 'rated' => false, 'rating' => null]);
            exit;
        }
        
        $orderId = intval($_POST['order_id'] ?? 0);
        $sellerId = intval($_POST['seller_id'] ?? 0);
        $buyerId = intval($user['id']);
        
        $result = $db->query("SELECT * FROM seller_ratings WHERE buyer_id = $buyerId AND seller_id = $sellerId AND order_id = $orderId");
        $rating = $result ? $result->fetch_assoc() : null;
        
        echo json_encode(['success' => true, 'rated' => $rating ? true : false, 'rating' => $rating]);
        exit;
    }
    
    echo json_encode(['success' => false]);
    exit;
}

$books = [];
$result = $db->query("SELECT * FROM books ORDER BY id ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $books[] = $row;
    }
}

$orders = [];
$result = $db->query("SELECT o.*, b.title, b.author, b.cover_color FROM orders o JOIN books b ON o.book_id = b.id WHERE o.buyer_id = {$user['id']} ORDER BY o.created_at DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
}

$myOrders = $orders;
$completedOrders = array_filter($myOrders, fn($o) => $o['status'] === 'completed');
$totalSpent = count($myOrders) > 0 ? array_sum(array_column($myOrders, 'total')) : 0;

$orderSuccess = $_SESSION['order_success'] ?? false;
unset($_SESSION['order_success']);

$categories = array_unique(array_column($books, 'category'));
sort($categories);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dashboard Saya — E-BookStore</title>
  <link rel="stylesheet" href="/ebookstore/assets/css/tailwind.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body class="bg-[#0f0e0b] text-[#e8e0d0] font-['DM_Sans']">
<?php include '../includes/navbar.php'; ?>

<div class="pt-24 pb-20">
  <div class="container mx-auto px-6">

    <!-- Header -->
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between mb-10 gap-4">
      <div>
        <span class="text-[#c8a96e] text-xs tracking-[0.3em] uppercase">Area Saya</span>
        <h1 class="font-['Playfair_Display'] text-4xl font-bold mt-1">
          Halo, <em class="italic"><?= htmlspecialchars(explode(' ', $user['name'])[0]) ?>!</em> 👋
        </h1>
        <p class="text-[#a09880] mt-1">Bergabung sejak <?= $user['joined'] ?></p>
      </div>
      <div class="flex gap-3">
        <a href="catalog.php" class="btn-primary px-5 py-2.5 rounded-xl text-sm font-semibold">Belanja Buku</a>
        <a href="logout.php" class="px-5 py-2.5 rounded-xl text-sm font-semibold bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-all">Keluar</a>
      </div>
    </div>

    <?php if($orderSuccess): ?>
    <div class="success-alert p-5 rounded-2xl mb-8 flex items-center gap-4">
      <div class="text-3xl">🎉</div>
      <div>
        <div class="font-semibold">Pembelian Berhasil!</div>
        <div class="text-sm opacity-80 mt-0.5">Terima kasih! Buku Anda sedang diproses dan akan segera tersedia.</div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Stats -->
    <div id="statsGrid" class="grid grid-cols-2 lg:grid-cols-3 gap-5 mb-10">
      <div class="stat-card p-6 rounded-2xl">
        <div class="text-3xl mb-3">🛒</div>
        <div id="statTotalOrders" class="font-['Playfair_Display'] text-3xl font-bold"><?= count($myOrders) ?></div>
        <div class="text-[#a09880] text-sm mt-1">Total Pesanan</div>
      </div>
      <div class="stat-card p-6 rounded-2xl">
        <div class="text-3xl mb-3">✅</div>
        <div id="statCompleted" class="font-['Playfair_Display'] text-3xl font-bold"><?= count($completedOrders) ?></div>
        <div class="text-[#a09880] text-sm mt-1">Selesai</div>
      </div>
      <div class="stat-card p-6 rounded-2xl col-span-2 lg:col-span-1">
        <div class="text-3xl mb-3">💰</div>
        <div id="statSpent" class="font-['Playfair_Display'] text-2xl font-bold text-[#c8a96e]"><?= formatRupiah($totalSpent) ?></div>
        <div class="text-[#a09880] text-sm mt-1">Total Pengeluaran</div>
      </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-8">
      <!-- Order History -->
      <div class="lg:col-span-2">
        <div class="dashboard-card p-6 rounded-2xl mb-6">
          <div class="flex items-center justify-between mb-6">
            <h2 class="font-['Playfair_Display'] text-2xl font-bold">Riwayat <em class="italic">Pesanan</em></h2>
            <a href="catalog.php" class="text-[#c8a96e] text-sm hover:underline">+ Beli Buku</a>
          </div>
          
          <div class="flex gap-3 mb-4">
            <div class="relative flex-1">
              <input type="text" id="orderSearch" placeholder="Cari pesanan..." class="form-input w-full pl-4 pr-8 py-2.5 rounded-xl text-sm outline-none" oninput="filterOrders()"/>
              <svg xmlns="http://www.w3.org/2000/svg" class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-[#a09880]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
            <select id="orderStatusFilter" class="form-input px-3 py-2.5 rounded-xl text-sm outline-none" onchange="filterOrders()">
              <option value="">Semua Status</option>
              <option value="pending">Pending</option>
              <option value="processing">Diproses</option>
              <option value="completed">Selesai</option>
              <option value="cancelled">Dibatalkan</option>
            </select>
          </div>
          <div id="ordersCount" class="text-xs text-[#a09880] mb-3"><?= count($myOrders) ?> pesanan</div>
          
          <div id="ordersContainer">
            <?php if(empty($myOrders)): ?>
            <div class="text-center py-12">
              <div class="text-5xl mb-4">📦</div>
              <h3 class="font-['Playfair_Display'] text-xl font-bold mb-2">Belum Ada Pesanan</h3>
              <p class="text-[#a09880] text-sm mb-6">Mulai belanja dan temukan buku favoritmu!</p>
              <a href="catalog.php" class="btn-primary inline-block px-8 py-3 rounded-full text-sm font-semibold">Jelajahi Katalog</a>
            </div>
            <?php else: ?>
            <div id="ordersList" class="space-y-4">
              <?php foreach($myOrders as $order): ?>
              <?php 
                $sellerResult = $db->query("SELECT u.name as seller_name FROM books b JOIN users u ON b.seller_id = u.id WHERE b.id = {$order['book_id']}");
                $seller = $sellerResult ? $sellerResult->fetch_assoc() : null;
              ?>
              <div class="order-card flex items-center gap-4 p-4 rounded-xl" data-order-id="<?= $order['id'] ?>" data-title="<?= strtolower(htmlspecialchars($order['title'])) ?>" data-status="<?= $order['status'] ?>">
                <div class="w-14 h-20 rounded-xl overflow-hidden shrink-0" style="background: <?= $order['cover_color'] ?>">
                  <div class="w-full h-full flex items-end p-1.5">
                    <div class="text-white text-[8px] font-bold leading-tight line-clamp-3"><?= htmlspecialchars($order['title']) ?></div>
                  </div>
                </div>
                <div class="flex-1 min-w-0">
                  <div class="font-semibold mb-1 line-clamp-1"><?= htmlspecialchars($order['title']) ?></div>
                  <div class="text-[#a09880] text-xs mb-1"><?= $order['author'] ?> · <?= $order['date'] ?></div>
                  <?php if($seller): ?>
                  <div class="text-[#c8a96e]/70 text-xs">Seller: <?= htmlspecialchars($seller['seller_name']) ?></div>
                  <?php endif; ?>
                  <div class="flex items-center gap-3 mt-2">
                    <span class="text-[#c8a96e] font-bold text-sm"><?= formatRupiah($order['total']) ?></span>
                    <span class="order-status status-<?= $order['status'] ?> px-2.5 py-1 rounded-full text-xs">
                      <?= $order['status'] === 'completed' ? '✓ Selesai' : ($order['status'] === 'processing' ? '⟳ Diproses' : ucfirst($order['status'])) ?>
                    </span>
                  </div>
                </div>
                <?php if($order['status'] === 'completed'): ?>
                <button onclick="openRatingModal(<?= $order['id'] ?>, <?= $order['seller_id'] ?? 0 ?>)" class="rate-seller-btn btn-secondary px-4 py-2 rounded-xl text-xs font-semibold shrink-0 flex items-center gap-1">
                  <span>⭐</span> Beri Rating
                </button>
                <?php endif; ?>
              </div>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Right Panel -->
      <div class="space-y-6">
        <!-- Profile Card -->
        <div class="dashboard-card p-6 rounded-2xl">
          <h2 class="font-['Playfair_Display'] text-xl font-bold mb-5">Profil <em class="italic">Saya</em></h2>
          <div class="flex items-center gap-3 mb-5">
            <div class="w-14 h-14 rounded-full bg-gradient-to-br from-[#c8a96e] to-[#a07840] flex items-center justify-center text-black font-bold text-xl">
              <?= strtoupper(substr($user['name'], 0, 1)) ?>
            </div>
            <div>
              <div class="font-semibold"><?= htmlspecialchars($user['name']) ?></div>
              <div class="text-[#a09880] text-xs"><?= $user['email'] ?></div>
              <div class="role-pill role-buyer inline-block text-xs px-2 py-0.5 rounded-full mt-1">Pembeli</div>
            </div>
          </div>
          <div class="space-y-2 text-sm">
            <div class="flex justify-between py-2 border-b border-white/5">
              <span class="text-[#a09880]">Member Sejak</span>
              <span><?= $user['joined'] ?></span>
            </div>
            <div class="flex justify-between py-2 border-b border-white/5">
              <span class="text-[#a09880]">Total Buku</span>
              <span><?= count($completedOrders) ?> buku</span>
            </div>
          </div>
          <a href="profile.php" class="btn-secondary w-full py-2.5 rounded-xl text-sm font-semibold text-center mt-4 block">Pengaturan Profil</a>
        </div>

        <!-- Recommendations -->
        <div class="dashboard-card p-6 rounded-2xl">
          <h2 class="font-['Playfair_Display'] text-xl font-bold mb-5">Rekomendasi <em class="italic">Untukmu</em></h2>
          <div class="space-y-3">
            <?php
            $orderedIds = array_column($myOrders, 'book_id');
            $recs = array_filter($books, fn($b) => !in_array($b['id'], $orderedIds));
            usort($recs, fn($a, $b) => $b['rating'] <=> $a['rating']);
            foreach(array_slice($recs, 0, 4) as $rec):
            ?>
            <a href="book_detail.php?id=<?= $rec['id'] ?>" class="flex items-center gap-3 hover:opacity-80 transition-opacity">
              <div class="w-10 h-14 rounded-lg shrink-0" style="background: <?= $rec['cover_color'] ?>"></div>
              <div class="flex-1 min-w-0">
                <div class="text-sm font-medium line-clamp-1"><?= htmlspecialchars($rec['title']) ?></div>
                <div class="text-[#a09880] text-xs"><?= $rec['author'] ?></div>
                <div class="text-[#c8a96e] text-xs font-bold"><?= formatRupiah($rec['price']) ?></div>
              </div>
            </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>

<!-- Rating Modal -->
<div id="ratingModal" class="modal-overlay fixed inset-0 z-[200] hidden items-center justify-center">
  <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="closeRatingModal()"></div>
  <div class="relative modal-card w-full max-w-md mx-6 p-8 rounded-3xl">
    <h3 class="font-['Playfair_Display'] text-2xl font-bold mb-2">Beri Rating <em class="italic">Seller</em></h3>
    <p class="text-[#a09880] text-sm mb-6">Bagaimana pengalaman Anda dengan seller ini?</p>
    <form id="ratingForm">
      <input type="hidden" name="order_id" id="ratingOrderId"/>
      <input type="hidden" name="seller_id" id="ratingSellerId"/>
      <div class="mb-6">
        <label class="form-label">Rating</label>
        <div class="flex gap-2 mb-2">
          <?php for($i=1;$i<=5;$i++): ?>
          <button type="button" onclick="setRating(<?= $i ?>)" class="rating-star w-12 h-12 rounded-xl bg-white/5 hover:bg-white/10 flex items-center justify-center text-2xl transition-all" data-rating="<?= $i ?>">★</button>
          <?php endfor; ?>
        </div>
        <input type="hidden" name="rating" id="ratingValue" value="0"/>
        <p id="ratingLabel" class="text-sm text-[#a09880]">Pilih rating 1-5 bintang</p>
      </div>
      <div class="mb-6">
        <label class="form-label">Komentar (Opsional)</label>
        <textarea name="comment" id="ratingComment" rows="4" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none resize-none" placeholder="Ceritakan pengalaman Anda..."></textarea>
      </div>
      <div class="flex gap-3">
        <button type="submit" class="btn-primary flex-1 py-3.5 rounded-xl font-semibold text-sm">Kirim Rating</button>
        <button type="button" onclick="closeRatingModal()" class="btn-secondary px-6 py-3.5 rounded-xl font-semibold text-sm">Batal</button>
      </div>
    </form>
  </div>
</div>

<script>
function formatRupiah(num) {
  return 'Rp ' + num.toLocaleString('id-ID').replace(',', '.');
}

function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = text || '';
  return div.innerHTML;
}

function showToast(message, type) {
  const toast = document.createElement('div');
  toast.className = `fixed bottom-4 right-4 px-6 py-3 rounded-xl text-sm font-semibold z-[300] ${type === 'success' ? 'bg-green-500/90 text-white' : 'bg-red-500/90 text-white'}`;
  toast.textContent = (type === 'success' ? '✓ ' : '⚠️ ') + message;
  document.body.appendChild(toast);
  setTimeout(() => toast.remove(), 3000);
}

function filterOrders() {
  const search = document.getElementById('orderSearch').value.toLowerCase();
  const status = document.getElementById('orderStatusFilter').value;
  const items = document.querySelectorAll('.order-card');
  let visible = 0;
  
  items.forEach(item => {
    const title = item.dataset.title;
    const itemStatus = item.dataset.status;
    
    const matchSearch = !search || title.includes(search);
    const matchStatus = !status || itemStatus === status;
    
    if (matchSearch && matchStatus) {
      item.style.display = 'flex';
      visible++;
    } else {
      item.style.display = 'none';
    }
  });
  
  document.getElementById('ordersCount').textContent = visible + ' pesanan';
}

let selectedRating = 0;

function setRating(rating) {
  selectedRating = rating;
  document.getElementById('ratingValue').value = rating;
  document.querySelectorAll('.rating-star').forEach((btn, idx) => {
    if (idx < rating) {
      btn.classList.add('active');
      btn.classList.remove('text-[#a09880]');
      btn.classList.add('text-yellow-400');
    } else {
      btn.classList.remove('active');
      btn.classList.add('text-[#a09880]');
      btn.classList.remove('text-yellow-400');
    }
  });
  const labels = ['', 'Sangat Buruk', 'Buruk', 'Biasa', 'Baik', 'Sangat Baik'];
  document.getElementById('ratingLabel').textContent = labels[rating] || '';
}

function openRatingModal(orderId, sellerId, existingRating, existingComment) {
  document.getElementById('ratingOrderId').value = orderId;
  document.getElementById('ratingSellerId').value = sellerId;
  document.getElementById('ratingComment').value = existingComment || '';
  selectedRating = existingRating || 0;
  setRating(selectedRating);
  document.getElementById('ratingModal').classList.remove('hidden');
  document.getElementById('ratingModal').classList.add('flex');
}

function closeRatingModal() {
  document.getElementById('ratingModal').classList.add('hidden');
  document.getElementById('ratingModal').classList.remove('flex');
  selectedRating = 0;
}

function checkRatingAndShowButton(orderId, sellerId, container) {
  const formData = new FormData();
  formData.append('ajax_buyer', '1');
  formData.append('type', 'check_rating');
  formData.append('order_id', orderId);
  formData.append('seller_id', sellerId);
  
  fetch(window.location.pathname.split('/').pop(), {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      const btn = container.querySelector('.rate-btn');
      if (btn) {
        if (data.rated) {
          btn.innerHTML = '<span>✓</span> Sudah Dirating';
          btn.classList.add('bg-green-500/20', 'text-green-400');
          btn.classList.remove('hover:bg-[#c8a96e]/20');
          btn.disabled = true;
        }
      }
    }
  })
  .catch(err => console.error(err));
}

function fetchOrders() {
  const formData = new FormData();
  formData.append('ajax_buyer', '1');
  formData.append('type', 'orders');
  
  fetch(window.location.pathname.split('/').pop(), {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      document.getElementById('statTotalOrders').textContent = data.stats.total;
      document.getElementById('statCompleted').textContent = data.stats.completed;
      document.getElementById('statSpent').textContent = formatRupiah(data.stats.spent);
      
      const container = document.getElementById('ordersContainer');
      if (data.orders.length === 0) {
        container.innerHTML = '<div class="text-center py-12"><div class="text-5xl mb-4">📦</div><h3 class="font-[\'Playfair_Display\'] text-xl font-bold mb-2">Belum Ada Pesanan</h3><p class="text-[#a09880] text-sm mb-6">Mulai belanja dan temukan buku favoritmu!</p><a href="catalog.php" class="btn-primary inline-block px-8 py-3 rounded-full text-sm font-semibold">Jelajahi Katalog</a></div>';
      } else {
        container.innerHTML = '<div id="ordersList" class="space-y-4">' + data.orders.map(o => `
          <div class="order-card flex items-center gap-4 p-4 rounded-xl" data-order-id="${o.id}">
            <div class="w-14 h-20 rounded-xl overflow-hidden shrink-0" style="background: ${o.cover_color}">
              <div class="w-full h-full flex items-end p-1.5">
                <div class="text-white text-[8px] font-bold leading-tight line-clamp-3">${escapeHtml(o.title)}</div>
              </div>
            </div>
            <div class="flex-1 min-w-0">
              <div class="font-semibold mb-1 line-clamp-1">${escapeHtml(o.title)}</div>
              <div class="text-[#a09880] text-xs mb-1">${escapeHtml(o.author)} · ${o.date}</div>
              <div class="text-[#c8a96e]/70 text-xs">Seller: ${escapeHtml(o.seller_name || '')}</div>
              <div class="flex items-center gap-3 mt-2">
                <span class="text-[#c8a96e] font-bold text-sm">${formatRupiah(parseInt(o.total))}</span>
                <span class="order-status status-${o.status} px-2.5 py-1 rounded-full text-xs">
                  ${o.status === 'completed' ? '✓ Selesai' : (o.status === 'processing' ? '⟳ Diproses' : o.status)}
                </span>
              </div>
            </div>
            ${o.status === 'completed' ? `<button onclick="openRatingModal(${o.id}, ${o.seller_id}, 0, '')" class="rate-btn btn-secondary px-4 py-2 rounded-xl text-xs font-semibold shrink-0 hover:bg-[#c8a96e]/20 flex items-center gap-1"><span>⭐</span> Beri Rating</button>` : ''}
          </div>
        `).join('') + '</div>';
        
        data.orders.forEach(order => {
          if (order.status === 'completed') {
            const orderEl = container.querySelector(`[data-order-id="${order.id}"]`);
            const btn = orderEl ? orderEl.querySelector('.rate-btn') : null;
            if (btn) {
              checkRatingAndShowButton(order.id, order.seller_id, orderEl);
            }
          }
        });
      }
    }
  })
  .catch(err => console.error(err));
}

document.getElementById('ratingForm').addEventListener('submit', function(e) {
  e.preventDefault();
  
  if (selectedRating === 0) {
    showToast('Pilih rating terlebih dahulu', 'error');
    return;
  }
  
  const formData = new FormData();
  formData.append('ajax_buyer', '1');
  formData.append('type', 'submit_rating');
  formData.append('order_id', document.getElementById('ratingOrderId').value);
  formData.append('seller_id', document.getElementById('ratingSellerId').value);
  formData.append('rating', selectedRating);
  formData.append('comment', document.getElementById('ratingComment').value);
  
  fetch(window.location.pathname.split('/').pop(), {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    console.log('Rating response:', data);
    if (data.success) {
      showToast(data.message, 'success');
      closeRatingModal();
      fetchOrders();
    } else {
      showToast(data.message || 'Gagal', 'error');
    }
  })
  .catch(err => { console.error(err); showToast('Terjadi kesalahan: ' + err.message, 'error'); });
});

setInterval(fetchOrders, 30000);
</script>
<style>
.rating-star.text-yellow-400 { color: #fbbf24; }
.rating-star:not(.text-yellow-400) { color: #6b7280; }
</style>
<script src="../assets/js/main.js"></script>
</body>
</html>
