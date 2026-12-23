<?php
include 'dbconn.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    try {
        $query = $db->prepare("SELECT dosya_yolu FROM notlar WHERE id = :id");
        $query->execute(['id' => $id]);
        $note = $query->fetch(PDO::FETCH_ASSOC);

        if ($note && !empty($note['dosya_yolu']) && file_exists(__DIR__ . '/yuklemeler/' . $note['dosya_yolu'])) {
            $update = $db->prepare("UPDATE notlar SET indir_sayisi = indir_sayisi + 1 WHERE id = :id");
            $update->execute(['id' => $id]);

            header("Location: yuklemeler/" . $note['dosya_yolu']);
            exit;
        } else {
            echo "Dosya bulunamadı! Lütfen yönetici ile iletişime geçin.";
        }
    } catch (PDOException $e) {
        echo "Bir hata oluştu, lütfen daha sonra tekrar deneyin.";
    }
}