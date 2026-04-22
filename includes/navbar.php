<?php
$cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'qty')) : 0;
$user = $_SESSION['user'] ?? null;
$isRoot = !str_contains($_SERVER['PHP_SELF'], '/pages/');
$prefix = $isRoot ? '' : '../';
?>
<nav class="nav-bar fixed top-0 left-0 right-0 z-50 px-6 py-4">
  <div class="container mx-auto flex items-center justify-between">
    <!-- Logo -->
    <a href="<?= $prefix ?>index.php" class="flex items-center gap-3 group">
      <div class="logo-icon w-10 h-10 rounded-xl flex items-center justify-center text-lg">📚</div>
      <div>
        <div class="font-['Playfair_Display'] font-bold text-xl text-[#e8e0d0] leading-none">E-BookStore</div>
        <div class="text-[#c8a96e] text-[10px] tracking-[0.2em] uppercase">Digital Library</div>
      </div>
    </a>

    <!-- Desktop Nav -->
    <div class="hidden md:flex items-center gap-8">
      <a href="<?= $prefix ?>index.php" class="nav-link text-sm text-[#a09880] hover:text-[#e8e0d0] transition-colors">Beranda</a>
      <?php if(!$user || $user['role'] === 'buyer'): ?>
      <a href="<?= $prefix ?>pages/catalog.php" class="nav-link text-sm text-[#a09880] hover:text-[#e8e0d0] transition-colors">Katalog</a>
      <?php endif; ?>
      <?php if($user && $user['role'] === 'seller'): ?>
      <a href="<?= $prefix ?>pages/seller_dashboard.php" class="nav-link text-sm text-[#a09880] hover:text-[#e8e0d0] transition-colors">Dashboard Seller</a>
      <?php elseif($user && $user['role'] === 'admin'): ?>
      <a href="<?= $prefix ?>pages/admin_dashboard.php" class="nav-link text-sm text-[#a09880] hover:text-[#e8e0d0] transition-colors">Admin Panel</a>
      <?php elseif($user && $user['role'] === 'buyer'): ?>
      <a href="<?= $prefix ?>pages/buyer_dashboard.php" class="nav-link text-sm text-[#a09880] hover:text-[#e8e0d0] transition-colors">Pesanan Saya</a>
      <?php endif; ?>
    </div>

    <!-- Right Actions -->
    <div class="flex items-center gap-4">
      <!-- Search -->
      <button onclick="toggleSearch()" class="nav-icon-btn w-9 h-9 rounded-full flex items-center justify-center text-[#a09880] hover:text-white transition-colors">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
      </button>

      <!-- Cart (only for buyers) -->
      <?php if(!$user || $user['role'] === 'buyer'): ?>
      <a href="<?= $prefix ?>pages/cart.php" class="nav-icon-btn relative w-9 h-9 rounded-full flex items-center justify-center text-[#a09880] hover:text-white transition-colors">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
        <?php if($cartCount > 0): ?>
        <span class="cart-badge absolute -top-1 -right-1 w-4 h-4 rounded-full bg-[#c8a96e] text-black text-[10px] font-bold flex items-center justify-center"><?= $cartCount ?></span>
        <?php endif; ?>
      </a>
      <?php endif; ?>

      <!-- User / Login -->
      <?php if($user): ?>
      <div class="relative user-dropdown-wrapper">
        <button onclick="toggleUserMenu()" class="user-avatar flex items-center gap-2 rounded-full px-3 py-1.5 border border-white/10 hover:border-[#c8a96e]/50 transition-all">
          <div class="w-7 h-7 rounded-full bg-gradient-to-br from-[#c8a96e] to-[#a07840] flex items-center justify-center text-black text-xs font-bold">
            <?= strtoupper(substr($user['name'], 0, 1)) ?>
          </div>
          <span class="text-sm text-[#e8e0d0] hidden sm:block"><?= htmlspecialchars($user['name']) ?></span>
          <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 text-[#a09880]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div id="userDropdown" class="user-dropdown hidden absolute right-0 top-full mt-2 w-48 rounded-2xl overflow-hidden shadow-xl z-50">
          <div class="px-4 py-3 border-b border-white/5">
            <div class="text-xs text-[#a09880]">Login sebagai</div>
            <div class="font-semibold text-sm mt-0.5"><?= htmlspecialchars($user['name']) ?></div>
            <div class="role-badge inline-block text-xs px-2 py-0.5 rounded-full mt-1">
              <?= ucfirst($user['role']) ?>
            </div>
          </div>
          <?php if($user['role'] === 'admin'): ?>
          <a href="<?= $prefix ?>pages/admin_dashboard.php" class="dropdown-item block px-4 py-2.5 text-sm hover:bg-white/5 transition-colors">Admin Panel</a>
          <?php elseif($user['role'] === 'seller'): ?>
          <a href="<?= $prefix ?>pages/seller_dashboard.php" class="dropdown-item block px-4 py-2.5 text-sm hover:bg-white/5 transition-colors">Dashboard Seller</a>
          <?php else: ?>
          <a href="<?= $prefix ?>pages/buyer_dashboard.php" class="dropdown-item block px-4 py-2.5 text-sm hover:bg-white/5 transition-colors">Pesanan Saya</a>
          <?php endif; ?>
          <a href="<?= $prefix ?>pages/profile.php" class="dropdown-item block px-4 py-2.5 text-sm hover:bg-white/5 transition-colors">⚙️ Pengaturan Profil</a>
          <a href="<?= $prefix ?>pages/logout.php" class="dropdown-item block px-4 py-2.5 text-sm text-red-400 hover:bg-white/5 transition-colors border-t border-white/5">Keluar</a>
        </div>
      </div>
      <?php else: ?>
      <a href="<?= $prefix ?>pages/login.php" class="btn-primary px-5 py-2 rounded-full text-sm font-semibold">Masuk</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<!-- Search Overlay -->
<div id="searchOverlay" class="search-overlay fixed inset-0 z-[100] hidden items-center justify-center">
  <div class="absolute inset-0 bg-black/80 backdrop-blur-sm" onclick="toggleSearch()"></div>
  <div class="relative w-full max-w-2xl mx-6">
    <form action="<?= $prefix ?>pages/catalog.php" method="GET" class="search-form flex items-center rounded-2xl overflow-hidden">
      <input type="text" name="q" placeholder="Cari judul buku, penulis..." class="search-input flex-1 px-6 py-5 text-lg bg-transparent outline-none" autofocus/>
      <button type="submit" class="px-6 py-5 text-[#c8a96e]">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
      </button>
    </form>
  </div>
</div>