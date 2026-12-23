<?php

if (!isset($_SESSION['user_logged_in'])) {
  header("Location: index.php?sayfa=Giris");
  exit();
}

if (!isset($db)) {
  include __DIR__ . '/../dbconn.php';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bilgi_guncelle'])) {
  $yeni_universite = htmlspecialchars($_POST['universite']);
  if ($yeni_universite === 'Diğer' && !empty($_POST['universite_diger'])) {
    $yeni_universite = htmlspecialchars($_POST['universite_diger']);
  }

  $yeni_bolum = htmlspecialchars($_POST['bolum']);
  if ($yeni_bolum === 'Diğer' && !empty($_POST['bolum_diger'])) {
    $yeni_bolum = htmlspecialchars($_POST['bolum_diger']);
  }

  if ($yeni_universite !== 'Diğer' && $yeni_bolum !== 'Diğer') {
    $guncelle = $db->prepare("UPDATE kullanicilar SET universite = ?, bolum = ? WHERE id = ?");
    $guncelle->execute([$yeni_universite, $yeni_bolum, $_SESSION['user_id']]);
  }
}
$stmt = $db->prepare("SELECT * FROM kullanicilar WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$kullanici = $stmt->fetch(PDO::FETCH_ASSOC);

$isim       = $kullanici['ad'] . ' ' . $kullanici['soyad'];
$email      = $kullanici['eposta'];
$tarih      = $kullanici['kayit_tarihi'];
$universite = !empty($kullanici['universite']) ? $kullanici['universite'] : "Belirtilmedi";
$bolum      = !empty($kullanici['bolum']) ? $kullanici['bolum'] : "Belirtilmedi";
include __DIR__ . '/../listeler.php';
?>

<section class="profile-page">
  <div class="profile-container">
    <h1>👩‍🎓 Merhaba, <?php echo htmlspecialchars($isim); ?>!</h1>
    <p class="profile-subtitle">Hesap bilgilerini aşağıda görebilirsin.</p>

    <div class="profile-card">
      <div class="profile-photo-block">
        <img src="images/profile.png" alt="Profil Fotoğrafı" class="profile-img">
        <button type="button" class="btn-mini" onclick="document.getElementById('duzenle-form').style.display='block';">✏️ Düzenle</button>
      </div>

      <div class="profile-info">
        <p><strong>📧 E-posta:</strong> <?php echo htmlspecialchars($email); ?></p>
        <p><strong>🏫 Üniversite:</strong> <?php echo htmlspecialchars($universite); ?></p>
<p><strong>🔬 Bölüm:</strong> <?php echo htmlspecialchars($bolum); ?></p>
        <p><strong>📅 Kayıt Tarihi:</strong> <?php echo $tarih; ?></p>
      </div>
    </div>

    <div class="profile-edit" id="duzenle-form" style="display:none;">
      <h3>Bilgilerini Güncelle</h3>
      <form method="POST" action="">
        <select id="universite" name="universite" required>
          <option value="<?php echo htmlspecialchars($universite); ?>" selected><?php echo htmlspecialchars($universite); ?></option>
          <?php foreach ($universiteler as $u): ?>
            <option value="<?php echo htmlspecialchars($u); ?>"><?php echo htmlspecialchars($u); ?></option>
          <?php endforeach; ?>
        </select>
        <input type="text" id="universite_diger" name="universite_diger" placeholder="Üniversitenizi yazın" style="display:none;">

        <select id="bolum" name="bolum" required>
          <option value="<?php echo htmlspecialchars($bolum); ?>" selected><?php echo htmlspecialchars($bolum); ?></option>
          <?php foreach ($bolumler as $b): ?>
            <option value="<?php echo htmlspecialchars($b); ?>"><?php echo htmlspecialchars($b); ?></option>
          <?php endforeach; ?>
        </select>
        <input type="text" id="bolum_diger" name="bolum_diger" placeholder="Bölümünüzü yazın" style="display:none;">

        <button type="submit" name="bilgi_guncelle">Kaydet</button>
      </form>
    </div>
    <script>
      document.getElementById('universite').addEventListener('change', function() {
        const digerAlani = document.getElementById('universite_diger');
        const digerSecildi = (this.value === 'Diğer');
        digerAlani.style.display = digerSecildi ? 'block' : 'none';
        digerAlani.required = digerSecildi;
      });
      document.getElementById('bolum').addEventListener('change', function() {
        const digerAlani = document.getElementById('bolum_diger');
        const digerSecildi = (this.value === 'Diğer');
        digerAlani.style.display = digerSecildi ? 'block' : 'none';
        digerAlani.required = digerSecildi;
      });
    </script>

    <div class="profile-actions">
      <a href="index.php?sayfa=Upload" class="btn primary">📤 Yeni Not Yükle</a>
      <a href="index.php?sayfa=Notlar" class="btn secondary">📚 Notlara Göz At</a>
      <a href="index.php?sayfa=Cikis" class="btn logout">🚪 Çıkış Yap</a>
    </div>
  </div>
</section>