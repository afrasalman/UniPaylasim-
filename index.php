<?php
include 'dbconn.php';
session_start();

$korumali_sayfalar = ['Notlar', 'Upload', 'Profile', 'Admin'];
$gecerli_sayfalar = ['Anasayfa', 'Notlar', 'Upload', 'Giris', 'Kayit', 'Hakkinda', 'Profile', 'Cikis', 'Admin'];
$sayfa = isset($_GET['sayfa']) ? $_GET['sayfa'] : 'Anasayfa';

if (!in_array($sayfa, $gecerli_sayfalar)) {
  $sayfa = 'Anasayfa';
}

if (in_array($sayfa, $korumali_sayfalar) && !isset($_SESSION['user_logged_in'])) {
  $_SESSION['redirect_after_login'] = $sayfa;

  header("Location: index.php?sayfa=Giris");
  exit();
}

if ($sayfa === 'Admin' && (!isset($_SESSION['user_rol']) || $_SESSION['user_rol'] !== 'admin')) {
  header("Location: index.php?sayfa=Anasayfa");
  exit();
}
?>
<!DOCTYPE html>
<html lang="tr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>UniPaylaşım</title>
  <link rel="stylesheet" href="stylesheet.css">
</head>

<body>

  <header class="site-header">
    <nav class="navbar">
      <div class="logo">
        <h2>UniPaylaşım</h2>
      </div>
      <ul class="nav-links">
        <li><a href="index.php?sayfa=Anasayfa">Ana Sayfa</a></li>
        <li><a href="index.php?sayfa=Notlar">Notlar</a></li>
        <li><a href="index.php?sayfa=Upload">Not Yükle</a></li>
        <li><a href="index.php?sayfa=Giris">Giriş Yap</a></li>
        <li><a href="index.php?sayfa=Kayit">Kayit Ol</a></li>
        <li><a href="index.php?sayfa=Hakkinda">Hakkında</a></li>
        <li><a href="index.php?sayfa=Profile">Profile</a></li>
        <li><a href="index.php?sayfa=Admin">Admin</a></li>
      </ul>
    </nav>
  </header>

  <main>
    <?php
    include("sayfalar/" . $sayfa . ".php");
    ?>
  </main>

  <footer>
    <p>&copy; 2025 UniPaylaşım. Tüm hakları saklıdır.</p>
  </footer>

</body>

</html>