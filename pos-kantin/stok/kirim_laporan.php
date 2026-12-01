<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'kasir') {
    die("Hanya kasir yang dapat mengirim laporan stok.");
}

require_once "../config/database.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$user_id = (int) $_SESSION['user_id'];
$nama_kasir = $_SESSION['nama'] ?? 'Kasir';

try {
    // Ambil produk yang stoknya menipis
    $query = mysqli_query($conn, "
        SELECT id, nama_barang, stok, stok_minimum
        FROM products
        WHERE stok <= stok_minimum
        AND stok_minimum > 0
        ORDER BY nama_barang ASC
    ");

    $produkMenipis = [];

    while ($row = mysqli_fetch_assoc($query)) {
        $produkMenipis[] = $row;
    }

    if (empty($produkMenipis)) {
        header("Location: ../dashboard/index.php?laporan=kosong");
        exit;
    }

    // Mulai transaksi database
    mysqli_begin_transaction($conn);

    // Simpan laporan utama
    $stmt = mysqli_prepare($conn, "
        INSERT INTO stock_reports (user_id, nama_kasir)
        VALUES (?, ?)
    ");

    mysqli_stmt_bind_param($stmt, "is", $user_id, $nama_kasir);
    mysqli_stmt_execute($stmt);

    $report_id = mysqli_insert_id($conn);

    // Simpan rincian produk yang stoknya menipis
    $stmtDetail = mysqli_prepare($conn, "
        INSERT INTO stock_report_details
        (report_id, produk_id, nama_produk, stok, stok_minimum)
        VALUES (?, ?, ?, ?, ?)
    ");

    foreach ($produkMenipis as $produk) {
        $produk_id = (int) $produk['id'];
        $nama_produk = $produk['nama_barang'];
        $stok = (int) $produk['stok'];
        $stok_minimum = (int) $produk['stok_minimum'];

        mysqli_stmt_bind_param(
            $stmtDetail,
            "iisii",
            $report_id,
            $produk_id,
            $nama_produk,
            $stok,
            $stok_minimum
        );

        mysqli_stmt_execute($stmtDetail);
    }

    mysqli_commit($conn);

    header("Location: ../dashboard/index.php?laporan=berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);
    die("Gagal menyimpan laporan stok: " . htmlspecialchars($e->getMessage()));
}