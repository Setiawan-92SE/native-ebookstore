<?php
$isRoot = !str_contains($_SERVER['PHP_SELF'], '/pages/');
$prefix = $isRoot ? '' : '../';
?>
<footer class="footer-section py-20 border-t border-white/5">
  <div class="container mx-auto px-6">
    <div class="grid grid-cols-1 md:grid-cols-4 gap-12 mb-16">
      <div class="col-span-1 md:col-span-2">
        <div class="flex items-center gap-3 mb-6">
          <div class="logo-icon w-10 h-10 rounded-xl flex items-center justify-center text-lg">📚</div>
          <div>
            <div class="font-['Playfair_Display'] font-bold text-xl">E-BookStore</div>
            <div class="text-[#c8a96e] text-[10px] tracking-[0.2em] uppercase">Digital Library</div>
          </div>
        </div>
        <p class="text-[#a09880] leading-relaxed max-w-sm">Platform e-commerce buku digital terpercaya di Indonesia. Temukan, beli, dan nikmati ribuan koleksi buku terbaik.</p>
      </div>
      <div>
        <h4 class="font-semibold text-sm tracking-wider uppercase mb-5 text-[#c8a96e]">Navigasi</h4>
        <ul class="space-y-3">
          <li><a href="<?= $prefix ?>index.php" class="text-[#a09880] hover:text-white text-sm transition-colors">Beranda</a></li>
          <li><a href="<?= $prefix ?>pages/catalog.php" class="text-[#a09880] hover:text-white text-sm transition-colors">Katalog</a></li>
          <li><a href="<?= $prefix ?>pages/cart.php" class="text-[#a09880] hover:text-white text-sm transition-colors">Keranjang</a></li>
          <li><a href="<?= $prefix ?>pages/login.php" class="text-[#a09880] hover:text-white text-sm transition-colors">Login / Daftar</a></li>
        </ul>
      </div>
      <div>
        <h4 class="font-semibold text-sm tracking-wider uppercase mb-5 text-[#c8a96e]">Akun</h4>
        <ul class="space-y-3">
          <li><a href="<?= $prefix ?>pages/login.php" class="text-[#a09880] hover:text-white text-sm transition-colors">Login Admin</a></li>
          <li><a href="<?= $prefix ?>pages/login.php" class="text-[#a09880] hover:text-white text-sm transition-colors">Login Seller</a></li>
          <li><a href="<?= $prefix ?>pages/login.php" class="text-[#a09880] hover:text-white text-sm transition-colors">Login Buyer</a></li>
          <li><a href="<?= $prefix ?>pages/register.php" class="text-[#a09880] hover:text-white text-sm transition-colors">Daftar Sekarang</a></li>
        </ul>
      </div>
    </div>
    <div class="border-t border-white/5 pt-8 flex flex-col md:flex-row items-center justify-between gap-4">
      <div class="text-[#a09880] text-sm">© <?= date('Y') ?> E-BookStore. Semua hak dilindungi.</div>
      <div class="text-[#a09880] text-sm">Dibuat dengan ❤️ untuk para pecinta buku</div>
    </div>
  </div>
</footer>
