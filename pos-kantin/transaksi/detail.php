<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/database.php";

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    die("ID transaksi tidak valid.");
}

// Ambil data transaksi
$stmt = mysqli_prepare($conn, "
    SELECT
        t.*,
        u.nama AS nama_kasir
    FROM transactions t
    INNER JOIN users u ON t.user_id = u.id
    WHERE t.id = ?
");

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$transaksi = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$transaksi) {
    die("Transaksi tidak ditemukan.");
}

// Ambil rincian produk
$stmtDetail = mysqli_prepare($conn, "
    SELECT
        td.jumlah,
        td.harga,
        td.subtotal,
        p.nama_barang
    FROM transaction_details td
    INNER JOIN products p ON td.produk_id = p.id
    WHERE td.transaksi_id = ?
");

mysqli_stmt_bind_param($stmtDetail, "i", $id);
mysqli_stmt_execute($stmtDetail);

$detail = mysqli_stmt_get_result($stmtDetail);

// Format rupiah
function rupiah($angka)
{
    return "Rp " . number_format((float) $angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Transaksi</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f1f5f9;
            padding: 25px;
        }

        .container {
            max-width: 800px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
        }

        h2 {
            text-align: center;
            margin-bottom: 25px;
        }

        .info {
            margin-bottom: 25px;
            line-height: 1.8;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #eff6ff;
        }

        .pembayaran {
            margin-left: auto;
            max-width: 300px;
            line-height: 2;
        }

        .aksi {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }

        .aksi a,
        .aksi button {
            padding: 12px 18px;
            border: none;
            border-radius: 7px;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }

        .kembali {
            background: #64748b;
            color: white;
        }

        .cetak {
            background: #2563eb;
            color: white;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .container {
                box-shadow: none;
                padding: 10px;
            }

            .aksi {
                display: none;
            }
        }
    </style>
</head>

<body>

    <div class="container">

        <h2>STRUK PEMBAYARAN</h2>

        <div class="info">
            <strong>Kode Transaksi:</strong>
            <?= htmlspecialchars($transaksi['kode_transaksi']) ?><br>

            <strong>Kasir:</strong>
            <?= htmlspecialchars($transaksi['nama_kasir']) ?><br>

            <strong>Tanggal:</strong>
            <?= htmlspecialchars($transaksi['tanggal']) ?>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Harga</th>
                    <th>Jumlah</th>
                    <th>Subtotal</th>
                </tr>
            </thead>

            <tbody>
                <?php while ($row = mysqli_fetch_assoc($detail)): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                        <td><?= rupiah($row['harga']) ?></td>
                        <td><?= (int) $row['jumlah'] ?></td>
                        <td><?= rupiah($row['subtotal']) ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div class="pembayaran">
            <div>
                Total:
                <strong><?= rupiah($transaksi['total']) ?></strong>
            </div>

            <div>
                Diskon:
                <?= rupiah($transaksi['diskon']) ?>
            </div>

            <div>
                Uang Dibayar:
                <?= rupiah($transaksi['uang_dibayar']) ?>
            </div>

            <div>
                Kembalian:
                <strong><?= rupiah($transaksi['kembalian']) ?></strong>
            </div>
        </div>

        <p style="text-align:center; margin-top:30px;">
            Terima kasih telah berbelanja!
        </p>

        <div class="aksi">
            <a href="riwayat.php" class="kembali">Kembali</a>

            <button class="cetak" onclick="window.print()">
                Cetak Struk
            </button>
        </div>

    </div>

</body>

</html>

<?php
mysqli_stmt_close($stmtDetail);
?>