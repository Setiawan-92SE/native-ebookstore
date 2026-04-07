<?php
session_start();
require_once '../database/config.php';
require_once '../includes/functions.php';

if (isset($_POST['ajax_catalog'])) {
    header('Content-Type: application/json');
    
    $search = trim($_POST['search'] ?? '');
    $category = $_POST['category'] ?? '';
    $sort = $_POST['sort'] ?? 'default';
    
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
    
    $stmt = $db->prepare($query);
    if ($types) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $books = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $books[] = $row;
        }
    }
    
    usort($books, function($a, $b) use ($sort) {
        if ($sort === 'price_asc') return $a['price'] - $b['price'];
        if ($sort === 'price_desc') return $b['price'] - $a['price'];
        if ($sort === 'rating') return $b['rating'] <=> $a['rating'];
        if ($sort === 'popular') return $b['sold'] - $a['sold'];
        return 0;
    });
    
    echo json_encode(['success' => true, 'books' => $books, 'count' => count($books)]);
    exit;
}

$books = [];
$result = $db->query("SELECT * FROM books ORDER BY id ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $books[] = $row;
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

$search = $_GET['q'] ?? '';
$category = $_GET['category'] ?? '';
$sort = $_GET['sort'] ?? 'default';

$filtered = $books;
if ($search) $filtered = array_filter($filtered, fn($b) => stripos($b['title'], $search) !== false || stripos($b['author'], $search) !== false);
if ($category) $filtered = array_filter($filtered, fn($b) => $b['category'] === $category);

usort($filtered, function($a, $b) use ($sort) {
  if ($sort === 'price_asc') return $a['price'] - $b['price'];
  if ($sort === 'price_desc') return $b['price'] - $a['price'];
  if ($sort === 'rating') return $b['rating'] <=> $a['rating'];
  if ($sort === 'popular') return $b['sold'] - $a['sold'];
  return 0;
});
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Katalog Buku — E-BookStore</title>
  <link rel="stylesheet" href="/ebookstore/assets/css/tailwind.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body class="bg-[#0f0e0b] text-[#e8e0d0] font-['DM_Sans']">
<?php include '../includes/navbar.php'; ?>

<div class="pt-24 pb-20">
  <div class="container mx-auto px-6">
    <!-- Header -->
    <div class="mb-10">
      <span class="text-[#c8a96e] text-xs tracking-[0.3em] uppercase">Koleksi Lengkap</span>
      <h1 class="font-['Playfair_Display'] text-5xl font-bold mt-2">
        <?php if($search): ?>Hasil: "<em class="italic"><?= htmlspecialchars($search) ?></em>"
        <?php elseif($category): ?><em class="italic"><?= htmlspecialchars($category) ?></em>
        <?php else: ?>Semua <em class="italic">Buku</em><?php endif; ?>
      </h1>
      <p class="text-[#a09880] mt-2"><?= count($filtered) ?> buku ditemukan</p>
    </div>

    <div class="flex flex-col lg:flex-row gap-8">
      <!-- Sidebar -->
      <aside class="lg:w-64 shrink-0">
        <div class="sidebar-card p-6 rounded-2xl sticky top-28">
          <!-- Search -->
          <div class="mb-6">
            <label class="text-xs tracking-[0.2em] uppercase text-[#c8a96e] font-medium block mb-3">Cari Buku</label>
            <div class="relative">
              <input type="text" id="catalogSearch" value="<?= htmlspecialchars($search) ?>" placeholder="Judul, penulis..." class="form-input w-full pl-4 pr-10 py-3 rounded-xl text-sm outline-none"/>
              <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute right-3 top-1/2 -translate-y-1/2 text-[#a09880] pointer-events-none"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
          </div>

          <!-- Categories -->
          <div class="mb-6">
            <label class="text-xs tracking-[0.2em] uppercase text-[#c8a96e] font-medium block mb-3">Kategori</label>
            <div id="categoryList" class="space-y-1">
              <button onclick="setCategory('')" class="filter-link flex items-center justify-between w-full px-3 py-2 rounded-lg text-sm <?= !$category ? 'active' : '' ?>">
                <span>Semua</span>
                <span class="text-xs text-[#a09880]"><?= count($books) ?></span>
              </button>
              <?php foreach($categories as $cat): ?>
              <?php $cnt = count(array_filter($books, fn($b) => $b['category'] === $cat)); ?>
              <button onclick="setCategory('<?= htmlspecialchars(addslashes($cat)) ?>')" class="filter-link flex items-center justify-between w-full px-3 py-2 rounded-lg text-sm <?= $category === $cat ? 'active' : '' ?>">
                <span><?= $cat ?></span>
                <span class="text-xs text-[#a09880] category-count" data-category="<?= htmlspecialchars($cat) ?>"><?= $cnt ?></span>
              </button>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Sort -->
          <div>
            <label class="text-xs tracking-[0.2em] uppercase text-[#c8a96e] font-medium block mb-3">Urutkan</label>
            <select id="catalogSort" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none">
              <option value="default">Default</option>
              <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Terpopuler</option>
              <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Rating Tertinggi</option>
              <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Harga Terendah</option>
              <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Harga Tertinggi</option>
            </select>
          </div>
        </div>
      </aside>

      <!-- Grid -->
      <div class="flex-1">
        <div id="catalogHeader" class="mb-6">
          <h1 class="font-['Playfair_Display'] text-5xl font-bold mt-2">
            <?php if($search): ?>Hasil: "<em class="italic"><?= htmlspecialchars($search) ?></em>"
            <?php elseif($category): ?><em class="italic"><?= htmlspecialchars($category) ?></em>
            <?php else: ?>Semua <em class="italic">Buku</em><?php endif; ?>
          </h1>
          <p id="catalogCount" class="text-[#a09880] mt-2"><?= count($filtered) ?> buku ditemukan</p>
        </div>
        
        <div id="booksGrid">
          <?php if(empty($filtered)): ?>
          <div class="text-center py-20">
            <div class="text-6xl mb-4">📭</div>
            <h3 class="font-['Playfair_Display'] text-2xl font-bold mb-2">Tidak Ditemukan</h3>
            <p class="text-[#a09880]">Coba kata kunci lain atau hapus filter.</p>
            <button onclick="resetCatalog()" class="btn-primary inline-block mt-6 px-8 py-3 rounded-full text-sm font-semibold">Lihat Semua</button>
          </div>
          <?php else: ?>
          <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-5">
            <?php foreach($filtered as $book): ?>
            <div class="book-item group cursor-pointer" onclick="window.location='book_detail.php?id=<?= $book['id'] ?>'">
              <div class="book-cover-wrapper rounded-2xl overflow-hidden mb-3 relative aspect-[3/4]" style="background: <?= $book['cover_color'] ?>">
                <div class="absolute inset-0 flex flex-col justify-end p-4">
                  <div class="font-['Playfair_Display'] font-bold text-white text-base leading-tight mb-1 line-clamp-2"><?= htmlspecialchars($book['title']) ?></div>
                  <div class="text-white/70 text-xs"><?= htmlspecialchars($book['author']) ?></div>
                </div>
                <div class="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition-all duration-300 flex items-center justify-center">
                  <span class="opacity-0 group-hover:opacity-100 transition-all bg-white text-black text-xs font-bold px-3 py-1.5 rounded-full transform translate-y-2 group-hover:translate-y-0">Detail →</span>
                </div>
                <?php if($book['is_new']): ?>
                <div class="absolute top-3 left-3 bg-[#c8a96e] text-black text-[10px] font-bold px-2 py-0.5 rounded-full">BARU</div>
                <?php endif; ?>
              </div>
              <h3 class="font-semibold text-xs mb-1 line-clamp-1"><?= htmlspecialchars($book['title']) ?></h3>
              <p class="text-[#a09880] text-xs mb-2 line-clamp-1"><?= htmlspecialchars($book['author']) ?></p>
              <div class="flex items-center justify-between">
                <span class="text-[#c8a96e] font-bold text-sm"><?= formatRupiah($book['price']) ?></span>
                <div class="flex items-center gap-1">
                  <span class="text-yellow-400 text-xs">★</span>
                  <span class="text-xs text-[#a09880]"><?= $book['rating'] ?></span>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    
    <script>
    let catalogSearchTimeout = null;
    let currentCategory = '<?= htmlspecialchars($category) ?>';
    let currentSearch = '<?= htmlspecialchars($search) ?>';
    let currentSort = '<?= htmlspecialchars($sort) ?>';

    function formatRupiah(num) {
      return 'Rp ' + num.toLocaleString('id-ID').replace(',', '.');
    }

    function escapeHtml(text) {
      const div = document.createElement('div');
      div.textContent = text || '';
      return div.innerHTML;
    }

    function setCategory(cat) {
      currentCategory = cat;
      fetchBooks();
      document.querySelectorAll('#categoryList button').forEach(btn => btn.classList.remove('active'));
      if (cat) {
        document.querySelector(`[data-category="${cat}"]`)?.parentElement?.classList.add('active');
      } else {
        document.querySelector('#categoryList button:first-child')?.classList.add('active');
      }
    }

    function resetCatalog() {
      currentSearch = '';
      currentCategory = '';
      currentSort = 'default';
      document.getElementById('catalogSearch').value = '';
      document.getElementById('catalogSort').value = 'default';
      document.querySelectorAll('#categoryList button').forEach(btn => btn.classList.remove('active'));
      document.querySelector('#categoryList button:first-child')?.classList.add('active');
      fetchBooks();
    }

    function renderBooks(books, count) {
      const grid = document.getElementById('booksGrid');
      const header = document.getElementById('catalogHeader');
      const countEl = document.getElementById('catalogCount');
      
      countEl.textContent = count + ' buku ditemukan';
      
      let titleHtml = 'Semua <em class="italic">Buku</em>';
      if (currentSearch) {
        titleHtml = 'Hasil: "<em class="italic">' + escapeHtml(currentSearch) + '</em>"';
      } else if (currentCategory) {
        titleHtml = '<em class="italic">' + escapeHtml(currentCategory) + '</em>';
      }
      header.innerHTML = '<h1 class="font-[\'Playfair_Display\'] text-5xl font-bold mt-2">' + titleHtml + '</h1><p id="catalogCount" class="text-[#a09880] mt-2">' + count + ' buku ditemukan</p>';
      
      if (books.length === 0) {
        grid.innerHTML = '<div class="text-center py-20"><div class="text-6xl mb-4">📭</div><h3 class="font-[\'Playfair_Display\'] text-2xl font-bold mb-2">Tidak Ditemukan</h3><p class="text-[#a09880]">Coba kata kunci lain atau hapus filter.</p><button onclick="resetCatalog()" class="btn-primary inline-block mt-6 px-8 py-3 rounded-full text-sm font-semibold">Lihat Semua</button></div>';
        return;
      }
      
      grid.innerHTML = '<div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-5">' + 
        books.map(book => `
          <div class="book-item group cursor-pointer" onclick="window.location='book_detail.php?id=${book.id}'">
            <div class="book-cover-wrapper rounded-2xl overflow-hidden mb-3 relative aspect-[3/4]" style="background: ${book.cover_color}">
              <div class="absolute inset-0 flex flex-col justify-end p-4">
                <div class="font-['Playfair_Display'] font-bold text-white text-base leading-tight mb-1 line-clamp-2">${escapeHtml(book.title)}</div>
                <div class="text-white/70 text-xs">${escapeHtml(book.author)}</div>
              </div>
              <div class="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition-all duration-300 flex items-center justify-center">
                <span class="opacity-0 group-hover:opacity-100 transition-all bg-white text-black text-xs font-bold px-3 py-1.5 rounded-full transform translate-y-2 group-hover:translate-y-0">Detail →</span>
              </div>
              ${book.is_new == 1 ? '<div class="absolute top-3 left-3 bg-[#c8a96e] text-black text-[10px] font-bold px-2 py-0.5 rounded-full">BARU</div>' : ''}
            </div>
            <h3 class="font-semibold text-xs mb-1 line-clamp-1">${escapeHtml(book.title)}</h3>
            <p class="text-[#a09880] text-xs mb-2 line-clamp-1">${escapeHtml(book.author)}</p>
            <div class="flex items-center justify-between">
              <span class="text-[#c8a96e] font-bold text-sm">${formatRupiah(parseInt(book.price))}</span>
              <div class="flex items-center gap-1">
                <span class="text-yellow-400 text-xs">★</span>
                <span class="text-xs text-[#a09880]">${book.rating}</span>
              </div>
            </div>
          </div>
        `).join('') + '</div>';
    }

    function fetchBooks() {
      const formData = new FormData();
      formData.append('ajax_catalog', '1');
      formData.append('search', currentSearch);
      formData.append('category', currentCategory);
      formData.append('sort', currentSort);
      
      fetch(window.location.pathname.split('/').pop(), {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          renderBooks(data.books, data.count);
        }
      })
      .catch(err => console.error('Error:', err));
    }

    document.getElementById('catalogSearch').addEventListener('input', function() {
      clearTimeout(catalogSearchTimeout);
      currentSearch = this.value;
      catalogSearchTimeout = setTimeout(fetchBooks, 400);
    });

    document.getElementById('catalogSearch').addEventListener('keypress', function(e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        clearTimeout(catalogSearchTimeout);
        currentSearch = this.value;
        fetchBooks();
      }
    });

    document.getElementById('catalogSort').addEventListener('change', function() {
      currentSort = this.value;
      fetchBooks();
    });
    </script>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
<script src="../assets/js/main.js"></script>
</body>
</html>
