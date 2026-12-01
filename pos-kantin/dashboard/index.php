<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/database.php";

$nama = $_SESSION['nama'] ?? 'Pengguna';
$role = $_SESSION['role'] ?? 'kasir';

// Total seluruh produk
$queryProduk = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM products
");
$totalProduk = mysqli_fetch_assoc($queryProduk)['total'];

// Jumlah transaksi hari ini: kasir + siswa
$queryTransaksi = mysqli_query($conn, "
    SELECT
        (
            SELECT COUNT(*)
            FROM transactions
            WHERE DATE(tanggal) = CURDATE()
            AND status != 'dibatalkan'
        )
        +
        (
            SELECT COUNT(*)
            FROM student_orders
            WHERE DATE(tanggal) = CURDATE()
            AND status = 'selesai'
        ) AS total
");
$transaksiHariIni = mysqli_fetch_assoc($queryTransaksi)['total'];

// Total penjualan hari ini: kasir + siswa
$queryPenjualan = mysqli_query($conn, "
    SELECT
        (
            SELECT COALESCE(SUM(total), 0)
            FROM transactions
            WHERE DATE(tanggal) = CURDATE()
            AND status != 'dibatalkan'
        )
        +
        (
            SELECT COALESCE(SUM(total), 0)
            FROM student_orders
            WHERE DATE(tanggal) = CURDATE()
            AND status = 'selesai'
        ) AS total
");
$penjualanHariIni = mysqli_fetch_assoc($queryPenjualan)['total'];

// Total kategori
$queryKategori = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM categories
");
$totalKategori = mysqli_fetch_assoc($queryKategori)['total'];

// Jumlah pesanan siswa yang menunggu
$queryPesanan = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM student_orders
    WHERE status = 'menunggu'
");
$pesananMenunggu = mysqli_fetch_assoc($queryPesanan)['total'];

// Ambil produk yang stoknya menipis
$queryStokMenipis = mysqli_query($conn, "
    SELECT id, nama_barang, stok, stok_minimum
    FROM products
    WHERE stok <= stok_minimum
    AND stok_minimum > 0
    ORDER BY nama_barang ASC
");

$daftarStokMenipis = [];

while ($row = mysqli_fetch_assoc($queryStokMenipis)) {
    $daftarStokMenipis[] = $row;
}

// Jumlah laporan stok baru untuk owner
$jumlahLaporanStok = 0;

if ($role === 'owner') {

    // Hitung hanya laporan yang masih memiliki produk stok menipis
    $queryLaporanStok = mysqli_query($conn, "
        SELECT COUNT(*) AS total
        FROM stock_reports sr
        WHERE sr.status = 'baru'
        AND EXISTS (
            SELECT 1
            FROM stock_report_details srd
            INNER JOIN products p
                ON p.id = srd.produk_id
            WHERE srd.report_id = sr.id
            AND p.stok <= p.stok_minimum
            AND p.stok_minimum > 0
        )
    ");

    $jumlahLaporanStok = mysqli_fetch_assoc($queryLaporanStok)['total'];
}

// Buat pesan WhatsApp
$pesanWhatsApp = "Halo Owner, berikut laporan stok produk yang menipis:\n\n";

foreach ($daftarStokMenipis as $produk) {
    $pesanWhatsApp .=
        "- " . $produk['nama_barang'] .
        " (Stok: " . $produk['stok'] .
        ", Minimum: " . $produk['stok_minimum'] . ")\n";
}

$pesanWhatsApp .= "\nMohon dilakukan pengecekan dan pengisian stok. Terima kasih.";

$linkWhatsApp = "https://wa.me/6285814509136?text=" . urlencode($pesanWhatsApp);

// Grafik penjualan 7 hari terakhir: kasir + siswa selesai
$queryGrafik = mysqli_query($conn, "
    SELECT
        tanggal,
        SUM(total_penjualan) AS total_penjualan
    FROM (
        SELECT
            DATE(tanggal) AS tanggal,
            total AS total_penjualan
        FROM transactions
        WHERE DATE(tanggal) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
          AND DATE(tanggal) <= CURDATE()
          AND status != 'dibatalkan'

        UNION ALL

        SELECT
            DATE(tanggal) AS tanggal,
            total AS total_penjualan
        FROM student_orders
        WHERE DATE(tanggal) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
          AND DATE(tanggal) <= CURDATE()
          AND status = 'selesai'
    ) AS gabungan_penjualan
    GROUP BY tanggal
    ORDER BY tanggal ASC
");

// Simpan hasil query berdasarkan tanggal
$dataGrafik = [];

while ($row = mysqli_fetch_assoc($queryGrafik)) {
    $dataGrafik[$row['tanggal']] = (float) $row['total_penjualan'];
}

// Siapkan 7 hari, termasuk hari tanpa transaksi
$penjualanPerHari = [];

for ($i = 6; $i >= 0; $i--) {
    $tanggal = date('Y-m-d', strtotime("-$i days"));

    $penjualanPerHari[] = [
        'tanggal' => $tanggal,
        'total' => $dataGrafik[$tanggal] ?? 0
    ];
}

// Total penjualan selama 7 hari
$totalPenjualan7Hari = array_sum(array_column($penjualanPerHari, 'total'));

// Nilai tertinggi untuk grafik
$penjualanTertinggi = max(array_column($penjualanPerHari, 'total'));

if ($penjualanTertinggi <= 0) {
    $penjualanTertinggi = 1;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard POS Kantin</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f1f5f9;
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background: #172554;
            color: white;
            padding: 25px 20px;
        }

        .sidebar h2 {
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 14px;
            margin-bottom: 8px;
            border-radius: 8px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #2563eb;
        }

        .badge-pesanan {
            display: inline-block;
            background: #ef4444;
            color: white;
            font-size: 12px;
            padding: 3px 8px;
            border-radius: 20px;
            margin-left: 5px;
            font-weight: bold;
        }

        .main {
            flex: 1;
            padding: 30px;
            min-width: 0;
        }

        .header {
            background: white;
            padding: 22px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px #00000010;
        }

        .card h3 {
            color: #64748b;
            margin-bottom: 15px;
        }

        .card p {
            font-size: 28px;
            font-weight: bold;
            color: #1e40af;
        }

        /* Peringatan stok menipis */
        .stock-alert {
            background: #fee2e2;
            border: 1px solid #fca5a5;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .stock-alert h3 {
            color: #991b1b;
            margin-bottom: 10px;
        }

        .stock-description {
            color: #7f1d1d;
            margin-bottom: 15px;
        }

        .stock-item {
            color: #7f1d1d;
            margin-bottom: 8px;
        }

        .stock-button {
            display: inline-block;
            padding: 12px 18px;
            border-radius: 8px;
            text-decoration: none;
            margin-top: 15px;
            margin-right: 8px;
            font-weight: bold;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }

        .report-button {
            background: #2563eb;
            color: white;
        }

        .report-button:hover {
            background: #1d4ed8;
        }

        .whatsapp-button {
            background: #16a34a;
            color: white;
        }

        .whatsapp-button:hover {
            background: #15803d;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-info {
            background: #dbeafe;
            color: #1e40af;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .chart-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-top: 25px;
            box-shadow: 0 2px 8px #00000010;
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .chart-header h3 {
            color: #334155;
            margin-bottom: 7px;
        }

        .chart-header p {
            color: #64748b;
            font-size: 14px;
        }

        .chart-total {
            color: #1e40af;
            font-weight: bold;
            font-size: 18px;
        }

        .chart-area {
            height: 220px;
            display: flex;
            align-items: flex-end;
            gap: 12px;
            border-bottom: 1px solid #cbd5e1;
            padding: 0 5px;
        }

        .bar-column {
            flex: 1;
            min-width: 0;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            align-items: center;
        }

        .bar-track {
            height: 180px;
            width: 100%;
            display: flex;
            align-items: flex-end;
            justify-content: center;
        }

        .bar {
            width: 55%;
            max-width: 55px;
            min-width: 8px;
            background: #3b82f6;
            border-radius: 7px 7px 0 0;
            transition: 0.2s;
        }

        .bar:hover {
            background: #1d4ed8;
        }

        .bar-label {
            height: 30px;
            display: flex;
            align-items: center;
            color: #64748b;
            font-size: 12px;
        }

        .empty-chart {
            text-align: center;
            color: #64748b;
            padding: 20px;
            font-size: 14px;
        }

        @media (max-width: 700px) {
            body {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
            }

            .main {
                padding: 15px;
            }

            .cards {
                grid-template-columns: 1fr;
            }

            .chart-area {
                gap: 5px;
            }

            .bar-label {
                font-size: 10px;
            }
        }
    </style>
</head>

<body>

    <aside class="sidebar">
        <h2>KANTIN MEWAH</h2>

        <a href="index.php" class="active">Dashboard</a>

        <?php if ($role === 'owner'): ?>

            <!-- MENU KHUSUS OWNER -->
            <a href="../produk/index.php">Data Produk</a>
            <a href="../kategori/index.php">Kategori Produk</a>
            <a href="../transaksi/riwayat.php">Riwayat Transaksi</a>
            <a href="../transaksi/riwayat_pesanan.php">Riwayat Pesanan Siswa</a>
            <a href="../laporan/index.php">Laporan Penjualan</a>
            <a href="../pengguna/index.php">Data Pengguna</a>

            <a href="../stok/riwayat.php">
                Riwayat Laporan Stok

                <?php if ($jumlahLaporanStok > 0): ?>
                    <span class="badge-pesanan">
                        <?= (int) $jumlahLaporanStok ?>
                    </span>
                <?php endif; ?>
            </a>

        <?php else: ?>

            <!-- MENU KHUSUS KASIR -->
            <a href="../transaksi/index.php">Transaksi</a>

            <a href="../transaksi/pesanan_siswa.php">
                Pesanan Siswa

                <?php if ($pesananMenunggu > 0): ?>
                    <span class="badge-pesanan">
                        <?= (int) $pesananMenunggu ?>
                    </span>
                <?php endif; ?>
            </a>

            <a href="../transaksi/antrian.php">Antrean Pesanan</a>
            <a href="../transaksi/riwayat.php">Riwayat Transaksi</a>
            <a href="../laporan/index.php">Laporan Penjualan</a>

        <?php endif; ?>

        <a href="../auth/logout.php">Logout</a>
    </aside>

    <main class="main">

        <div class="header">
            <h2>Dashboard</h2>

            <div>
                <?= htmlspecialchars($nama) ?>
                (<?= htmlspecialchars($role) ?>)
            </div>
        </div>

        <!-- Pemberitahuan hasil pengiriman laporan -->
        <?php if (isset($_GET['laporan']) && $_GET['laporan'] === 'berhasil'): ?>

            <div class="alert-success">
                Laporan stok berhasil disimpan dan dapat dilihat oleh owner.
            </div>

        <?php elseif (isset($_GET['laporan']) && $_GET['laporan'] === 'kosong'): ?>

            <div class="alert-info">
                Tidak ada produk yang stoknya menipis.
            </div>

        <?php endif; ?>

        <!-- Peringatan stok menipis khusus kasir -->
        <?php if ($role === 'kasir' && count($daftarStokMenipis) > 0): ?>

            <div class="stock-alert">

                <h3>⚠️ Peringatan Stok Menipis</h3>

                <p class="stock-description">
                    Ada <?= count($daftarStokMenipis) ?> produk yang stoknya menipis.
                </p>

                <?php foreach ($daftarStokMenipis as $produk): ?>

                    <p class="stock-item">
                        <?= htmlspecialchars($produk['nama_barang']) ?>
                        — Stok: <?= (int) $produk['stok'] ?>
                        (Minimum: <?= (int) $produk['stok_minimum'] ?>)
                    </p>

                <?php endforeach; ?>

                <form action="../stok/kirim_laporan.php" method="POST" style="display:inline-block;">

                    <button type="submit" class="stock-button report-button">
                        Kirim Laporan ke Owner
                    </button>

                </form>

                <a href="<?= htmlspecialchars($linkWhatsApp) ?>" target="_blank" rel="noopener noreferrer"
                    class="stock-button whatsapp-button">
                    Hubungi Owner via WhatsApp
                </a>

            </div>

        <?php elseif ($role === 'kasir'): ?>

            <div class="alert-success">
                Semua stok produk masih dalam kondisi aman.
            </div>

        <?php endif; ?>

        <div class="cards">

            <div class="card">
                <h3>Total Produk</h3>
                <p><?= (int) $totalProduk ?></p>
            </div>

            <div class="card">
                <h3>Total Kategori</h3>
                <p><?= (int) $totalKategori ?></p>
            </div>

            <div class="card">
                <h3>Transaksi Hari Ini</h3>
                <p><?= (int) $transaksiHariIni ?></p>
            </div>

            <div class="card">
                <h3>Penjualan Hari Ini</h3>
                <p>
                    Rp <?= number_format((float) $penjualanHariIni, 0, ',', '.') ?>
                </p>
            </div>

        </div>

        <div class="chart-card">

            <div class="chart-header">
                <div>
                    <h3>Grafik Penjualan</h3>
                    <p>Penjualan selama 7 hari terakhir</p>
                </div>

                <div class="chart-total">
                    Rp <?= number_format($totalPenjualan7Hari, 0, ',', '.') ?>
                </div>
            </div>

            <div class="chart-area">

                <?php foreach ($penjualanPerHari as $data): ?>

                    <?php
                    $tinggi = ($data['total'] / $penjualanTertinggi) * 100;
                    $labelTanggal = date('d/m', strtotime($data['tanggal']));
                    $nilaiRupiah = number_format($data['total'], 0, ',', '.');
                    ?>

                    <div class="bar-column">

                        <div class="bar-track">
                            <div class="bar" style="height: <?= $tinggi ?>%;"
                                title="<?= htmlspecialchars($data['tanggal'] . ' - Rp ' . $nilaiRupiah) ?>">
                            </div>
                        </div>

                        <div class="bar-label">
                            <?= $labelTanggal ?>
                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

            <?php if ($totalPenjualan7Hari == 0): ?>
                <div class="empty-chart">
                    Belum ada transaksi penjualan dalam 7 hari terakhir.
                </div>
            <?php endif; ?>

        </div>

    </main>

</body>

</html>