<?php
session_start();
require_once '../database/config.php';
require_once '../includes/functions.php';

if (isset($_POST['ajax_cart'])) {
    header('Content-Type: application/json');
    $type = $_POST['type'] ?? '';
    
    if ($type === 'remove') {
        $bookId = intval($_POST['book_id'] ?? 0);
        removeFromCart($bookId);
        $books = [];
        $result = $db->query("SELECT * FROM books");
        while ($row = $result->fetch_assoc()) $books[] = $row;
        $cart = $_SESSION['cart'] ?? [];
        $total = getCartTotal($cart, $books);
        echo json_encode(['success' => true, 'cart_count' => count($cart), 'total' => $total]);
        exit;
    }
    
    if ($type === 'checkout') {
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'redirect' => 'login.php']);
            exit;
        }
        
        $user = getUser();
        $cart = $_SESSION['cart'] ?? [];
        
        $books = [];
        $result = $db->query("SELECT * FROM books");
        while ($row = $result->fetch_assoc()) $books[] = $row;
        
        $date = date('Y-m-d');
        $count = 0;
        
        foreach ($cart as $item) {
            $book = getBookById($item['book_id'], $books);
            if ($book) {
                $total = $book['price'] * $item['qty'];
                $stmt = $db->prepare("INSERT INTO orders (buyer_id, book_id, quantity, total, status, date) VALUES (?, ?, ?, ?, 'pending', ?)");
                $stmt->bind_param("iiiis", $user['id'], $item['book_id'], $item['qty'], $total, $date);
                $stmt->execute();
                $count++;
            }
        }
        
        $_SESSION['cart'] = [];
        $_SESSION['order_success'] = true;
        echo json_encode(['success' => true, 'redirect' => 'buyer_dashboard.php', 'count' => $count]);
        exit;
    }
    
    if ($type === 'load') {
        $books = [];
        $result = $db->query("SELECT * FROM books");
        while ($row = $result->fetch_assoc()) $books[] = $row;
        $cart = $_SESSION['cart'] ?? [];
        $items = [];
        foreach ($cart as $item) {
            $book = getBookById($item['book_id'], $books);
            if ($book) {
                $items[] = [
                    'book' => $book,
                    'qty' => $item['qty'],
                    'subtotal' => $book['price'] * $item['qty']
                ];
            }
        }
        $total = getCartTotal($cart, $books);
        echo json_encode(['success' => true, 'items' => $items, 'total' => $total, 'count' => count($cart)]);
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

$cart = $_SESSION['cart'] ?? [];
$total = getCartTotal($cart, $books);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Keranjang — E-BookStore</title>
  <link rel="stylesheet" href="/ebookstore/assets/css/tailwind.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body class="bg-[#0f0e0b] text-[#e8e0d0] font-['DM_Sans']">
<?php include '../includes/navbar.php'; ?>

<div class="pt-28 pb-20">
  <div class="container mx-auto px-6">
    <div class="mb-10">
      <span class="text-[#c8a96e] text-xs tracking-[0.3em] uppercase">Belanja</span>
      <h1 class="font-['Playfair_Display'] text-5xl font-bold mt-2">Keranjang <em class="italic">Saya</em></h1>
    </div>

    <div id="cartContent">
    <?php if(empty($cart)): ?>
    <div class="text-center py-24">
      <div class="text-8xl mb-6">🛒</div>
      <h3 class="font-['Playfair_Display'] text-3xl font-bold mb-3">Keranjang Kosong</h3>
      <p class="text-[#a09880] mb-8">Tambahkan buku favoritmu ke keranjang dan mulai berbelanja!</p>
      <a href="catalog.php" class="btn-primary inline-block px-10 py-4 rounded-full font-semibold">Jelajahi Katalog</a>
    </div>
    <?php else: ?>
    <div id="cartItemsContainer" class="grid lg:grid-cols-3 gap-8">
      <!-- Items -->
      <div class="lg:col-span-2 space-y-4">
        <?php foreach($cart as $item):
          $book = getBookById($item['book_id'], $books);
          if (!$book) continue;
        ?>
        <div class="cart-item p-5 rounded-2xl flex items-center gap-5" data-book-id="<?= $book['id'] ?>">
          <div class="w-20 h-28 rounded-xl overflow-hidden shrink-0" style="background: <?= $book['cover_color'] ?>">
            <div class="w-full h-full flex items-end p-2">
              <div class="font-['Playfair_Display'] text-white text-xs font-bold leading-tight line-clamp-3"><?= htmlspecialchars($book['title']) ?></div>
            </div>
          </div>
          <div class="flex-1 min-w-0">
            <h3 class="font-semibold mb-1 line-clamp-1"><?= htmlspecialchars($book['title']) ?></h3>
            <p class="text-[#a09880] text-sm mb-3"><?= htmlspecialchars($book['author']) ?></p>
            <div class="flex items-center gap-4">
              <span class="text-[#c8a96e] font-bold item-subtotal"><?= formatRupiah($book['price'] * $item['qty']) ?></span>
              <span class="text-[#a09880] text-sm">x<?= $item['qty'] ?></span>
            </div>
          </div>
          <button onclick="removeFromCartAjax(<?= $book['id'] ?>)" class="w-9 h-9 rounded-full bg-red-500/10 text-red-400 hover:bg-red-500/20 flex items-center justify-center transition-all">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
          </button>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Summary -->
      <div>
        <div class="cart-summary p-6 rounded-2xl sticky top-28">
          <h3 class="font-['Playfair_Display'] text-2xl font-bold mb-6">Ringkasan</h3>
          <div id="summaryItems" class="space-y-3 mb-6 pb-6 border-b border-white/5">
            <?php foreach($cart as $item):
              $book = getBookById($item['book_id'], $books);
              if (!$book) continue;
            ?>
            <div class="flex justify-between text-sm">
              <span class="text-[#a09880] line-clamp-1 flex-1 mr-4"><?= htmlspecialchars($book['title']) ?></span>
              <span><?= formatRupiah($book['price'] * $item['qty']) ?></span>
            </div>
            <?php endforeach; ?>
          </div>
          <div class="flex justify-between items-center mb-8">
            <span class="font-semibold">Total</span>
            <span id="cartTotal" class="text-[#c8a96e] font-bold text-2xl font-['Playfair_Display']"><?= formatRupiah($total) ?></span>
          </div>
          <button onclick="checkoutAjax()" class="btn-primary w-full py-4 rounded-xl font-semibold">
            Checkout Sekarang
          </button>
          <a href="catalog.php" class="btn-secondary w-full py-3 rounded-xl font-semibold text-sm text-center block mt-3">Lanjut Belanja</a>
        </div>
      </div>
    </div>
    <?php endif; ?>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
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
  toast.textContent = (type === 'success' ? '✅' : '⚠️') + ' ' + message;
  document.body.appendChild(toast);
  setTimeout(() => toast.remove(), 3000);
}

function removeFromCartAjax(bookId) {
  const formData = new FormData();
  formData.append('ajax_cart', '1');
  formData.append('type', 'remove');
  formData.append('book_id', bookId);
  
  fetch(window.location.pathname.split('/').pop(), {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      document.querySelector(`.cart-item[data-book-id="${bookId}"]`)?.remove();
      document.getElementById('cartTotal').textContent = formatRupiah(data.total);
      
      const items = document.querySelectorAll('.cart-item');
      if (items.length === 0) {
        document.getElementById('cartContent').innerHTML = `
          <div class="text-center py-24">
            <div class="text-8xl mb-6">🛒</div>
            <h3 class="font-['Playfair_Display'] text-3xl font-bold mb-3">Keranjang Kosong</h3>
            <p class="text-[#a09880] mb-8">Tambahkan buku favoritmu ke keranjang dan mulai berbelanja!</p>
            <a href="catalog.php" class="btn-primary inline-block px-10 py-4 rounded-full font-semibold">Jelajahi Katalog</a>
          </div>
        `;
      }
      showToast('Buku dihapus dari keranjang', 'success');
      updateNavbarCart(data.cart_count);
    }
  })
  .catch(err => { console.error(err); showToast('Terjadi kesalahan', 'error'); });
}

function checkoutAjax() {
  const formData = new FormData();
  formData.append('ajax_cart', '1');
  formData.append('type', 'checkout');
  
  const btn = document.querySelector('button[onclick="checkoutAjax()"]');
  const originalText = btn.textContent;
  btn.disabled = true;
  btn.textContent = 'Memproses...';
  
  fetch(window.location.pathname.split('/').pop(), {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      showToast(`${data.count} pesanan berhasil dibuat!`, 'success');
      updateNavbarCart(0);
      setTimeout(() => { window.location.href = data.redirect; }, 1000);
    } else if (data.redirect) {
      window.location.href = data.redirect;
    } else {
      showToast('Terjadi kesalahan', 'error');
      btn.disabled = false;
      btn.textContent = originalText;
    }
  })
  .catch(err => { 
    console.error(err); 
    showToast('Terjadi kesalahan', 'error'); 
    btn.disabled = false;
    btn.textContent = originalText;
  });
}

function updateNavbarCart(count) {
  const cartBadge = document.querySelector('.cart-badge');
  if (cartBadge) {
    if (count > 0) {
      cartBadge.textContent = count;
      cartBadge.style.display = 'flex';
    } else {
      cartBadge.style.display = 'none';
    }
  }
}
</script>
<script src="../assets/js/main.js"></script>
</body>
</html>
