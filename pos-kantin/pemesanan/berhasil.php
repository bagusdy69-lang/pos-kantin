<?php
session_start();

if (!isset($_SESSION['pesanan_terakhir'])) {
    header("Location: index.php");
    exit;
}

require_once "../config/database.php";

$pesanan = $_SESSION['pesanan_terakhir'];

$id_pesanan = (int) ($pesanan['id'] ?? 0);

// Ambil status pembayaran terbaru dari database
if ($id_pesanan > 0) {

    $stmt = mysqli_prepare($conn, "
        SELECT
            kode_pesanan,
            nama_siswa,
            kelas,
            total,
            nomor_antrean,
            metode_pembayaran,
            status_pembayaran
        FROM student_orders
        WHERE id = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_pesanan);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data_pesanan = mysqli_fetch_assoc($result);

    if ($data_pesanan) {
        $pesanan = [
            'id' => $id_pesanan,
            'kode' => $data_pesanan['kode_pesanan'],
            'nama' => $data_pesanan['nama_siswa'],
            'kelas' => $data_pesanan['kelas'],
            'total' => $data_pesanan['total'],
            'nomor_antrean' => $data_pesanan['nomor_antrean'],
            'metode_pembayaran' => $data_pesanan['metode_pembayaran'],
            'status_pembayaran' => $data_pesanan['status_pembayaran']
        ];

        $_SESSION['pesanan_terakhir'] = $pesanan;
    }

    mysqli_stmt_close($stmt);
}

$metode = $pesanan['metode_pembayaran'] ?? 'cash';
$status = $pesanan['status_pembayaran'] ?? 'belum_bayar';

// PERBAIKAN: Nilai QRIS harus sama dengan simpan.php
$pakaiQris = ($metode === 'qris');

if ($status === 'lunas') {
    $teks_status = 'Pembayaran Berhasil';
    $warna_status = 'lunas';
} elseif ($status === 'menunggu_pembayaran') {
    $teks_status = 'Menunggu Konfirmasi Kasir';
    $warna_status = 'menunggu';
} else {
    $teks_status = 'Belum Dibayar';
    $warna_status = 'belum';
}

function e($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

// Lokasi gambar QRIS
$lokasiQris = __DIR__ . "/../uploads/pembayaran/qris.jpeg";
$urlQris = "../uploads/pembayaran/qris.jpeg";
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Berhasil</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 20px;
            font-family: Arial, sans-serif;
            background: #f0fdf4;
            color: #333;
        }

        .container {
            max-width: 480px;
            margin: 40px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .06);
        }

        .icon {
            font-size: 55px;
        }

        .antrean {
            padding: 20px;
            background: #dcfce7;
            color: #166534;
            border-radius: 10px;
            margin: 20px 0;
        }

        .antrean small {
            display: block;
            font-size: 15px;
            margin-bottom: 8px;
        }

        .nomor {
            font-size: 38px;
            font-weight: bold;
        }

        .kode {
            padding: 15px;
            background: #eff6ff;
            color: #1d4ed8;
            border-radius: 8px;
            font-size: 18px;
            font-weight: bold;
            margin: 15px 0;
            overflow-wrap: anywhere;
        }

        .pembayaran {
            margin-top: 25px;
            padding: 20px;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            text-align: left;
        }

        .pembayaran h3 {
            text-align: center;
            margin-top: 0;
        }

        .status {
            display: block;
            padding: 12px;
            border-radius: 8px;
            text-align: center;
            font-weight: bold;
            margin: 12px 0;
        }

        .lunas {
            background: #dcfce7;
            color: #166534;
        }

        .menunggu {
            background: #fef3c7;
            color: #92400e;
        }

        .belum {
            background: #fee2e2;
            color: #991b1b;
        }

        .qris {
            width: 100%;
            max-width: 300px;
            display: block;
            margin: 15px auto;
            border: 1px solid #ddd;
            border-radius: 8px;
        }

        .info {
            background: #fef9c3;
            color: #854d0e;
            padding: 12px;
            border-radius: 8px;
            font-size: 14px;
            line-height: 1.6;
            margin-top: 20px;
        }

        .info-pembayaran {
            font-size: 14px;
            line-height: 1.7;
            color: #555;
        }

        .total {
            font-size: 20px;
        }

        a {
            display: inline-block;
            padding: 12px 20px;
            margin-top: 20px;
            background: #16a34a;
            color: white;
            text-decoration: none;
            border-radius: 7px;
        }

        a:hover {
            background: #15803d;
        }
    </style>
</head>

<body>

    <div class="container">

        <div class="icon">✅</div>

        <h2>Pesanan Berhasil Dikirim!</h2>

        <p>Terima kasih, <?= e($pesanan['nama']) ?>.</p>

        <p>Kelas: <?= e($pesanan['kelas']) ?></p>

        <div class="antrean">
            <small>NOMOR ANTREAN KAMU</small>

            <div class="nomor">
                <?= e($pesanan['nomor_antrean'] ?? '-') ?>
            </div>
        </div>

        <p>Kode Pesanan:</p>

        <div class="kode">
            <?= e($pesanan['kode']) ?>
        </div>

        <h3 class="total">
            Total: Rp <?= number_format((float) $pesanan['total'], 0, ',', '.') ?>
        </h3>

        <div class="pembayaran">

            <h3>Informasi Pembayaran</h3>

            <p>
                <strong>Metode:</strong>
                <?= $pakaiQris ? 'QRIS / E-Wallet' : 'Cash / Tunai' ?>
            </p>

            <p><strong>Status:</strong></p>

            <span class="status <?= e($warna_status) ?>">
                <?= e($teks_status) ?>
            </span>

            <?php if (!$pakaiQris): ?>

                <div class="info-pembayaran">
                    Silakan lakukan pembayaran langsung kepada kasir kantin
                    saat mengambil pesanan.
                </div>

            <?php else: ?>

                <?php if ($status === 'lunas'): ?>

                    <div class="info-pembayaran">
                        Pembayaran kamu sudah dikonfirmasi oleh kasir.
                        Terima kasih!
                    </div>

                <?php else: ?>

                    <h4 style="text-align:center;">Scan QRIS untuk Membayar</h4>

                    <?php if (file_exists($lokasiQris)): ?>

                        <img src="<?= e($urlQris) ?>" alt="QRIS Pembayaran Kantin" class="qris">

                    <?php else: ?>

                        <div class="info-pembayaran" style="text-align:center;">
                            Gambar QRIS belum ditemukan.
                            Silakan hubungi kasir.
                        </div>

                    <?php endif; ?>

                    <div class="info-pembayaran">

                        <strong>Total pembayaran:</strong>
                        Rp <?= number_format((float) $pesanan['total'], 0, ',', '.') ?>

                        <br><br>

                        1. Buka aplikasi pembayaran yang mendukung QRIS.

                        <br><br>

                        2. Scan kode QRIS di atas.

                        <br><br>

                        3. Periksa nama penerima dan nominal pembayaran.

                        <br><br>

                        4. Selesaikan pembayaran.

                        <br><br>

                        5. Tunjukkan bukti pembayaran kepada kasir.

                        <br><br>

                        6. Tunggu kasir memverifikasi pembayaran kamu.

                    </div>

                <?php endif; ?>

            <?php endif; ?>

        </div>

        <div class="info">
            Pesanan kamu sedang menunggu diproses oleh kasir.
            Pantau nomor antrean di monitor kantin.
            Ambil pesanan setelah statusnya siap diambil.
        </div>

        <a href="index.php">Kembali ke Menu</a>

    </div>

</body>

</html> 