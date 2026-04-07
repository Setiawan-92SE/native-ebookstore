<?php
session_start();
require_once '../database/config.php';
require_once '../includes/functions.php';

if (isset($_POST['ajax_add_cart'])) {
    header('Content-Type: application/json');
    
    if (!isLoggedIn()) {
        echo json_encode(['success' => false, 'redirect' => 'login.php']);
        exit;
    }
    
    $bookId = intval($_POST['book_id'] ?? 0);
    addToCart($bookId);
    $cartCount = count($_SESSION['cart'] ?? []);
    echo json_encode(['success' => true, 'message' => 'Buku berhasil ditambahkan ke keranjang!', 'cart_count' => $cartCount]);
    exit;
}

require_once '../includes/data.php';

$id = intval($_GET['id'] ?? 0);
$book = getBookById($id, $books);
if (!$book) { header('Location: catalog.php'); exit; }

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_cart'])) {
  if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
  }
  addToCart($id);
  $message = 'Buku berhasil ditambahkan ke keranjang!';
}

$seller = getUserById($book['seller_id'], $users);
$related = array_filter($books, fn($b) => $b['category'] === $book['category'] && $b['id'] !== $book['id']);
$related = array_slice($related, 0, 4);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= htmlspecialchars($book['title']) ?> — E-BookStore</title>
  <link rel="stylesheet" href="/ebookstore/assets/css/tailwind.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body class="bg-[#0f0e0b] text-[#e8e0d0] font-['DM_Sans']">
<?php include '../includes/navbar.php'; ?>

<div class="pt-28 pb-20">
  <div class="container mx-auto px-6">
    <!-- Breadcrumb -->
    <div class="flex items-center gap-2 text-xs text-[#a09880] mb-10">
      <a href="../index.php" class="hover:text-white">Beranda</a>
      <span>/</span>
      <a href="catalog.php" class="hover:text-white">Katalog</a>
      <span>/</span>
      <a href="catalog.php?category=<?= urlencode($book['category']) ?>" class="hover:text-white"><?= $book['category'] ?></a>
      <span>/</span>
      <span class="text-[#e8e0d0]"><?= htmlspecialchars($book['title']) ?></span>
    </div>

    <?php if($message): ?>
    <div class="success-alert p-4 rounded-xl mb-6 text-sm">✅ <?= $message ?></div>
    <?php endif; ?>

    <div class="grid lg:grid-cols-2 gap-16 mb-20">
      <!-- Book Cover -->
      <div class="flex justify-center lg:justify-end">
        <div class="relative">
          <div class="book-cover-xl rounded-3xl overflow-hidden" style="background: <?= $book['cover_color'] ?>; width: 320px; height: 430px;">
            <div class="absolute inset-0 flex flex-col justify-end p-8">
              <div class="text-white/30 text-xs tracking-widest uppercase mb-4"><?= $book['category'] ?></div>
              <div class="font-['Playfair_Display'] font-bold text-white text-3xl leading-tight mb-3"><?= htmlspecialchars($book['title']) ?></div>
              <div class="text-white/80 text-sm"><?= htmlspecialchars($book['author']) ?></div>
            </div>
            <div class="book-spine-xl absolute left-0 top-0 bottom-0 w-8"></div>
          </div>
          <div class="book-shadow absolute inset-0 rounded-3xl -z-10 blur-2xl opacity-60" style="background: <?= $book['cover_color'] ?>"></div>
        </div>
      </div>

      <!-- Book Info -->
      <div class="flex flex-col justify-center">
        <div class="flex items-center gap-2 mb-4">
          <span class="category-tag px-3 py-1 rounded-full text-xs font-medium"><?= $book['category'] ?></span>
          <?php if($book['is_new']): ?>
          <span class="bg-[#c8a96e] text-black text-xs font-bold px-3 py-1 rounded-full">BARU</span>
          <?php endif; ?>
        </div>
        <h1 class="font-['Playfair_Display'] text-5xl font-bold leading-tight mb-3"><?= htmlspecialchars($book['title']) ?></h1>
        <p class="text-[#a09880] text-lg mb-6"><?= htmlspecialchars($book['author']) ?></p>

        <!-- Rating & Stats -->
        <div class="flex items-center gap-6 mb-8 pb-8 border-b border-white/5">
          <div class="flex items-center gap-2">
            <div class="flex">
              <?php for($i=1;$i<=5;$i++): ?>
              <span class="text-<?= $i <= floor($book['rating']) ? 'yellow' : '[#a09880]' ?>-400">★</span>
              <?php endfor; ?>
            </div>
            <span class="font-bold"><?= $book['rating'] ?></span>
          </div>
          <div class="text-[#a09880] text-sm"><?= number_format($book['sold'], 0, ',', '.') ?> terjual</div>
          <div class="text-[#a09880] text-sm"><?= $book['pages'] ?> halaman</div>
        </div>

        <p class="text-[#a09880] leading-relaxed mb-8"><?= htmlspecialchars($book['description']) ?></p>

        <!-- Details Grid -->
        <div class="grid grid-cols-2 gap-4 mb-8">
          <div class="detail-item p-4 rounded-xl">
            <div class="text-[#a09880] text-xs uppercase tracking-wide mb-1">Penerbit</div>
            <div class="text-sm font-medium"><?= $book['publisher'] ?></div>
          </div>
          <div class="detail-item p-4 rounded-xl">
            <div class="text-[#a09880] text-xs uppercase tracking-wide mb-1">Tahun</div>
            <div class="text-sm font-medium"><?= $book['year'] ?></div>
          </div>
          <div class="detail-item p-4 rounded-xl">
            <div class="text-[#a09880] text-xs uppercase tracking-wide mb-1">Bahasa</div>
            <div class="text-sm font-medium"><?= $book['language'] ?></div>
          </div>
          <div class="detail-item p-4 rounded-xl">
            <div class="text-[#a09880] text-xs uppercase tracking-wide mb-1">Stok</div>
            <div class="text-sm font-medium <?= $book['stock'] < 10 ? 'text-red-400' : 'text-emerald-400' ?>"><?= $book['stock'] ?> tersedia</div>
          </div>
        </div>

        <!-- Price & CTA -->
        <div class="flex items-center gap-6 mb-6">
          <div class="price-tag text-4xl font-['Playfair_Display'] font-bold"><?= formatRupiah($book['price']) ?></div>
        </div>
        <div id="addCartMessage"></div>
        <div class="flex gap-3">
          <button onclick="addToCartAjax(<?= $book['id'] ?>)" id="addToCartBtn" class="btn-primary flex-1 py-4 rounded-xl font-semibold text-sm flex items-center justify-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            Tambah ke Keranjang
          </button>
          <a href="cart.php" class="btn-secondary px-6 py-4 rounded-xl font-semibold text-sm">Beli Sekarang</a>
        </div>

        <!-- Seller -->
        <?php if($seller): ?>
        <div class="seller-card flex items-center gap-3 p-4 rounded-xl mt-6">
          <div class="w-10 h-10 rounded-full bg-gradient-to-br from-[#c8a96e] to-[#a07840] flex items-center justify-center text-black font-bold">
            <?= strtoupper(substr($seller['name'], 0, 1)) ?>
          </div>
          <div>
            <div class="text-xs text-[#a09880]">Dijual oleh</div>
            <div class="font-semibold text-sm"><?= htmlspecialchars($seller['store_name'] ?? $seller['name']) ?></div>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Related Books -->
    <?php if(!empty($related)): ?>
    <div>
      <h2 class="font-['Playfair_Display'] text-3xl font-bold mb-8">Buku <em class="italic">Terkait</em></h2>
      <div class="grid grid-cols-2 md:grid-cols-4 gap-5">
        <?php foreach($related as $rb): ?>
        <div class="book-item group cursor-pointer" onclick="window.location='book_detail.php?id=<?= $rb['id'] ?>'">
          <div class="book-cover-wrapper rounded-2xl overflow-hidden mb-3 relative aspect-[3/4]" style="background: <?= $rb['cover_color'] ?>">
            <div class="absolute inset-0 flex flex-col justify-end p-4">
              <div class="font-['Playfair_Display'] font-bold text-white text-sm leading-tight mb-1 line-clamp-2"><?= htmlspecialchars($rb['title']) ?></div>
              <div class="text-white/70 text-xs"><?= htmlspecialchars($rb['author']) ?></div>
            </div>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-[#c8a96e] font-bold text-sm"><?= formatRupiah($rb['price']) ?></span>
            <span class="text-xs text-[#a09880]">★ <?= $rb['rating'] ?></span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
<script>
function showToast(message, type) {
  const toast = document.createElement('div');
  toast.className = `fixed bottom-4 right-4 px-6 py-3 rounded-xl text-sm font-semibold z-[300] ${type === 'success' ? 'bg-green-500/90 text-white' : 'bg-red-500/90 text-white'}`;
  toast.textContent = (type === 'success' ? '✅' : '⚠️') + ' ' + message;
  document.body.appendChild(toast);
  setTimeout(() => toast.remove(), 3000);
}

function addToCartAjax(bookId) {
  const formData = new FormData();
  formData.append('ajax_add_cart', '1');
  formData.append('book_id', bookId);
  
  const btn = document.getElementById('addToCartBtn');
  const originalHtml = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<span class="animate-spin inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full mr-2"></span> Menambahkan...';
  
  fetch(window.location.pathname.split('/').pop() + '?id=' + bookId, {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      showToast(data.message, 'success');
      const cartBadge = document.querySelector('.cart-badge');
      if (cartBadge && data.cart_count) {
        cartBadge.textContent = data.cart_count;
        cartBadge.style.display = 'flex';
      }
      btn.innerHTML = '<span>✓ Ditambahkan</span>';
      setTimeout(() => {
        btn.innerHTML = originalHtml;
        btn.disabled = false;
      }, 2000);
    } else if (data.redirect) {
      window.location.href = data.redirect;
    }
  })
  .catch(err => { 
    console.error(err); 
    showToast('Terjadi kesalahan', 'error'); 
    btn.innerHTML = originalHtml;
    btn.disabled = false;
  });
}
</script>
<script src="../assets/js/main.js"></script>
</body>
</html>
