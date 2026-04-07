<?php
session_start();
require_once '../database/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = getUser();
$userId = $user['id'];
$userRole = $user['role'];

if (isset($_POST['ajax_profile'])) {
    header('Content-Type: application/json');
    $type = $_POST['type'] ?? '';
    
    if ($type === 'get_profile') {
        $profile = null;
        $tableExists = $db->query("SHOW TABLES LIKE 'user_profiles'")->num_rows > 0;
        if ($tableExists) {
            $stmt = $db->prepare("SELECT * FROM user_profiles WHERE user_id = ?");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $profile = $row;
                if ($profile['social_media']) {
                    $profile['social_media'] = json_decode($profile['social_media'], true);
                }
            }
        }
        echo json_encode(['success' => true, 'profile' => $profile]);
        exit;
    }
    
    if ($type === 'update_profile') {
        $tableExists = $db->query("SHOW TABLES LIKE 'user_profiles'")->num_rows > 0;
        if (!$tableExists) {
            echo json_encode(['success' => false, 'message' => 'Fitur profil belum tersedia.']);
            exit;
        }
        
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $province = trim($_POST['province'] ?? '');
        $postalCode = trim($_POST['postal_code'] ?? '');
        $dateOfBirth = $_POST['date_of_birth'] ?: null;
        $gender = $_POST['gender'] ?? null;
        $instagram = trim($_POST['instagram'] ?? '');
        $twitter = trim($_POST['twitter'] ?? '');
        $website = trim($_POST['website'] ?? '');
        
        $socialMedia = json_encode([
            'instagram' => $instagram,
            'twitter' => $twitter,
            'website' => $website
        ]);
        
        $stmt = $db->prepare("SELECT id FROM user_profiles WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->fetch_assoc()) {
            $stmt = $db->prepare("UPDATE user_profiles SET phone=?, address=?, city=?, province=?, postal_code=?, date_of_birth=?, gender=?, social_media=? WHERE user_id=?");
            $stmt->bind_param("sssssssss", $phone, $address, $city, $province, $postalCode, $dateOfBirth, $gender, $socialMedia, $userId);
        } else {
            $stmt = $db->prepare("INSERT INTO user_profiles (user_id, phone, address, city, province, postal_code, date_of_birth, gender, social_media) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssssss", $userId, $phone, $address, $city, $province, $postalCode, $dateOfBirth, $gender, $socialMedia);
        }
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Profil berhasil diperbarui!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal memperbarui profil.']);
        }
        exit;
    }
    
    if ($type === 'update_user') {
        $name = trim($_POST['name'] ?? '');
        
        $stmt = $db->prepare("UPDATE users SET name = ? WHERE id = ?");
        $stmt->bind_param("si", $name, $userId);
        
        if ($stmt->execute()) {
            $_SESSION['user']['name'] = $name;
            echo json_encode(['success' => true, 'message' => 'Nama berhasil diperbarui!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal memperbarui nama.']);
        }
        exit;
    }
    
    if ($type === 'update_seller') {
        $storeName = trim($_POST['store_name'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        
        $stmt = $db->prepare("UPDATE users SET store_name = ?, bio = ? WHERE id = ?");
        $stmt->bind_param("ssi", $storeName, $bio, $userId);
        
        if ($stmt->execute()) {
            $_SESSION['user']['store_name'] = $storeName;
            $_SESSION['user']['bio'] = $bio;
            echo json_encode(['success' => true, 'message' => 'Info toko berhasil diperbarui!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal memperbarui info toko.']);
        }
        exit;
    }
    
    if ($type === 'get_ratings') {
        $ratings = [];
        $avgRating = 0;
        $tableExists = $db->query("SHOW TABLES LIKE 'seller_ratings'")->num_rows > 0;
        if ($tableExists) {
            $stmt = $db->prepare("SELECT sr.*, u.name as buyer_name, u.avatar as buyer_avatar 
                                  FROM seller_ratings sr 
                                  JOIN users u ON sr.buyer_id = u.id 
                                  WHERE sr.seller_id = ? 
                                  ORDER BY sr.created_at DESC");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $ratings[] = $row;
            }
            
            if (count($ratings) > 0) {
                $avgRating = array_sum(array_column($ratings, 'rating')) / count($ratings);
            }
        }
        
        echo json_encode(['success' => true, 'ratings' => $ratings, 'average' => round($avgRating, 1)]);
        exit;
    }
    
    echo json_encode(['success' => false, 'message' => 'Unknown action']);
    exit;
}

$profile = null;
$tableExists = $db->query("SHOW TABLES LIKE 'user_profiles'")->num_rows > 0;
if ($tableExists) {
    $stmt = $db->prepare("SELECT * FROM user_profiles WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $profile = $row;
        if ($profile['social_media']) {
            $profile['social_media'] = json_decode($profile['social_media'], true);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Pengaturan Profil — E-BookStore</title>
  <link rel="stylesheet" href="/ebookstore/assets/css/tailwind.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body class="bg-[#0f0e0b] text-[#e8e0d0] font-['DM_Sans']">
<?php include '../includes/navbar.php'; ?>

<div class="pt-24 pb-20">
  <div class="container mx-auto px-6 max-w-4xl">

    <!-- Header -->
    <div class="mb-8">
      <div class="flex items-center gap-4 mb-4">
        <a href="<?php 
          if ($userRole === 'admin') echo 'admin_dashboard.php';
          elseif ($userRole === 'seller') echo 'seller_dashboard.php';
          else echo 'buyer_dashboard.php';
        ?>" class="w-10 h-10 rounded-xl bg-white/5 hover:bg-white/10 flex items-center justify-center transition-all">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        </a>
        <span class="text-[#c8a96e] text-xs tracking-[0.3em] uppercase">Pengaturan</span>
      </div>
      <h1 class="font-['Playfair_Display'] text-4xl font-bold">Profil <em class="italic">Saya</em></h1>
    </div>

    <div id="toastContainer"></div>

    <!-- Tabs -->
    <div class="flex gap-2 mb-8 border-b border-white/10 pb-4">
      <button onclick="switchTab('profile')" id="tab-profile" class="tab-btn active px-6 py-3 rounded-xl text-sm font-semibold transition-all">Profil</button>
      <?php if ($userRole === 'seller'): ?>
      <button onclick="switchTab('store')" id="tab-store" class="tab-btn px-6 py-3 rounded-xl text-sm font-semibold transition-all">Info Toko</button>
      <button onclick="switchTab('reviews')" id="tab-reviews" class="tab-btn px-6 py-3 rounded-xl text-sm font-semibold transition-all">Review <span id="reviewsCount" class="ml-1 px-2 py-0.5 rounded-full text-xs bg-[#c8a96e]/20 text-[#c8a96e]">0</span></button>
      <?php endif; ?>
      <button onclick="switchTab('account')" id="tab-account" class="tab-btn px-6 py-3 rounded-xl text-sm font-semibold transition-all">Akun</button>
    </div>

    <!-- Tab: Profil -->
    <div id="panel-profile" class="tab-panel">
      <div class="dashboard-card p-8 rounded-2xl">
        <h2 class="font-['Playfair_Display'] text-2xl font-bold mb-6">Informasi <em class="italic">Pribadi</em></h2>
        <form id="profileForm">
          <div class="grid md:grid-cols-2 gap-6">
            <div>
              <label class="form-label">Nama Lengkap</label>
              <input type="text" name="name" id="inputName" value="<?= htmlspecialchars($user['name']) ?>" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none" placeholder="Nama lengkap"/>
            </div>
            <div>
              <label class="form-label">Email</label>
              <input type="email" value="<?= htmlspecialchars($user['email']) ?>" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none bg-white/5 cursor-not-allowed" disabled/>
              <p class="text-xs text-[#a09880] mt-1">Email tidak dapat diubah</p>
            </div>
            <div>
              <label class="form-label">No. Telepon</label>
              <input type="tel" name="phone" id="inputPhone" value="<?= htmlspecialchars($profile['phone'] ?? '') ?>" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none" placeholder="08xxxxxxxxxx"/>
            </div>
            <div>
              <label class="form-label">Tanggal Lahir</label>
              <input type="date" name="date_of_birth" id="inputDOB" value="<?= htmlspecialchars($profile['date_of_birth'] ?? '') ?>" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none"/>
            </div>
            <div>
              <label class="form-label">Jenis Kelamin</label>
              <select name="gender" id="inputGender" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none">
                <option value="">Pilih</option>
                <option value="male" <?= ($profile['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Laki-laki</option>
                <option value="female" <?= ($profile['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Perempuan</option>
                <option value="other" <?= ($profile['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Lainnya</option>
              </select>
            </div>
          </div>
          
          <h3 class="font-semibold mt-8 mb-4">Alamat</h3>
          <div class="grid md:grid-cols-2 gap-6">
            <div class="md:col-span-2">
              <label class="form-label">Alamat</label>
              <textarea name="address" id="inputAddress" rows="2" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none resize-none" placeholder="Jl. nama jalan, nomor rumah"><?= htmlspecialchars($profile['address'] ?? '') ?></textarea>
            </div>
            <div>
              <label class="form-label">Kota</label>
              <input type="text" name="city" id="inputCity" value="<?= htmlspecialchars($profile['city'] ?? '') ?>" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none" placeholder="Nama kota"/>
            </div>
            <div>
              <label class="form-label">Provinsi</label>
              <input type="text" name="province" id="inputProvince" value="<?= htmlspecialchars($profile['province'] ?? '') ?>" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none" placeholder="Nama provinsi"/>
            </div>
            <div>
              <label class="form-label">Kode Pos</label>
              <input type="text" name="postal_code" id="inputPostal" value="<?= htmlspecialchars($profile['postal_code'] ?? '') ?>" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none" placeholder="12345"/>
            </div>
          </div>

          <h3 class="font-semibold mt-8 mb-4">Media Sosial</h3>
          <div class="grid md:grid-cols-3 gap-6">
            <div>
              <label class="form-label flex items-center gap-2">
                <span class="text-pink-400">Instagram</span>
              </label>
              <input type="text" name="instagram" id="inputInstagram" value="<?= htmlspecialchars($profile['social_media']['instagram'] ?? '') ?>" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none" placeholder="@username"/>
            </div>
            <div>
              <label class="form-label flex items-center gap-2">
                <span class="text-blue-400">Twitter</span>
              </label>
              <input type="text" name="twitter" id="inputTwitter" value="<?= htmlspecialchars($profile['social_media']['twitter'] ?? '') ?>" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none" placeholder="@username"/>
            </div>
            <div>
              <label class="form-label">Website</label>
              <input type="url" name="website" id="inputWebsite" value="<?= htmlspecialchars($profile['social_media']['website'] ?? '') ?>" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none" placeholder="https://..."/>
            </div>
          </div>

          <button type="submit" class="btn-primary px-8 py-3.5 rounded-xl font-semibold mt-8">Simpan Perubahan</button>
        </form>
      </div>
    </div>

    <!-- Tab: Info Toko (Seller Only) -->
    <?php if ($userRole === 'seller'): ?>
    <div id="panel-store" class="tab-panel hidden">
      <div class="dashboard-card p-8 rounded-2xl">
        <h2 class="font-['Playfair_Display'] text-2xl font-bold mb-6">Informasi <em class="italic">Toko</em></h2>
        <form id="storeForm">
          <div class="mb-6">
            <label class="form-label">Nama Toko</label>
            <input type="text" name="store_name" id="inputStoreName" value="<?= htmlspecialchars($user['store_name'] ?? '') ?>" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none" placeholder="Nama toko Anda"/>
          </div>
          <div class="mb-6">
            <label class="form-label">Deskripsi Toko</label>
            <textarea name="bio" id="inputBio" rows="5" class="form-input w-full px-4 py-3 rounded-xl text-sm outline-none resize-none" placeholder="Ceritakan tentang toko Anda..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
          </div>
          <button type="submit" class="btn-primary px-8 py-3.5 rounded-xl font-semibold">Simpan Perubahan</button>
        </form>
      </div>
    </div>

    <!-- Tab: Reviews (Seller Only) -->
    <div id="panel-reviews" class="tab-panel hidden">
      <div class="dashboard-card p-8 rounded-2xl">
        <div class="flex items-center justify-between mb-6">
          <h2 class="font-['Playfair_Display'] text-2xl font-bold">Ulasan <em class="italic">Pembeli</em></h2>
          <div id="avgRatingDisplay" class="flex items-center gap-2 bg-[#c8a96e]/10 px-4 py-2 rounded-xl">
            <span class="text-2xl font-bold text-[#c8a96e]" id="avgRating">0.0</span>
            <div class="flex">
              <?php for($i=1;$i<=5;$i++): ?>
              <span class="text-yellow-400 text-sm">★</span>
              <?php endfor; ?>
            </div>
          </div>
        </div>
        <div id="reviewsList" class="space-y-4">
          <div class="text-center py-8 text-[#a09880]">Memuat ulasan...</div>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Tab: Akun -->
    <div id="panel-account" class="tab-panel hidden">
      <div class="dashboard-card p-8 rounded-2xl">
        <h2 class="font-['Playfair_Display'] text-2xl font-bold mb-6">Pengaturan <em class="italic">Akun</em></h2>
        <div class="space-y-6">
          <div class="flex items-center justify-between p-4 bg-white/5 rounded-xl">
            <div>
              <div class="font-semibold">Role Akun</div>
              <div class="text-[#a09880] text-sm capitalize"><?= $userRole ?></div>
            </div>
            <span class="role-pill role-<?= $userRole ?> px-4 py-2 rounded-full text-sm font-semibold">
              <?= ucfirst($userRole) ?>
            </span>
          </div>
          <div class="flex items-center justify-between p-4 bg-white/5 rounded-xl">
            <div>
              <div class="font-semibold">Member Sejak</div>
              <div class="text-[#a09880] text-sm"><?= date('d F Y', strtotime($user['joined'])) ?></div>
            </div>
            <span class="text-2xl">📅</span>
          </div>
          <div class="flex items-center justify-between p-4 bg-white/5 rounded-xl">
            <div>
              <div class="font-semibold">Status Akun</div>
              <div class="text-[#a09880] text-sm">Aktif</div>
            </div>
            <span class="text-2xl">✅</span>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>

<style>
.tab-btn { background: rgba(255,255,255,0.05); color: #a09880; }
.tab-btn:hover { background: rgba(255,255,255,0.1); color: #e8e0d0; }
.tab-btn.active { background: #c8a96e; color: #0f0e0b; }
.tab-panel { animation: fadeIn 0.3s ease; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
</style>

<?php include '../includes/footer.php'; ?>
<script>
function showToast(message, type) {
  const toast = document.createElement('div');
  toast.className = `fixed bottom-4 right-4 px-6 py-3 rounded-xl text-sm font-semibold z-[300] ${type === 'success' ? 'bg-green-500/90 text-white' : 'bg-red-500/90 text-white'}`;
  toast.textContent = (type === 'success' ? '✅' : '⚠️') + ' ' + message;
  document.body.appendChild(toast);
  setTimeout(() => toast.remove(), 3000);
}

function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = text || '';
  return div.innerHTML;
}

function switchTab(tab) {
  document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
  document.querySelectorAll('.tab-panel').forEach(panel => panel.classList.add('hidden'));
  document.getElementById('tab-' + tab)?.classList.add('active');
  document.getElementById('panel-' + tab)?.classList.remove('hidden');
  
  if (tab === 'reviews') {
    loadReviews();
  }
}

function loadReviews() {
  const formData = new FormData();
  formData.append('ajax_profile', '1');
  formData.append('type', 'get_ratings');
  
  fetch(window.location.pathname.split('/').pop(), {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      document.getElementById('avgRating').textContent = data.average;
      document.getElementById('reviewsCount').textContent = data.ratings.length;
      
      const list = document.getElementById('reviewsList');
      if (data.ratings.length === 0) {
        list.innerHTML = '<div class="text-center py-8 text-[#a09880]">Belum ada ulasan.</div>';
        return;
      }
      
      list.innerHTML = data.ratings.map(r => `
        <div class="p-4 bg-white/5 rounded-xl">
          <div class="flex items-center gap-3 mb-3">
            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-[#c8a96e] to-[#a07840] flex items-center justify-center text-black font-bold">
              ${(r.buyer_name || 'U').charAt(0).toUpperCase()}
            </div>
            <div>
              <div class="font-semibold text-sm">${escapeHtml(r.buyer_name)}</div>
              <div class="flex items-center gap-2">
                <div class="flex">
                  ${[1,2,3,4,5].map(i => `<span class="text-${i <= r.rating ? 'yellow' : '[#a09880]'}-400 text-xs">★</span>`).join('')}
                </div>
                <span class="text-[#a09880] text-xs">${new Date(r.created_at).toLocaleDateString('id-ID', {day:'numeric',month:'short',year:'numeric'})}</span>
              </div>
            </div>
          </div>
          ${r.comment ? `<p class="text-sm text-[#a09880] leading-relaxed">${escapeHtml(r.comment)}</p>` : '<p class="text-sm text-[#a09880] italic">Tanpa komentar</p>'}
        </div>
      `).join('');
    }
  })
  .catch(err => console.error(err));
}

document.getElementById('profileForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const btn = this.querySelector('button[type="submit"]');
  const originalText = btn.textContent;
  btn.disabled = true;
  btn.textContent = 'Menyimpan...';
  
  const formData = new FormData();
  formData.append('ajax_profile', '1');
  formData.append('type', 'update_profile');
  formData.append('name', document.getElementById('inputName').value);
  formData.append('phone', document.getElementById('inputPhone').value);
  formData.append('date_of_birth', document.getElementById('inputDOB').value);
  formData.append('gender', document.getElementById('inputGender').value);
  formData.append('address', document.getElementById('inputAddress').value);
  formData.append('city', document.getElementById('inputCity').value);
  formData.append('province', document.getElementById('inputProvince').value);
  formData.append('postal_code', document.getElementById('inputPostal').value);
  formData.append('instagram', document.getElementById('inputInstagram').value);
  formData.append('twitter', document.getElementById('inputTwitter').value);
  formData.append('website', document.getElementById('inputWebsite').value);
  
  fetch(window.location.pathname.split('/').pop(), {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    showToast(data.message, data.success ? 'success' : 'error');
  })
  .catch(err => { console.error(err); showToast('Terjadi kesalahan', 'error'); })
  .finally(() => {
    btn.disabled = false;
    btn.textContent = originalText;
  });
});

document.getElementById('storeForm')?.addEventListener('submit', function(e) {
  e.preventDefault();
  const btn = this.querySelector('button[type="submit"]');
  const originalText = btn.textContent;
  btn.disabled = true;
  btn.textContent = 'Menyimpan...';
  
  const formData = new FormData();
  formData.append('ajax_profile', '1');
  formData.append('type', 'update_seller');
  formData.append('store_name', document.getElementById('inputStoreName').value);
  formData.append('bio', document.getElementById('inputBio').value);
  
  fetch(window.location.pathname.split('/').pop(), {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    showToast(data.message, data.success ? 'success' : 'error');
  })
  .catch(err => { console.error(err); showToast('Terjadi kesalahan', 'error'); })
  .finally(() => {
    btn.disabled = false;
    btn.textContent = originalText;
  });
});
</script>
<script src="../assets/js/main.js"></script>
</body>
</html>
