<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/database.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$id = (int) ($_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $id <= 0) {
    header("Location: antrian.php");
    exit;
}

try {
    mysqli_begin_transaction($conn);

    // Ambil data pesanan dan kunci sementara
    $stmt = mysqli_prepare($conn, "
        SELECT id, status, metode_pembayaran, status_pembayaran
        FROM student_orders
        WHERE id = ?
        FOR UPDATE
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$pesanan) {
        throw new Exception("Pesanan siswa tidak ditemukan.");
    }

    if (in_array($pesanan['status'], ['selesai', 'dibatalkan'], true)) {
        throw new Exception("Pesanan ini sudah tidak aktif.");
    }

    if ($pesanan['status_pembayaran'] === 'lunas') {
        throw new Exception("Pembayaran pesanan ini sudah lunas.");
    }

    if (!in_array($pesanan['metode_pembayaran'], ['cash', 'transfer_ewallet'], true)) {
        throw new Exception("Metode pembayaran tidak valid.");
    }

    // Konfirmasi pembayaran
    $stmtUpdate = mysqli_prepare($conn, "
        UPDATE student_orders
        SET status_pembayaran = 'lunas'
        WHERE id = ?
    ");

    mysqli_stmt_bind_param($stmtUpdate, "i", $id);
    mysqli_stmt_execute($stmtUpdate);
    mysqli_stmt_close($stmtUpdate);

    mysqli_commit($conn);

    header("Location: antrian.php?berhasil=2");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);
    die("Gagal mengonfirmasi pembayaran: " . htmlspecialchars($e->getMessage()));
}
