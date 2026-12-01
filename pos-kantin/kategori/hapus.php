<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/database.php";

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    die("ID kategori tidak valid.");
}

// Cek apakah kategori masih digunakan produk
$stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS jumlah FROM products WHERE kategori_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if ($data['jumlah'] > 0) {
    die("Kategori tidak bisa dihapus karena masih digunakan oleh produk. Silakan pindahkan produk ke kategori lain terlebih dahulu.");
}

// Hapus kategori
$stmt = mysqli_prepare($conn, "DELETE FROM categories WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header("Location: index.php");
    exit;
} else {
    die("Gagal menghapus kategori: " . mysqli_stmt_error($stmt));
}
?>