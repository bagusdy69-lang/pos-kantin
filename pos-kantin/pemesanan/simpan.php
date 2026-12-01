<?php
session_start();

require_once "../config/database.php";

// Pastikan keranjang tidak kosong
if (
    !isset($_SESSION['keranjang_siswa']) ||
    empty($_SESSION['keranjang_siswa'])
) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama_siswa = trim($_POST['nama_siswa'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');
    $metode_pembayaran = $_POST['metode_pembayaran'] ?? '';

    if ($nama_siswa === '' || $kelas === '') {
        $error = "Nama dan kelas wajib diisi.";
    } elseif (strlen($nama_siswa) > 100 || strlen($kelas) > 50) {
        $error = "Nama maksimal 100 karakter dan kelas maksimal 50 karakter.";
    } elseif (!in_array($metode_pembayaran, ['cash', 'qris'], true)) {
        $error = "Silakan pilih metode pembayaran.";
    } else {

        mysqli_begin_transaction($conn);

        try {

            $total = 0;
            $detail_pesanan = [];

            $stmt_produk = mysqli_prepare($conn, "
                SELECT id, nama_barang, harga_jual, stok
                FROM products
                WHERE id = ?
                FOR UPDATE
            ");

            foreach ($_SESSION['keranjang_siswa'] as $produk_id => $jumlah) {

                $produk_id = (int) $produk_id;
                $jumlah = (int) $jumlah;

                if ($produk_id <= 0 || $jumlah <= 0) {
                    throw new Exception("Data produk tidak valid.");
                }

                mysqli_stmt_bind_param($stmt_produk, "i", $produk_id);
                mysqli_stmt_execute($stmt_produk);

                $result = mysqli_stmt_get_result($stmt_produk);
                $produk = mysqli_fetch_assoc($result);

                if (!$produk) {
                    throw new Exception("Ada produk yang sudah tidak tersedia.");
                }

                if ($jumlah > (int) $produk['stok']) {
                    throw new Exception(
                        "Stok " . $produk['nama_barang'] . " tidak mencukupi."
                    );
                }

                $harga = (float) $produk['harga_jual'];
                $subtotal = $harga * $jumlah;
                $total += $subtotal;

                $detail_pesanan[] = [
                    'produk_id' => (int) $produk['id'],
                    'nama_produk' => $produk['nama_barang'],
                    'harga' => $harga,
                    'jumlah' => $jumlah,
                    'subtotal' => $subtotal
                ];
            }

            if (empty($detail_pesanan)) {
                throw new Exception("Keranjang pesanan kosong.");
            }

            // Status pembayaran berdasarkan metode yang dipilih
            if ($metode_pembayaran === 'qris') {
                $status_pembayaran = 'menunggu_pembayaran';
            } else {
                $status_pembayaran = 'belum_bayar';
            }

            $kode_pesanan = "PSN" . date("YmdHis") . random_int(100, 999);

            // Simpan pesanan utama
            $stmt = mysqli_prepare($conn, "
                INSERT INTO student_orders
                (
                    kode_pesanan,
                    nama_siswa,
                    kelas,
                    total,
                    metode_pembayaran,
                    status_pembayaran
                )
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            mysqli_stmt_bind_param(
                $stmt,
                "sssdss",
                $kode_pesanan,
                $nama_siswa,
                $kelas,
                $total,
                $metode_pembayaran,
                $status_pembayaran
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Gagal menyimpan pesanan: " . mysqli_stmt_error($stmt));
            }

            $pesanan_id = mysqli_insert_id($conn);

            // Buat nomor antrean
            $nomor_antrean = "S" . str_pad($pesanan_id, 4, "0", STR_PAD_LEFT);

            $stmt_antrean = mysqli_prepare($conn, "
                UPDATE student_orders
                SET nomor_antrean = ?
                WHERE id = ?
            ");

            mysqli_stmt_bind_param(
                $stmt_antrean,
                "si",
                $nomor_antrean,
                $pesanan_id
            );

            if (!mysqli_stmt_execute($stmt_antrean)) {
                throw new Exception("Gagal membuat nomor antrean.");
            }

            // Simpan detail pesanan
            $stmt_detail = mysqli_prepare($conn, "
                INSERT INTO student_order_details
                (pesanan_id, produk_id, nama_produk, harga, jumlah, subtotal)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            foreach ($detail_pesanan as $item) {

                mysqli_stmt_bind_param(
                    $stmt_detail,
                    "iisdid",
                    $pesanan_id,
                    $item['produk_id'],
                    $item['nama_produk'],
                    $item['harga'],
                    $item['jumlah'],
                    $item['subtotal']
                );

                if (!mysqli_stmt_execute($stmt_detail)) {
                    throw new Exception("Gagal menyimpan detail pesanan.");
                }
            }

            mysqli_commit($conn);

            // Kosongkan keranjang
            $_SESSION['keranjang_siswa'] = [];

            // Simpan informasi pesanan
            $_SESSION['pesanan_terakhir'] = [
                'id' => $pesanan_id,
                'kode' => $kode_pesanan,
                'nomor_antrean' => $nomor_antrean,
                'nama' => $nama_siswa,
                'kelas' => $kelas,
                'total' => $total,
                'metode_pembayaran' => $metode_pembayaran,
                'status_pembayaran' => $status_pembayaran
            ];

            header("Location: berhasil.php");
            exit;

        } catch (Throwable $e) {

            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Pesanan</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 20px;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #333;
        }

        .container {
            max-width: 500px;
            margin: 40px auto;
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .06);
        }

        h2 {
            margin-top: 0;
        }

        label {
            display: block;
            margin: 15px 0 7px;
            font-weight: bold;
        }

        input[type="text"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 7px;
            font-size: 15px;
        }

        .metode {
            display: block;
            padding: 14px;
            margin-top: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            cursor: pointer;
        }

        .metode input {
            margin-right: 8px;
        }

        .metode small {
            display: block;
            margin: 7px 0 0 25px;
            color: #64748b;
            font-weight: normal;
        }

        button {
            width: 100%;
            padding: 13px;
            margin-top: 22px;
            border: none;
            background: #16a34a;
            color: white;
            border-radius: 7px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #15803d;
        }

        .error {
            background: #fee2e2;
            color: #b91c1c;
            padding: 12px;
            border-radius: 7px;
        }

        .back {
            display: inline-block;
            margin-top: 15px;
            color: #2563eb;
            text-decoration: none;
        }
    </style>
</head>

<body>

    <div class="container">

        <h2>Checkout Pesanan</h2>

        <p>Isi identitas dan pilih metode pembayaran.</p>

        <?php if ($error !== ''): ?>
            <div class="error">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="simpan.php">

            <label>Nama Siswa</label>
            <input type="text" name="nama_siswa" maxlength="100" required
                value="<?= htmlspecialchars($_POST['nama_siswa'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                placeholder="Masukkan nama lengkap">

            <label>Kelas</label>
            <input type="text" name="kelas" maxlength="50" required
                value="<?= htmlspecialchars($_POST['kelas'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                placeholder="Contoh: XI RPL 1">

            <label>Metode Pembayaran</label>

            <label class="metode">
                <input type="radio" name="metode_pembayaran" value="cash" <?= ($_POST['metode_pembayaran'] ?? '') === 'cash' ? 'checked' : '' ?> required>
                💵 Cash / Tunai
                <small>Bayar langsung kepada kasir saat mengambil pesanan.</small>
            </label>

            <label class="metode">
                <input type="radio" name="metode_pembayaran" value="qris" <?= ($_POST['metode_pembayaran'] ?? '') === 'qris' ? 'checked' : '' ?>>
                📱 QRIS
                <small>Scan kode QRIS penjual dan bayar sesuai total pesanan.</small>
            </label>

            <button type="submit">Kirim Pesanan</button>

        </form>

        <a href="keranjang.php" class="back">
            ← Kembali ke Keranjang
        </a>

    </div>

</body>

</html>