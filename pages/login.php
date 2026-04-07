<?php
session_start();
require_once '../database/config.php';

if (isLoggedIn()) {
  $role = getUser()['role'];
  if ($role === 'admin') header('Location: admin_dashboard.php');
  elseif ($role === 'seller') header('Location: seller_dashboard.php');
  else header('Location: buyer_dashboard.php');
  exit;
}

function isLoggedIn() {
  return isset($_SESSION['user']);
}

function getUser() {
  return $_SESSION['user'] ?? null;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  $role = $_POST['role'] ?? '';

  $stmt = $db->prepare("SELECT id, name, email, password, role, avatar, store_name, bio, joined FROM users WHERE email = ?");
  $stmt->bind_param("s", $email);
  $stmt->execute();
  $result = $stmt->get_result();
  $user = $result->fetch_assoc();

  if ($user && $user['role'] === $role) {
    $passwordValid = password_verify($password, $user['password']) || $password === $user['password'];
    if ($passwordValid) {
      unset($user['password']);
      $_SESSION['user'] = $user;
      if ($role === 'admin') { header('Location: admin_dashboard.php'); exit; }
      elseif ($role === 'seller') { header('Location: seller_dashboard.php'); exit; }
      else { header('Location: buyer_dashboard.php'); exit; }
    }
  }
  $error = 'Email, password, atau role tidak sesuai. Silakan coba lagi.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Login — E-BookStore</title>
  <link rel="stylesheet" href="/ebookstore/assets/css/tailwind.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body class="bg-[#0f0e0b] text-[#e8e0d0] font-['DM_Sans'] min-h-screen flex">

<!-- Left Panel -->
<div class="hidden lg:flex lg:w-1/2 relative overflow-hidden">
  <div class="auth-left-bg absolute inset-0"></div>
  <div class="grain absolute inset-0 opacity-40"></div>
  <div class="relative z-10 flex flex-col justify-between p-12 w-full">
    <a href="../index.php" class="flex items-center gap-3">
      <div class="logo-icon w-10 h-10 rounded-xl flex items-center justify-center text-lg">📚</div>
      <div>
        <div class="font-['Playfair_Display'] font-bold text-xl">E-BookStore</div>
        <div class="text-[#c8a96e] text-[10px] tracking-[0.2em] uppercase">Digital Library</div>
      </div>
    </a>
    <div>
      <h1 class="font-['Playfair_Display'] text-6xl font-black leading-tight mb-6">
        Selamat<br/><em class="italic text-[#c8a96e]">Datang</em><br/>Kembali
      </h1>
      <p class="text-[#a09880] text-lg leading-relaxed max-w-sm">Masuk ke akun Anda dan lanjutkan petualangan membaca yang luar biasa.</p>
      <!-- Demo accounts -->
      <div class="mt-10 space-y-3">
        <div class="text-[#c8a96e] text-xs tracking-[0.2em] uppercase font-semibold mb-4">Akun Demo</div>
        <div class="demo-card p-4 rounded-xl cursor-pointer" onclick="fillDemo('admin@ebookstore.com','admin123','admin')">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-purple-500/20 border border-purple-500/30 flex items-center justify-center text-sm">👑</div>
            <div>
              <div class="font-semibold text-sm">Admin</div>
              <div class="text-[#a09880] text-xs">admin@ebookstore.com / admin123</div>
            </div>
            <div class="ml-auto text-xs text-[#c8a96e]">Klik →</div>
          </div>
        </div>
        <div class="demo-card p-4 rounded-xl cursor-pointer" onclick="fillDemo('seller@ebookstore.com','seller123','seller')">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-emerald-500/20 border border-emerald-500/30 flex items-center justify-center text-sm">🏪</div>
            <div>
              <div class="font-semibold text-sm">Seller</div>
              <div class="text-[#a09880] text-xs">seller@ebookstore.com / seller123</div>
            </div>
            <div class="ml-auto text-xs text-[#c8a96e]">Klik →</div>
          </div>
        </div>
        <div class="demo-card p-4 rounded-xl cursor-pointer" onclick="fillDemo('buyer@ebookstore.com','buyer123','buyer')">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-blue-500/20 border border-blue-500/30 flex items-center justify-center text-sm">🛒</div>
            <div>
              <div class="font-semibold text-sm">Buyer</div>
              <div class="text-[#a09880] text-xs">buyer@ebookstore.com / buyer123</div>
            </div>
            <div class="ml-auto text-xs text-[#c8a96e]">Klik →</div>
          </div>
        </div>
      </div>
    </div>
    <div class="text-[#a09880] text-sm">© <?= date('Y') ?> E-BookStore</div>
  </div>
</div>

<!-- Right Panel - Form -->
<div class="w-full lg:w-1/2 flex items-center justify-center p-8">
  <div class="w-full max-w-md">
    <!-- Mobile Logo -->
    <a href="../index.php" class="lg:hidden flex items-center gap-3 mb-10 justify-center">
      <div class="logo-icon w-10 h-10 rounded-xl flex items-center justify-center text-lg">📚</div>
      <div class="font-['Playfair_Display'] font-bold text-xl">E-BookStore</div>
    </a>

    <h2 class="font-['Playfair_Display'] text-4xl font-bold mb-2">Masuk</h2>
    <p class="text-[#a09880] mb-8">Pilih peran Anda dan masukkan kredensial</p>

    <!-- Role Selector -->
    <div class="role-selector grid grid-cols-3 gap-3 mb-8 p-1.5 rounded-2xl">
      <button type="button" onclick="selectRole('buyer')" id="role-buyer" class="role-btn py-3 rounded-xl text-sm font-semibold transition-all active">
        🛒 Buyer
      </button>
      <button type="button" onclick="selectRole('seller')" id="role-seller" class="role-btn py-3 rounded-xl text-sm font-semibold transition-all">
        🏪 Seller
      </button>
      <button type="button" onclick="selectRole('admin')" id="role-admin" class="role-btn py-3 rounded-xl text-sm font-semibold transition-all">
        👑 Admin
      </button>
    </div>

    <!-- Role Description -->
    <div id="roleDesc" class="role-desc-box p-4 rounded-xl mb-8 text-sm text-[#a09880]">
      <span id="roleDescText">🛒 Sebagai <strong class="text-[#e8e0d0]">Buyer</strong>, Anda bisa menelusuri katalog buku, melakukan pembelian, dan mengelola pesanan.</span>
    </div>

    <?php if($error): ?>
    <div class="error-alert p-4 rounded-xl mb-6 text-sm">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" id="loginForm">
      <input type="hidden" name="role" id="selectedRole" value="buyer"/>

      <div class="form-group mb-5">
        <label class="block text-xs tracking-[0.15em] uppercase text-[#a09880] mb-2 font-medium">Email</label>
        <input type="email" name="email" id="emailInput" required
          class="form-input w-full px-5 py-4 rounded-xl text-sm outline-none transition-all"
          placeholder="nama@email.com"
          value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"/>
      </div>

      <div class="form-group mb-8">
        <label class="block text-xs tracking-[0.15em] uppercase text-[#a09880] mb-2 font-medium">Password</label>
        <div class="relative">
          <input type="password" name="password" id="passwordInput" required
            class="form-input w-full px-5 py-4 rounded-xl text-sm outline-none transition-all pr-12"
            placeholder="••••••••"/>
          <button type="button" onclick="togglePassword()" class="absolute right-4 top-1/2 -translate-y-1/2 text-[#a09880] hover:text-white transition-colors">
            <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
          </button>
        </div>
      </div>

      <button type="submit" class="btn-primary w-full py-4 rounded-xl font-semibold text-sm tracking-wide transition-all">
        Masuk ke Akun
      </button>
    </form>

    <div class="text-center mt-8">
      <span class="text-[#a09880] text-sm">Belum punya akun? </span>
      <a href="register.php" class="text-[#c8a96e] text-sm font-semibold hover:underline">Daftar Sekarang</a>
    </div>

    <!-- Mobile demo -->
    <div class="lg:hidden mt-8 pt-8 border-t border-white/5">
      <div class="text-[#c8a96e] text-xs tracking-[0.2em] uppercase font-semibold mb-4 text-center">Akun Demo</div>
      <div class="grid grid-cols-3 gap-2">
        <button onclick="fillDemo('admin@ebookstore.com','admin123','admin')" class="demo-card-sm p-3 rounded-xl text-center text-xs">
          <div class="text-lg mb-1">👑</div>Admin
        </button>
        <button onclick="fillDemo('seller@ebookstore.com','seller123','seller')" class="demo-card-sm p-3 rounded-xl text-center text-xs">
          <div class="text-lg mb-1">🏪</div>Seller
        </button>
        <button onclick="fillDemo('buyer@ebookstore.com','buyer123','buyer')" class="demo-card-sm p-3 rounded-xl text-center text-xs">
          <div class="text-lg mb-1">🛒</div>Buyer
        </button>
      </div>
    </div>
  </div>
</div>

<script>
const roleDescs = {
  buyer: '🛒 Sebagai <strong style="color:#e8e0d0">Buyer</strong>, Anda bisa menelusuri katalog buku, melakukan pembelian, dan mengelola pesanan.',
  seller: '🏪 Sebagai <strong style="color:#e8e0d0">Seller</strong>, Anda bisa mengelola produk buku, melihat penjualan, dan memantau pendapatan.',
  admin: '👑 Sebagai <strong style="color:#e8e0d0">Admin</strong>, Anda memiliki akses penuh untuk mengelola semua pengguna, produk, dan transaksi.'
};

function selectRole(role) {
  document.getElementById('selectedRole').value = role;
  document.querySelectorAll('.role-btn').forEach(btn => btn.classList.remove('active'));
  document.getElementById('role-' + role).classList.add('active');
  document.getElementById('roleDescText').innerHTML = roleDescs[role];
}

function fillDemo(email, pass, role) {
  document.getElementById('emailInput').value = email;
  document.getElementById('passwordInput').value = pass;
  selectRole(role);
  // Animate
  document.getElementById('loginForm').classList.add('demo-fill-anim');
  setTimeout(() => document.getElementById('loginForm').classList.remove('demo-fill-anim'), 500);
}

function togglePassword() {
  const input = document.getElementById('passwordInput');
  input.type = input.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>
