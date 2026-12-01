<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'owner') {
    die("Akses ditolak. Hanya Owner yang boleh menghapus pengguna.");
}

require_once "../config/database.php";

$id = (int) ($_GET['id'] ?? 0);
$userLogin = (int) $_SESSION['user_id'];

if ($id <= 0) {
    die("ID pengguna tidak valid.");
}

if ($id === $userLogin) {
    die("Tidak bisa menghapus akun yang sedang digunakan.");
}

// Periksa apakah pengguna tersedia
$stmt = mysqli_prepare($conn, "
    SELECT id, nama, username
    FROM users
    WHERE id = ?
");

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$pengguna = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$pengguna) {
    die("Pengguna tidak ditemukan.");
}

// Coba hapus pengguna
$stmt = mysqli_prepare($conn, "
    DELETE FROM users WHERE id = ?
");

if (!$stmt) {
    die("Kesalahan database: " . htmlspecialchars(mysqli_error($conn)));
}

mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);

    header("Location: index.php");
    exit;
}

$error = mysqli_stmt_error($stmt);
mysqli_stmt_close($stmt);

echo "<h2>Pengguna gagal dihapus</h2>";
echo "<p>Nama: " . htmlspecialchars($pengguna['nama']) . "</p>";
echo "<p>Username: " . htmlspecialchars($pengguna['username']) . "</p>";
echo "<p>Alasan database: " . htmlspecialchars($error) . "</p>";
echo '<p><a href="index.php">Kembali ke Data Pengguna</a></p>';
?>