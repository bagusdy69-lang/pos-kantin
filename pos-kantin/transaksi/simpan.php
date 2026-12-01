<?php
session_start();

header("Content-Type: application/json");

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Silakan login kembali."
    ]);
    exit;
}

require_once "../config/database.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function kirimRespons($success, $message, $data = [])
{
    echo json_encode(array_merge([
        "success" => $success,
        "message" => $message
    ], $data));
    exit;
}

try {
    $data = json_decode(file_get_contents("php://input"), true);

    if (!is_array($data) || empty($data["items"]) || !is_array($data["items"])) {
        kirimRespons(false, "Keranjang masih kosong.");
    }

    $user_id = (int) $_SESSION["user_id"];
    $uang_dibayar = (float) ($data["uang"] ?? 0);

    if ($uang_dibayar < 0) {
        kirimRespons(false, "Jumlah pembayaran tidak valid.");
    }

    mysqli_begin_transaction($conn);

    $items = [];
    $total = 0;

    // Periksa produk dan stok terbaru
    $stmtProduk = mysqli_prepare($conn, "
        SELECT nama_barang, harga_jual, stok
        FROM products
        WHERE id = ?
        FOR UPDATE
    ");

    foreach ($data["items"] as $item) {
        $produk_id = (int) ($item["id"] ?? 0);
        $jumlah = (int) ($item["jumlah"] ?? 0);

        if ($produk_id <= 0 || $jumlah <= 0) {
            throw new Exception("Data produk atau jumlah tidak valid.");
        }

        mysqli_stmt_bind_param($stmtProduk, "i", $produk_id);
        mysqli_stmt_execute($stmtProduk);

        $hasil = mysqli_stmt_get_result($stmtProduk);
        $produk = mysqli_fetch_assoc($hasil);

        if (!$produk) {
            throw new Exception("Produk tidak ditemukan.");
        }

        if ($jumlah > (int) $produk["stok"]) {
            throw new Exception(
                "Stok " . $produk["nama_barang"] . " tidak mencukupi."
            );
        }

        $harga = (float) $produk["harga_jual"];
        $subtotal = $harga * $jumlah;
        $total += $subtotal;

        $items[] = [
            "produk_id" => $produk_id,
            "jumlah" => $jumlah,
            "harga" => $harga,
            "subtotal" => $subtotal,
            "nama" => $produk["nama_barang"]
        ];
    }

    mysqli_stmt_close($stmtProduk);

    if ($uang_dibayar < $total) {
        throw new Exception("Uang pembayaran masih kurang.");
    }

    $diskon = 0;
    $kembalian = $uang_dibayar - $total;

    $kode_transaksi = "TRX" . date("YmdHis") . random_int(100, 999);

    // Simpan transaksi dengan status menunggu
    $stmtTransaksi = mysqli_prepare($conn, "
        INSERT INTO transactions
        (
            kode_transaksi,
            user_id,
            total,
            diskon,
            uang_dibayar,
            kembalian,
            status
        )
        VALUES (?, ?, ?, ?, ?, ?, 'menunggu')
    ");

    mysqli_stmt_bind_param(
        $stmtTransaksi,
        "sidddd",
        $kode_transaksi,
        $user_id,
        $total,
        $diskon,
        $uang_dibayar,
        $kembalian
    );

    mysqli_stmt_execute($stmtTransaksi);

    $transaksi_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmtTransaksi);

    // Buat nomor antrean berdasarkan ID transaksi
    $nomor_antrean = "K" . str_pad(
        $transaksi_id,
        4,
        "0",
        STR_PAD_LEFT
    );

    $stmtAntrean = mysqli_prepare($conn, "
        UPDATE transactions
        SET nomor_antrean = ?
        WHERE id = ?
    ");

    mysqli_stmt_bind_param(
        $stmtAntrean,
        "si",
        $nomor_antrean,
        $transaksi_id
    );

    mysqli_stmt_execute($stmtAntrean);
    mysqli_stmt_close($stmtAntrean);

    // Siapkan query detail, stok, dan riwayat stok
    $stmtDetail = mysqli_prepare($conn, "
        INSERT INTO transaction_details
        (transaksi_id, produk_id, jumlah, harga, subtotal)
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmtUpdateStok = mysqli_prepare($conn, "
        UPDATE products
        SET stok = stok - ?
        WHERE id = ? AND stok >= ?
    ");

    $stmtStok = mysqli_prepare($conn, "
        INSERT INTO stock_movements
        (produk_id, user_id, jenis, jumlah, keterangan)
        VALUES (?, ?, 'penjualan', ?, ?)
    ");

    foreach ($items as $item) {
        $produk_id = $item["produk_id"];
        $jumlah = $item["jumlah"];
        $harga = $item["harga"];
        $subtotal = $item["subtotal"];

        $keterangan = "Penjualan " . $kode_transaksi;

        mysqli_stmt_bind_param(
            $stmtDetail,
            "iiidd",
            $transaksi_id,
            $produk_id,
            $jumlah,
            $harga,
            $subtotal
        );

        mysqli_stmt_execute($stmtDetail);

        mysqli_stmt_bind_param(
            $stmtUpdateStok,
            "iii",
            $jumlah,
            $produk_id,
            $jumlah
        );

        mysqli_stmt_execute($stmtUpdateStok);

        if (mysqli_stmt_affected_rows($stmtUpdateStok) !== 1) {
            throw new Exception("Gagal memperbarui stok produk.");
        }

        mysqli_stmt_bind_param(
            $stmtStok,
            "iiis",
            $produk_id,
            $user_id,
            $jumlah,
            $keterangan
        );

        mysqli_stmt_execute($stmtStok);
    }

    mysqli_stmt_close($stmtDetail);
    mysqli_stmt_close($stmtUpdateStok);
    mysqli_stmt_close($stmtStok);

    mysqli_commit($conn);

    kirimRespons(true, "Transaksi berhasil disimpan.", [
        "kode_transaksi" => $kode_transaksi,
        "nomor_antrean" => $nomor_antrean,
        "total" => $total,
        "kembalian" => $kembalian
    ]);

} catch (Throwable $e) {
    if (isset($conn)) {
        mysqli_rollback($conn);
    }

    http_response_code(400);

    kirimRespons(false, $e->getMessage());
}
