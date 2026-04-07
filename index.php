<?php
session_start();
require_once 'includes/data.php';
require_once 'includes/functions.php';

$featured_books = array_slice($books, 0, 8);
// $categories is already available from includes/data.php
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>E-BookStore — Toko Buku Digital Terbaik</title>
  <link rel="stylesheet" href="/ebookstore/assets/css/tailwind.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;0,900;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="assets/css/style.css"/>
</head>
<body class="bg-[#0f0e0b] text-[#e8e0d0] font-['DM_Sans']">

<?php include 'includes/navbar.php'; ?>

<!-- HERO -->
<section class="hero-section relative min-h-screen flex items-center overflow-hidden">
  <div class="hero-bg absolute inset-0"></div>
  <div class="grain absolute inset-0 opacity-30"></div>
  <div class="container mx-auto px-6 relative z-10 pt-24">
    <div class="grid lg:grid-cols-2 gap-16 items-center">
      <div class="hero-text">
        <span class="inline-block text-[#c8a96e] text-sm tracking-[0.3em] uppercase mb-6 font-medium">Perpustakaan Digital Premium</span>
        <h1 class="font-['Playfair_Display'] text-6xl lg:text-8xl font-black leading-[0.9] mb-8">
          Dunia <em class="italic text-[#c8a96e]">Buku</em><br/>Ada Di<br/>Genggaman
        </h1>
        <p class="text-[#a09880] text-lg leading-relaxed mb-10 max-w-md">
          Temukan ribuan judul buku digital dari penulis terbaik Indonesia dan dunia. Baca kapan saja, di mana saja.
        </p>
        <div class="mb-10 max-w-md">
          <form action="pages/catalog.php" method="GET" class="relative group">
            <input type="text" name="q" placeholder="Cari judul buku atau penulis..." class="w-full bg-white/5 border border-white/10 focus:border-[#c8a96e]/50 outline-none rounded-2xl py-4 pl-6 pr-14 text-sm transition-all placeholder:text-[#a09880]/50"/>
            <button type="submit" class="absolute right-2 top-1/2 -translate-y-1/2 w-10 h-10 rounded-xl bg-[#c8a96e] text-black flex items-center justify-center hover:bg-[#b8995e] transition-colors">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
            </button>
          </form>
        </div>
        <div class="flex flex-wrap gap-4">
          <a href="pages/catalog.php" class="btn-primary px-8 py-4 rounded-full text-sm font-semibold tracking-wide uppercase">
            Jelajahi Katalog
          </a>
          <a href="pages/login.php" class="btn-secondary px-8 py-4 rounded-full text-sm font-semibold tracking-wide uppercase">
            Mulai Gratis
          </a>
        </div>
        <div class="flex gap-12 mt-16">
          <div>
            <div class="text-4xl font-['Playfair_Display'] font-bold text-[#c8a96e]">10K+</div>
            <div class="text-[#a09880] text-sm mt-1">Judul Buku</div>
          </div>
          <div>
            <div class="text-4xl font-['Playfair_Display'] font-bold text-[#c8a96e]">500+</div>
            <div class="text-[#a09880] text-sm mt-1">Penulis</div>
          </div>
          <div>
            <div class="text-4xl font-['Playfair_Display'] font-bold text-[#c8a96e]">50K+</div>
            <div class="text-[#a09880] text-sm mt-1">Pembaca</div>
          </div>
        </div>
      </div>
      <div class="hero-books hidden lg:block relative">
        <div class="books-float">
          <?php foreach(array_slice($featured_books, 0, 4) as $i => $book): ?>
          <div class="book-card-hero book-<?= $i+1 ?>">
            <div class="book-cover" style="background: <?= $book['cover_color'] ?>">
              <div class="book-spine"></div>
              <div class="book-content">
                <div class="book-title-hero font-['Playfair_Display']"><?= htmlspecialchars($book['title']) ?></div>
                <div class="book-author-hero"><?= htmlspecialchars($book['author']) ?></div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- CATEGORIES -->
<section class="py-24 relative">
  <div class="container mx-auto px-6">
    <div class="flex items-end justify-between mb-14">
      <div>
        <span class="text-[#c8a96e] text-xs tracking-[0.3em] uppercase">Koleksi</span>
        <h2 class="font-['Playfair_Display'] text-5xl font-bold mt-2">Kategori <em class="italic">Pilihan</em></h2>
      </div>
      <a href="pages/catalog.php" class="text-[#c8a96e] text-sm hover:underline tracking-wide">Lihat Semua →</a>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
      <?php
      $cat_icons = ['Novel' => '📖', 'Teknologi' => '💻', 'Bisnis' => '💼', 'Sains' => '🔬', 'Sejarah' => '🏛️', 'Fiksi' => '🌌', 'Self-Help' => '🌱', 'Pendidikan' => '🎓'];
      $cat_colors = ['Novel' => 'from-amber-900/40', 'Teknologi' => 'from-blue-900/40', 'Bisnis' => 'from-emerald-900/40', 'Sains' => 'from-purple-900/40', 'Sejarah' => 'from-red-900/40', 'Fiksi' => 'from-indigo-900/40', 'Self-Help' => 'from-green-900/40', 'Pendidikan' => 'from-orange-900/40'];
      foreach($categories as $cat):
        $icon = $cat_icons[$cat] ?? '📚';
        $color = $cat_colors[$cat] ?? 'from-zinc-900/40';
        $count = count(array_filter($books, fn($b) => $b['category'] === $cat));
      ?>
      <a href="pages/catalog.php?category=<?= urlencode($cat) ?>" class="category-card group relative overflow-hidden rounded-2xl p-6 text-center cursor-pointer bg-gradient-to-b <?= $color ?> to-[#1a1915] border border-white/5 hover:border-[#c8a96e]/30 transition-all duration-300">
        <div class="text-4xl mb-3 group-hover:scale-110 transition-transform duration-300"><?= $icon ?></div>
        <div class="font-semibold text-sm mb-1"><?= $cat ?></div>
        <div class="text-[#a09880] text-xs"><?= $count ?> Buku</div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- FEATURED BOOKS -->
<section class="py-24 bg-[#0a0908]">
  <div class="container mx-auto px-6">
    <div class="flex items-end justify-between mb-14">
      <div>
        <span class="text-[#c8a96e] text-xs tracking-[0.3em] uppercase">Terpopuler</span>
        <h2 class="font-['Playfair_Display'] text-5xl font-bold mt-2">Buku <em class="italic">Unggulan</em></h2>
      </div>
      <a href="pages/catalog.php" class="text-[#c8a96e] text-sm hover:underline tracking-wide">Lihat Semua →</a>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
      <?php foreach($featured_books as $book): ?>
      <div class="book-item group cursor-pointer" onclick="window.location='pages/book_detail.php?id=<?= $book['id'] ?>'">
        <div class="book-cover-wrapper rounded-2xl overflow-hidden mb-4 relative aspect-[3/4]" style="background: <?= $book['cover_color'] ?>">
          <div class="absolute inset-0 flex flex-col justify-end p-5">
            <div class="book-spine-detail"></div>
            <div class="font-['Playfair_Display'] font-bold text-white text-lg leading-tight mb-1"><?= htmlspecialchars($book['title']) ?></div>
            <div class="text-white/70 text-xs"><?= htmlspecialchars($book['author']) ?></div>
          </div>
          <div class="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition-all duration-300 flex items-center justify-center">
            <button class="btn-quick-view opacity-0 group-hover:opacity-100 transition-all duration-300 bg-white text-black text-xs font-bold px-4 py-2 rounded-full transform translate-y-2 group-hover:translate-y-0">
              Lihat Detail
            </button>
          </div>
          <?php if($book['is_new']): ?>
          <div class="absolute top-3 left-3 bg-[#c8a96e] text-black text-xs font-bold px-2 py-1 rounded-full">BARU</div>
          <?php endif; ?>
        </div>
        <div class="px-1">
          <h3 class="font-semibold text-sm mb-1 line-clamp-1"><?= htmlspecialchars($book['title']) ?></h3>
          <p class="text-[#a09880] text-xs mb-2"><?= htmlspecialchars($book['author']) ?></p>
          <div class="flex items-center justify-between">
            <span class="text-[#c8a96e] font-bold text-sm">Rp <?= number_format($book['price'], 0, ',', '.') ?></span>
            <div class="flex items-center gap-1">
              <span class="text-yellow-400 text-xs">★</span>
              <span class="text-xs text-[#a09880]"><?= $book['rating'] ?></span>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CTA BANNER -->
<section class="py-24 relative overflow-hidden">
  <div class="cta-bg absolute inset-0"></div>
  <div class="grain absolute inset-0 opacity-20"></div>
  <div class="container mx-auto px-6 relative z-10 text-center">
    <span class="text-[#c8a96e] text-xs tracking-[0.3em] uppercase">Bergabung Sekarang</span>
    <h2 class="font-['Playfair_Display'] text-6xl font-bold mt-4 mb-6">
      Jadilah Bagian dari<br/><em class="italic text-[#c8a96e]">Komunitas Pembaca</em>
    </h2>
    <p class="text-[#a09880] text-lg mb-10 max-w-xl mx-auto">Daftar gratis dan nikmati akses ke ribuan koleksi buku digital terbaik. Mulai perjalanan literasimu hari ini.</p>
    <div class="flex flex-wrap gap-4 justify-center">
      <a href="pages/login.php" class="btn-primary px-10 py-4 rounded-full font-semibold tracking-wide">Daftar Gratis</a>
      <a href="pages/catalog.php" class="btn-secondary px-10 py-4 rounded-full font-semibold tracking-wide">Lihat Katalog</a>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
<script src="assets/js/main.js"></script>
</body>
</html>
