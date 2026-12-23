<?php
include __DIR__ . '/../dbconn.php';

$arama = trim($_GET['arama'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['yorum_ekle'])) {
  $not_id = (int) $_POST['not_id'];
  $yorum_metni = trim($_POST['yorum']);

  if ($yorum_metni !== '') {
    $ekle = $db->prepare("INSERT INTO yorumlar (not_id, kullanici_id, yorum, yorum_tarihi) VALUES (?, ?, ?, NOW())");
    $ekle->execute([$not_id, $_SESSION['user_id'], $yorum_metni]);
  }

  header("Location: index.php?sayfa=Notlar");
  exit();
}

$sql = "SELECT n.*, CONCAT(k.ad, ' ', k.soyad) AS ad_soyad FROM notlar n 
        LEFT JOIN kullanicilar k ON n.kullanici_id = k.id";

if ($arama !== '') {
  $sql .= " WHERE n.ders_adi LIKE :arama OR n.hoca_adi LIKE :arama";
}

$sql .= " ORDER BY n.id DESC";

$sorgu = $db->prepare($sql);

if ($arama !== '') {
  $sorgu->bindValue(':arama', '%' . $arama . '%');
}

$sorgu->execute();
$notlar = $sorgu->fetchAll(PDO::FETCH_ASSOC);

$yorum_sorgu = $db->query("SELECT y.*, CONCAT(k.ad, ' ', k.soyad) AS yorum_yazan 
                            FROM yorumlar y 
                            LEFT JOIN kullanicilar k ON y.kullanici_id = k.id 
                            ORDER BY y.yorum_tarihi ASC");
$tum_yorumlar = $yorum_sorgu->fetchAll(PDO::FETCH_ASSOC);

$yorumlar_by_not = [];
foreach ($tum_yorumlar as $yorum) {
  $yorumlar_by_not[$yorum['not_id']][] = $yorum;
}
?>

<section class="notes-page">
  <h1 class="page-title">📘 Ders Notları</h1>
  <p class="page-subtitle">İhtiyacın olan ders notlarını ara, incele ve kolayca indir.</p>

  <form class="search-box" method="GET" action="index.php">
    <input type="hidden" name="sayfa" value="Notlar">
    <input type="text" name="arama" placeholder="Ders adı veya hoca adı ara..." value="<?php echo htmlspecialchars($arama ?? ''); ?>">
    <button type="submit" class="btn-search">Ara</button>
  </form>

  <div class="note-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 20px;">
    <?php foreach ($notlar as $not): ?>
      <div class="note-card" style="min-height: 450px; padding: 20px;">

        <div class="note-header">
          <span class="note-tag" style="font-size: 11px; padding: 5px 10px;">
            <?php echo htmlspecialchars($not['bolum']); ?> <?php echo htmlspecialchars($not['sinif']); ?> / <?php echo htmlspecialchars($not['donem']); ?>
          </span>
          <h3 style="margin-top: 10px;"><?php echo htmlspecialchars($not['ders_adi']); ?></h3>
        </div>

        <p class="note-description" style="margin: 15px 0; min-height: 50px;">
          <?php echo !empty($not['aciklama']) ? htmlspecialchars($not['aciklama']) : "Bu ders notu hakkında ek bir açıklama bulunmamaktadır."; ?>
        </p>

        <div class="note-info" style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 10px; font-size: 13px; border-top: 1px solid #f0f0f0; padding-top: 10px;">
          <span style="white-space: nowrap;">👨‍🏫 Hoca: <?php echo htmlspecialchars($not['hoca_adi']); ?></span>
          <span style="white-space: nowrap;">📅 <?php echo date('d.m.Y', strtotime($not['yukleme_tarihi'])); ?></span>
          <span style="width: 100%;">👤 Yükleyen: <?php echo htmlspecialchars($not['ad_soyad']); ?></span>
        </div>

        <div class="stats-container" style="margin-bottom: 10px;">
          <span style="color: #666; font-size: 14px;">
            <i class="fas fa-download"></i> <?php echo $not['indir_sayisi']; ?> İndirilme
          </span>
        </div>

        <div class="download-container" style="margin-bottom: 15px;">
          <a href="indir.php?id=<?php echo $not['id']; ?>" class="btn-download" target="_blank"
            style="background-color: #4a90e2; color: white; padding: 8px 20px; border-radius: 5px; text-decoration: none; display: inline-block;">
            İndir
          </a>
        </div>

        <div class="comment-section" style="margin-top: 15px;">
          <h4>💬 Yorumlar</h4>
          <div class="comments-list" style="margin-bottom: 10px; height: 40px; overflow-y: auto;">
            <?php
            $bu_notun_yorumlari = $yorumlar_by_not[$not['id']] ?? [];

            if (count($bu_notun_yorumlari) === 0): ?>
              <small style="color: #999;">Henüz yorum yok.</small>
              <?php else:
              foreach ($bu_notun_yorumlari as $yorum): ?>
                <p style="margin: 5px 0; font-size: 13px;">
                  <strong><?php echo htmlspecialchars($yorum['yorum_yazan']); ?>:</strong>
                  <?php echo htmlspecialchars($yorum['yorum']); ?>
                </p>
            <?php endforeach;
            endif; ?>
          </div>
          <form class="comment-form" method="POST" action="">
            <input type="hidden" name="not_id" value="<?php echo $not['id']; ?>">
            <input type="text" name="yorum" placeholder="Yorum ekle..." required style="width: 70%;">
            <button type="submit" name="yorum_ekle">Gönder</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>