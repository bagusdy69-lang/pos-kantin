<?php
session_start();

require_once "../config/database.php";

// Inisialisasi keranjang
if (!isset($_SESSION['keranjang_siswa'])) {
    $_SESSION['keranjang_siswa'] = [];
}

// Jika siswa menambahkan produk
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['produk_id'])) {

    $produk_id = (int) $_POST['produk_id'];

    if ($produk_id > 0) {

        $stmt = mysqli_prepare($conn, "
            SELECT id, nama_barang, harga_jual, stok
            FROM products
            WHERE id = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $produk_id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $produk = mysqli_fetch_assoc($result);

        if ($produk && $produk['stok'] > 0) {

            $jumlah_sekarang = $_SESSION['keranjang_siswa'][$produk_id] ?? 0;

            if ($jumlah_sekarang < $produk['stok']) {
                $_SESSION['keranjang_siswa'][$produk_id] = $jumlah_sekarang + 1;
            }
        }
    }

    header("Location: keranjang.php");
    exit;
}

// Hapus satu produk dari keranjang
if (isset($_GET['hapus'])) {

    $hapus_id = (int) $_GET['hapus'];

    unset($_SESSION['keranjang_siswa'][$hapus_id]);

    header("Location: keranjang.php");
    exit;
}

// Kosongkan keranjang
if (isset($_GET['kosongkan'])) {

    $_SESSION['keranjang_siswa'] = [];

    header("Location: keranjang.php");
    exit;
}

// Ambil data produk dalam keranjang
$daftar_produk = [];
$total = 0;

foreach ($_SESSION['keranjang_siswa'] as $id => $jumlah) {

    $stmt = mysqli_prepare($conn, "
        SELECT id, nama_barang, harga_jual, stok
        FROM products
        WHERE id = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $produk = mysqli_fetch_assoc($result);

    if ($produk) {

        $jumlah = min((int) $jumlah, (int) $produk['stok']);

        if ($jumlah <= 0) {
            unset($_SESSION['keranjang_siswa'][$id]);
            continue;
        }

        $_SESSION['keranjang_siswa'][$id] = $jumlah;

        $produk['jumlah'] = $jumlah;
        $produk['subtotal'] = $jumlah * $produk['harga_jual'];

        $total += $produk['subtotal'];

        $daftar_produk[] = $produk;
    } else {
        unset($_SESSION['keranjang_siswa'][$id]);
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja</title>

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
            max-width: 900px;
            margin: auto;
        }

        .box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            overflow-x: auto;
        }

        h2 {
            margin-top: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 550px;
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th {
            background: #f8fafc;
        }

        .hapus {
            color: #dc2626;
            text-decoration: none;
        }

        .total {
            font-size: 22px;
            font-weight: bold;
            text-align: right;
            margin-top: 20px;
        }

        .btn {
            display: inline-block;
            padding: 11px 16px;
            border-radius: 6px;
            text-decoration: none;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-menu {
            background: #64748b;
            color: white;
        }

        .btn-hapus {
            background: #dc2626;
            color: white;
        }

        .btn-lanjut {
            background: #16a34a;
            color: white;
        }

        .aksi {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .kosong {
            text-align: center;
            padding: 30px;
        }

        @media (max-width: 500px) {
            body {
                padding: 12px;
            }

            .box {
                padding: 14px;
            }

            .total {
                font-size: 19px;
            }
        }
    </style>
</head>

<body>

    <div class="container">

        <div class="box">

            <h2>🛒 Keranjang Belanja</h2>

            <?php if (count($daftar_produk) > 0): ?>

                <table>

                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Harga</th>
                            <th>Jumlah</th>
                            <th>Subtotal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($daftar_produk as $item): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($item['nama_barang']) ?>
                                </td>

                                <td>
                                    Rp <?= number_format($item['harga_jual'], 0, ',', '.') ?>
                                </td>

                                <td>
                                    <?= $item['jumlah'] ?>
                                </td>

                                <td>
                                    Rp <?= number_format($item['subtotal'], 0, ',', '.') ?>
                                </td>

                                <td>
                                    <a class="hapus" href="keranjang.php?hapus=<?= $item['id'] ?>"
                                        onclick="return confirm('Hapus produk ini dari keranjang?')">
                                        Hapus
                                    </a>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

                <div class="total">
                    Total:
                    Rp <?= number_format($total, 0, ',', '.') ?>
                </div>

                <div class="aksi">

                    <a href="index.php" class="btn btn-menu">
                        Tambah Produk
                    </a>

                    <a href="keranjang.php?kosongkan=1" class="btn btn-hapus"
                        onclick="return confirm('Kosongkan seluruh keranjang?')">
                        Kosongkan
                    </a>

                    <a href="simpan.php" class="btn btn-lanjut">
                        Lanjutkan Pesanan
                    </a>

                </div>

            <?php else: ?>

                <div class="kosong">
                    <h3>Keranjang masih kosong</h3>
                    <p>Silakan pilih makanan atau minuman terlebih dahulu.</p>

                    <a href="index.php" class="btn btn-lanjut">
                        Lihat Menu
                    </a>
                </div>

            <?php endif; ?>

        </div>

    </div>

</body>

</html>