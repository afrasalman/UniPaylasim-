<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_logged_in']) || !isset($_SESSION['user_rol']) || $_SESSION['user_rol'] !== 'admin') {
    header("Location: ../index.php?sayfa=Giris");
    exit();
}

if (!isset($db)) {
    include __DIR__ . '/../dbconn.php';
}

$mesaj = "";
$mesaj_tip = "basarili";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['islem'])) {

    if ($_POST['islem'] === 'rol_degistir' && isset($_POST['kullanici_id'])) {
        $hedef_id = (int)$_POST['kullanici_id'];
        if ($hedef_id === (int)$_SESSION['user_id']) {
            $mesaj = "Kendi rolünüzü buradan değiştiremezsiniz.";
            $mesaj_tip = "hata";
        } else {
            $yeni_rol = $_POST['yeni_rol'] === 'admin' ? 'admin' : 'ogrenci';
            $stmt = $db->prepare("UPDATE kullanicilar SET rol = ? WHERE id = ?");
            $stmt->execute([$yeni_rol, $hedef_id]);
            $mesaj = "Kullanıcının rolü güncellendi.";
        }
    }

    if ($_POST['islem'] === 'kullanici_sil' && isset($_POST['kullanici_id'])) {
        $hedef_id = (int)$_POST['kullanici_id'];
        if ($hedef_id === (int)$_SESSION['user_id']) {
            $mesaj = "Kendi hesabınızı buradan silemezsiniz.";
            $mesaj_tip = "hata";
        } else {
            $stmt = $db->prepare("DELETE FROM kullanicilar WHERE id = ?");
            $stmt->execute([$hedef_id]);
            $mesaj = "Kullanıcı silindi.";
        }
    }

    if ($_POST['islem'] === 'not_sil' && isset($_POST['not_id'])) {
        $hedef_id = (int)$_POST['not_id'];

        $sorgu = $db->prepare("SELECT dosya_yolu FROM notlar WHERE id = ?");
        $sorgu->execute([$hedef_id]);
        $not = $sorgu->fetch(PDO::FETCH_ASSOC);

        $stmt = $db->prepare("DELETE FROM notlar WHERE id = ?");
        $stmt->execute([$hedef_id]);

        if ($not && !empty($not['dosya_yolu'])) {
            $dosya_yolu = __DIR__ . '/../yuklemeler/' . $not['dosya_yolu'];
            if (file_exists($dosya_yolu)) {
                @unlink($dosya_yolu);
            }
        }
        $mesaj = "Not silindi.";
    }
}

$toplam_kullanici = $db->query("SELECT COUNT(*) FROM kullanicilar")->fetchColumn();
$toplam_not       = $db->query("SELECT COUNT(*) FROM notlar")->fetchColumn();
$toplam_yorum     = $db->query("SELECT COUNT(*) FROM yorumlar")->fetchColumn();
$toplam_indirme   = $db->query("SELECT COALESCE(SUM(indir_sayisi), 0) FROM notlar")->fetchColumn();

$kullanicilar = $db->query("SELECT * FROM kullanicilar ORDER BY kayit_tarihi DESC")->fetchAll(PDO::FETCH_ASSOC);

$notlar = $db->query(
    "SELECT n.*, CONCAT(k.ad, ' ', k.soyad) AS ad_soyad
     FROM notlar n
     LEFT JOIN kullanicilar k ON n.kullanici_id = k.id
     ORDER BY n.yukleme_tarihi DESC"
)->fetchAll(PDO::FETCH_ASSOC);
?>

<section class="admin-page">
    <h1 class="page-title">⚙️ Yönetim Paneli</h1>
    <p class="page-subtitle">UniPaylaşım platformunu buradan yönetebilirsiniz.</p>

    <?php if (!empty($mesaj)): ?>
        <p class="admin-mesaj <?php echo $mesaj_tip; ?>"><?php echo htmlspecialchars($mesaj); ?></p>
    <?php endif; ?>

    <div class="admin-stats">
        <div class="admin-stat-card">
            <span class="admin-stat-number"><?php echo $toplam_kullanici; ?></span>
            <span class="admin-stat-label">👤 Kullanıcı</span>
        </div>
        <div class="admin-stat-card">
            <span class="admin-stat-number"><?php echo $toplam_not; ?></span>
            <span class="admin-stat-label">📄 Not</span>
        </div>
        <div class="admin-stat-card">
            <span class="admin-stat-number"><?php echo $toplam_yorum; ?></span>
            <span class="admin-stat-label">💬 Yorum</span>
        </div>
        <div class="admin-stat-card">
            <span class="admin-stat-number"><?php echo $toplam_indirme; ?></span>
            <span class="admin-stat-label">⬇️ İndirme</span>
        </div>
    </div>

    <h2 class="admin-section-title">👤 Kullanıcılar</h2>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Ad Soyad</th>
                    <th>E-posta</th>
                    <th>Rol</th>
                    <th>Kayıt Tarihi</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($kullanicilar as $k): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($k['ad'] . ' ' . $k['soyad']); ?></td>
                        <td><?php echo htmlspecialchars($k['eposta']); ?></td>
                        <td>
                            <span class="rol-etiket rol-<?php echo $k['rol']; ?>">
                                <?php echo $k['rol'] === 'admin' ? 'Admin' : 'Öğrenci'; ?>
                            </span>
                        </td>
                        <td><?php echo date('d.m.Y', strtotime($k['kayit_tarihi'])); ?></td>
                        <td class="admin-actions">
                            <?php if ((int)$k['id'] !== (int)$_SESSION['user_id']): ?>
                                <form method="POST" action="index.php?sayfa=Admin" style="display:inline;">
                                    <input type="hidden" name="islem" value="rol_degistir">
                                    <input type="hidden" name="kullanici_id" value="<?php echo $k['id']; ?>">
                                    <input type="hidden" name="yeni_rol" value="<?php echo $k['rol'] === 'admin' ? 'ogrenci' : 'admin'; ?>">
                                    <button type="submit" class="btn-mini">
                                        <?php echo $k['rol'] === 'admin' ? 'Admin Yetkisini Al' : 'Admin Yap'; ?>
                                    </button>
                                </form>
                                <form method="POST" action="index.php?sayfa=Admin" style="display:inline;"
                                    onsubmit="return confirm('Bu kullanıcıyı silmek istediğinize emin misiniz?');">
                                    <input type="hidden" name="islem" value="kullanici_sil">
                                    <input type="hidden" name="kullanici_id" value="<?php echo $k['id']; ?>">
                                    <button type="submit" class="btn-mini btn-mini-danger">Sil</button>
                                </form>
                            <?php else: ?>
                                <span class="admin-self-note">(siz)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- NOT YÖNETİMİ -->
    <h2 class="admin-section-title">📄 Yüklenen Notlar</h2>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Ders</th>
                    <th>Hoca</th>
                    <th>Yükleyen</th>
                    <th>Tarih</th>
                    <th>İndirme</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($notlar as $n): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($n['ders_adi']); ?></td>
                        <td><?php echo htmlspecialchars($n['hoca_adi']); ?></td>
                        <td><?php echo htmlspecialchars($n['ad_soyad'] ?? 'Bilinmiyor'); ?></td>
                        <td><?php echo date('d.m.Y', strtotime($n['yukleme_tarihi'])); ?></td>
                        <td><?php echo $n['indir_sayisi']; ?></td>
                        <td class="admin-actions">
                            <form method="POST" action="index.php?sayfa=Admin" style="display:inline;"
                                onsubmit="return confirm('Bu notu silmek istediğinize emin misiniz?');">
                                <input type="hidden" name="islem" value="not_sil">
                                <input type="hidden" name="not_id" value="<?php echo $n['id']; ?>">
                                <button type="submit" class="btn-mini btn-mini-danger">Sil</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>