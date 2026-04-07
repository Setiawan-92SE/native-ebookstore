<?php
session_start();
require_once '../database/config.php';

if (isLoggedIn()) { header('Location: ../index.php'); exit; }

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  $role = $_POST['role'] ?? 'buyer';

  $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
  $stmt->bind_param("s", $email);
  $stmt->execute();
  $result = $stmt->get_result();
  if ($result->fetch_assoc()) {
    $error = 'Email sudah terdaftar. Gunakan email lain atau login.';
  } elseif (strlen($password) < 6) {
    $error = 'Password minimal 6 karakter.';
  } else {
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $avatar = strtoupper(substr($name, 0, 1));
    $joined = date('Y-m-d');
    
    $stmt = $db->prepare("INSERT INTO users (name, email, password, role, avatar, joined) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $name, $email, $hashedPassword, $role, $avatar, $joined);
    
    if ($stmt->execute()) {
      $userId = $db->insert_id;
      $_SESSION['user'] = [
        'id' => $userId,
        'name' => $name,
        'email' => $email,
        'role' => $role,
        'avatar' => $avatar,
        'joined' => $joined
      ];
      $success = 'Akun berhasil dibuat! Mengalihkan...';
      header("Refresh: 1.5; url=" . ($role === 'seller' ? 'seller_dashboard.php' : 'buyer_dashboard.php'));
    } else {
      $error = 'Terjadi kesalahan. Silakan coba lagi.';
    }
  }
}

function isLoggedIn() {
  return isset($_SESSION['user']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Daftar — E-BookStore</title>
  <link rel="stylesheet" href="/ebookstore/assets/css/tailwind.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body class="bg-[#0f0e0b] text-[#e8e0d0] font-['DM_Sans'] min-h-screen flex items-center justify-center py-12 px-6">

<div class="w-full max-w-lg">
  <a href="../index.php" class="flex items-center gap-3 mb-10 justify-center">
    <div class="logo-icon w-10 h-10 rounded-xl flex items-center justify-center text-lg">📚</div>
    <div class="font-['Playfair_Display'] font-bold text-xl">E-BookStore</div>
  </a>

  <div class="auth-card p-8 rounded-3xl">
    <h2 class="font-['Playfair_Display'] text-4xl font-bold mb-2">Buat Akun</h2>
    <p class="text-[#a09880] mb-8">Bergabung dan mulai petualangan literasimu</p>

    <?php if($error): ?>
    <div class="error-alert p-4 rounded-xl mb-6 text-sm">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if($success): ?>
    <div class="success-alert p-4 rounded-xl mb-6 text-sm">✅ <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST">
      <!-- Role Selection -->
      <div class="mb-6">
        <label class="block text-xs tracking-[0.15em] uppercase text-[#a09880] mb-3 font-medium">Daftar Sebagai</label>
        <div class="grid grid-cols-2 gap-3">
          <label class="role-radio-label cursor-pointer">
            <input type="radio" name="role" value="buyer" class="sr-only" checked/>
            <div class="role-radio-card p-4 rounded-xl border border-white/10 text-center transition-all hover:border-[#c8a96e]/30">
              <div class="text-2xl mb-2">🛒</div>
              <div class="font-semibold text-sm">Pembeli</div>
              <div class="text-[#a09880] text-xs mt-1">Beli & baca buku</div>
            </div>
          </label>
          <label class="role-radio-label cursor-pointer">
            <input type="radio" name="role" value="seller" class="sr-only"/>
            <div class="role-radio-card p-4 rounded-xl border border-white/10 text-center transition-all hover:border-[#c8a96e]/30">
              <div class="text-2xl mb-2">🏪</div>
              <div class="font-semibold text-sm">Penjual</div>
              <div class="text-[#a09880] text-xs mt-1">Jual buku digital</div>
            </div>
          </label>
        </div>
      </div>

      <div class="form-group mb-5">
        <label class="block text-xs tracking-[0.15em] uppercase text-[#a09880] mb-2 font-medium">Nama Lengkap</label>
        <input type="text" name="name" required class="form-input w-full px-5 py-4 rounded-xl text-sm outline-none" placeholder="Nama Anda" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"/>
      </div>

      <div class="form-group mb-5">
        <label class="block text-xs tracking-[0.15em] uppercase text-[#a09880] mb-2 font-medium">Email</label>
        <input type="email" name="email" required class="form-input w-full px-5 py-4 rounded-xl text-sm outline-none" placeholder="nama@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"/>
      </div>

      <div class="form-group mb-8">
        <label class="block text-xs tracking-[0.15em] uppercase text-[#a09880] mb-2 font-medium">Password</label>
        <input type="password" name="password" required class="form-input w-full px-5 py-4 rounded-xl text-sm outline-none" placeholder="Min. 6 karakter"/>
      </div>

      <button type="submit" class="btn-primary w-full py-4 rounded-xl font-semibold text-sm">Buat Akun Gratis</button>
    </form>

    <div class="text-center mt-6">
      <span class="text-[#a09880] text-sm">Sudah punya akun? </span>
      <a href="login.php" class="text-[#c8a96e] text-sm font-semibold hover:underline">Masuk</a>
    </div>
  </div>
</div>

<script>
// Handle role radio styling
document.querySelectorAll('.role-radio-label input').forEach(input => {
  input.addEventListener('change', () => {
    document.querySelectorAll('.role-radio-card').forEach(card => {
      card.style.borderColor = 'rgba(255,255,255,0.1)';
      card.style.background = 'transparent';
    });
    if (input.checked) {
      const card = input.nextElementSibling;
      card.style.borderColor = 'rgba(200,169,110,0.5)';
      card.style.background = 'rgba(200,169,110,0.05)';
    }
  });
  if (input.checked) {
    const card = input.nextElementSibling;
    card.style.borderColor = 'rgba(200,169,110,0.5)';
    card.style.background = 'rgba(200,169,110,0.05)';
  }
});
</script>
</body>
</html>
