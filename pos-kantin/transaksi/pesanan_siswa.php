<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/database.php";

$pesan = "";

$status_valid = [
    'menunggu',
    'diproses',
    'siap_diambil',
    'selesai',
    'dibatalkan'
];

// Proses konfirmasi pembayaran atau perubahan status antrean
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi = $_POST['aksi'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($id <= 0) {
        $pesan = "ID pesanan tidak valid.";
    }

    // KONFIRMASI PEMBAYARAN QRIS
    elseif ($aksi === 'konfirmasi_pembayaran') {

        $stmt = mysqli_prepare($conn, "
            UPDATE student_orders
            SET status_pembayaran = 'lunas'
            WHERE id = ?
            AND metode_pembayaran = 'qris'
            AND status_pembayaran = 'menunggu_pembayaran'
            AND status != 'dibatalkan'
        ");

        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {

            if (mysqli_stmt_affected_rows($stmt) > 0) {
                $pesan = "Pembayaran QRIS berhasil dikonfirmasi. Status sekarang Lunas.";
            } else {
                $pesan = "Pembayaran tidak dapat dikonfirmasi. Pesanan mungkin sudah lunas, dibatalkan, atau bukan pembayaran QRIS.";
            }

        } else {
            $pesan = "Gagal mengonfirmasi pembayaran.";
        }

        mysqli_stmt_close($stmt);
    }

    // PERUBAHAN STATUS ANTREAN
    elseif ($aksi === 'ubah_status') {

        $status = $_POST['status'] ?? '';

        if (in_array($status, $status_valid, true)) {

            $stmt = mysqli_prepare($conn, "
                UPDATE student_orders
                SET status = ?
                WHERE id = ?
            ");

            mysqli_stmt_bind_param($stmt, "si", $status, $id);

            if (mysqli_stmt_execute($stmt)) {
                $pesan = "Status pesanan berhasil diperbarui.";
            } else {
                $pesan = "Gagal memperbarui status pesanan.";
            }

            mysqli_stmt_close($stmt);

        } else {
            $pesan = "Data perubahan status tidak valid.";
        }

    } else {
        $pesan = "Aksi tidak dikenali.";
    }
}

// Tampilkan pesanan aktif
$query = mysqli_query($conn, "
    SELECT *
    FROM student_orders
    WHERE status NOT IN ('selesai', 'dibatalkan')
    ORDER BY tanggal DESC, id DESC
");

function rupiah($angka)
{
    return "Rp " . number_format((float) $angka, 0, ',', '.');
}

function labelStatus($status)
{
    $label = [
        'menunggu' => 'Menunggu',
        'diproses' => 'Sedang Diproses',
        'siap_diambil' => 'Siap Diambil',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan'
    ];

    return $label[$status] ?? ucfirst($status);
}

function labelPembayaran($status)
{
    $label = [
        'belum_bayar' => 'Belum Dibayar',
        'menunggu_pembayaran' => 'Menunggu Pembayaran',
        'lunas' => 'Lunas'
    ];

    return $label[$status] ?? ucfirst($status);
}

function e($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Siswa</title>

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
            max-width: 1100px;
            margin: auto;
        }

        h2 {
            margin-bottom: 5px;
        }

        .subtitle {
            color: #777;
            margin-bottom: 25px;
        }

        .pesanan {
            background: white;
            padding: 20px;
            margin-bottom: 18px;
            border-radius: 10px;
            box-shadow: 0 2px 7px rgba(0, 0, 0, .05);
        }

        .header-pesanan {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            border-bottom: 1px solid #eee;
            padding-bottom: 12px;
        }

        .kode {
            font-weight: bold;
            color: #2563eb;
        }

        .status {
            padding: 6px 10px;
            border-radius: 5px;
            font-size: 13px;
            font-weight: bold;
            background: #fef3c7;
            color: #92400e;
        }

        .status.diproses {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .status.siap_diambil {
            background: #dcfce7;
            color: #15803d;
        }

        .info {
            line-height: 1.8;
            margin: 15px 0;
        }

        .pembayaran {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            line-height: 1.8;
        }

        .status-bayar {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
        }

        .status-bayar.lunas {
            background: #dcfce7;
            color: #166534;
        }

        .status-bayar.menunggu {
            background: #fef3c7;
            color: #92400e;
        }

        .status-bayar.belum {
            background: #fee2e2;
            color: #991b1b;
        }

        .btn-konfirmasi {
            display: inline-block;
            padding: 10px 15px;
            border: none;
            background: #16a34a;
            color: white;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            margin-top: 8px;
        }

        .btn-konfirmasi:hover {
            background: #15803d;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }

        th,
        td {
            padding: 10px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th {
            background: #f8fafc;
        }

        .total {
            font-size: 18px;
            font-weight: bold;
            text-align: right;
            margin: 15px 0;
        }

        .form-status {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
        }

        select {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        .btn-status {
            padding: 10px 15px;
            border: none;
            background: #2563eb;
            color: white;
            border-radius: 6px;
            cursor: pointer;
        }

        .pesan {
            background: #dcfce7;
            color: #166534;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .kosong {
            background: white;
            padding: 30px;
            text-align: center;
            border-radius: 10px;
        }

        .kembali {
            display: inline-block;
            margin-bottom: 20px;
            color: #2563eb;
            text-decoration: none;
            margin-right: 15px;
        }

        .detail-scroll {
            overflow-x: auto;
        }

        @media (max-width: 600px) {
            body {
                padding: 12px;
            }

            .pesanan {
                padding: 14px;
            }

            table {
                min-width: 500px;
            }
        }
    </style>
</head>

<body>

    <div class="container">

        <a href="index.php" class="kembali">← Kembali ke Transaksi</a>
        <a href="riwayat_pesanan.php" class="kembali">Lihat Riwayat Pesanan →</a>

        <h2>Pesanan Siswa</h2>
        <p class="subtitle">Daftar pesanan siswa yang masih perlu ditangani</p>

        <?php if ($pesan !== ''): ?>
            <div class="pesan">
                <?= e($pesan) ?>
            </div>
        <?php endif; ?>

        <?php if ($query && mysqli_num_rows($query) > 0): ?>

            <?php while ($order = mysqli_fetch_assoc($query)): ?>

                <?php
                $metode = $order['metode_pembayaran'] ?? 'cash';
                $statusBayar = $order['status_pembayaran'] ?? 'belum_bayar';

                if ($statusBayar === 'lunas') {
                    $kelasBayar = 'lunas';
                } elseif ($statusBayar === 'menunggu_pembayaran') {
                    $kelasBayar = 'menunggu';
                } else {
                    $kelasBayar = 'belum';
                }

                $namaMetode = [
                    'cash' => 'Cash / Tunai',
                    'qris' => 'QRIS',
                    'transfer_ewallet' => 'Transfer / E-Wallet'
                ][$metode] ?? ucfirst($metode);
                ?>

                <div class="pesanan">

                    <div class="header-pesanan">
                        <div>
                            <div class="kode">
                                <?= e($order['kode_pesanan']) ?>
                            </div>

                            <small>
                                <?= date('d-m-Y H:i', strtotime($order['tanggal'])) ?>
                            </small>
                        </div>

                        <span class="status <?= e($order['status']) ?>">
                            <?= e(labelStatus($order['status'])) ?>
                        </span>
                    </div>

                    <div class="info">
                        <strong>Nama:</strong>
                        <?= e($order['nama_siswa']) ?>
                        <br>

                        <strong>Kelas:</strong>
                        <?= e($order['kelas']) ?>
                    </div>

                    <div class="pembayaran">

                        <strong>Informasi Pembayaran</strong>
                        <br>

                        <strong>Metode:</strong>
                        <?= e($namaMetode) ?>
                        <br>

                        <strong>Status Pembayaran:</strong>
                        <span class="status-bayar <?= e($kelasBayar) ?>">
                            <?= e(labelPembayaran($statusBayar)) ?>
                        </span>

                        <?php if (
                            $metode === 'qris' &&
                            $statusBayar === 'menunggu_pembayaran' &&
                            $order['status'] !== 'dibatalkan'
                        ): ?>

                            <form method="POST"
                                onsubmit="return confirm('Pastikan pembayaran sudah masuk. Apakah kamu yakin ingin mengonfirmasi pembayaran ini?');">

                                <input type="hidden" name="aksi" value="konfirmasi_pembayaran">
                                <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">

                                <button type="submit" class="btn-konfirmasi">
                                    ✓ Konfirmasi Lunas
                                </button>

                            </form>

                            <small>
                                Periksa transaksi QRIS terlebih dahulu sebelum menekan tombol.
                            </small>

                        <?php elseif ($statusBayar === 'lunas'): ?>

                            <p style="color:#15803d; font-weight:bold; margin-bottom:0;">
                                ✓ Pembayaran sudah dikonfirmasi.
                            </p>

                        <?php elseif ($metode === 'cash'): ?>

                            <small>
                                Pembayaran tunai dilakukan langsung kepada kasir.
                            </small>

                        <?php endif; ?>

                    </div>

                    <h4>Daftar Pesanan</h4>

                    <div class="detail-scroll">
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
                                <?php
                                $stmt_detail = mysqli_prepare($conn, "
                                    SELECT *
                                    FROM student_order_details
                                    WHERE pesanan_id = ?
                                ");

                                mysqli_stmt_bind_param($stmt_detail, "i", $order['id']);
                                mysqli_stmt_execute($stmt_detail);
                                $details = mysqli_stmt_get_result($stmt_detail);
                                ?>

                                <?php while ($detail = mysqli_fetch_assoc($details)): ?>
                                    <tr>
                                        <td><?= e($detail['nama_produk']) ?></td>
                                        <td><?= rupiah($detail['harga']) ?></td>
                                        <td><?= (int) $detail['jumlah'] ?></td>
                                        <td><?= rupiah($detail['subtotal']) ?></td>
                                    </tr>
                                <?php endwhile; ?>

                                <?php mysqli_stmt_close($stmt_detail); ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="total">
                        Total: <?= rupiah($order['total']) ?>
                    </div>

                    <form method="POST" class="form-status">

                        <input type="hidden" name="aksi" value="ubah_status">
                        <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">

                        <select name="status" required>
                            <?php foreach ($status_valid as $status): ?>
                                <option value="<?= e($status) ?>" <?= $order['status'] === $status ? 'selected' : '' ?>>
                                    <?= e(labelStatus($status)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <button type="submit" class="btn-status">
                            Perbarui Status Pesanan
                        </button>

                    </form>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="kosong">
                <h3>Tidak Ada Pesanan Aktif</h3>
                <p>Pesanan baru dari siswa akan ditampilkan di sini.</p>
                <p><a href="riwayat_pesanan.php">Lihat riwayat pesanan</a></p>
            </div>

        <?php endif; ?>

    </div>

</body>

</html>