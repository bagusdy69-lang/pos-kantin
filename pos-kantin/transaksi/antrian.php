<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/database.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$user_id = (int) $_SESSION['user_id'];
$pesan = "";
$error = "";

function aman($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Proses semua tombol
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi = $_POST['aksi'] ?? '';

    try {

        // =====================================
        // KONFIRMASI PEMBAYARAN SISWA
        // =====================================
        if ($aksi === 'konfirmasi_pembayaran') {

            $id = (int) ($_POST['id'] ?? 0);

            if ($id <= 0) {
                throw new Exception("ID pesanan tidak valid.");
            }

            mysqli_begin_transaction($conn);

            $stmt = mysqli_prepare($conn, "
                SELECT id, status, status_pembayaran
                FROM student_orders
                WHERE id = ?
                FOR UPDATE
            ");

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            $pesanan = mysqli_fetch_assoc(
                mysqli_stmt_get_result($stmt)
            );

            mysqli_stmt_close($stmt);

            if (!$pesanan) {
                throw new Exception("Pesanan siswa tidak ditemukan.");
            }

            if (in_array($pesanan['status'], ['selesai', 'dibatalkan'], true)) {
                throw new Exception("Pesanan ini sudah tidak aktif.");
            }

            if ($pesanan['status_pembayaran'] === 'lunas') {
                throw new Exception("Pembayaran sudah dikonfirmasi sebelumnya.");
            }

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
        }

        // =====================================
        // PERUBAHAN STATUS ANTREAN
        // =====================================

        $sumber = $_POST['sumber'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);
        $status_baru = $_POST['status'] ?? '';

        $status_valid = [
            'menunggu',
            'diproses',
            'siap_diambil',
            'selesai',
            'dibatalkan'
        ];

        if (!in_array($sumber, ['kasir', 'siswa'], true)) {
            throw new Exception("Sumber pesanan tidak valid.");
        }

        if ($id <= 0 || !in_array($status_baru, $status_valid, true)) {
            throw new Exception("Data perubahan status tidak valid.");
        }

        mysqli_begin_transaction($conn);

        if ($sumber === 'siswa') {

            // Kunci pesanan siswa
            $stmt = mysqli_prepare($conn, "
                SELECT id, status, stok_dikurangi, status_pembayaran
                FROM student_orders
                WHERE id = ?
                FOR UPDATE
            ");

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            $pesanan = mysqli_fetch_assoc(
                mysqli_stmt_get_result($stmt)
            );

            mysqli_stmt_close($stmt);

            if (!$pesanan) {
                throw new Exception("Pesanan siswa tidak ditemukan.");
            }

            $status_lama = $pesanan['status'];

            // Pesanan harus lunas sebelum diselesaikan
            if (
                $status_baru === 'selesai' &&
                $pesanan['status_pembayaran'] !== 'lunas'
            ) {
                throw new Exception(
                    "Pesanan belum bisa diselesaikan. Konfirmasi pembayaran terlebih dahulu."
                );
            }

            // Periksa urutan status
            $urutan = [
                'menunggu' => 'diproses',
                'diproses' => 'siap_diambil',
                'siap_diambil' => 'selesai'
            ];

            $boleh_batal = (
                $status_lama === 'menunggu' &&
                $status_baru === 'dibatalkan'
            );

            if (
                !isset($urutan[$status_lama]) ||
                $urutan[$status_lama] !== $status_baru
            ) {
                if (!$boleh_batal) {
                    throw new Exception(
                        "Status tidak bisa diubah. Ikuti urutan Menunggu, Diproses, Siap Diambil, lalu Selesai."
                    );
                }
            }

            // Potong stok saat pesanan mulai diproses
            if (
                $status_lama === 'menunggu' &&
                $status_baru === 'diproses' &&
                (int) $pesanan['stok_dikurangi'] === 0
            ) {

                $stmtDetail = mysqli_prepare($conn, "
                    SELECT produk_id, nama_produk, jumlah
                    FROM student_order_details
                    WHERE pesanan_id = ?
                    ORDER BY produk_id ASC
                ");

                mysqli_stmt_bind_param($stmtDetail, "i", $id);
                mysqli_stmt_execute($stmtDetail);

                $hasilDetail = mysqli_stmt_get_result($stmtDetail);
                $details = [];

                while ($detail = mysqli_fetch_assoc($hasilDetail)) {
                    $details[] = $detail;
                }

                mysqli_stmt_close($stmtDetail);

                if (empty($details)) {
                    throw new Exception("Detail pesanan tidak ditemukan.");
                }

                $stmtProduk = mysqli_prepare($conn, "
                    SELECT nama_barang, stok
                    FROM products
                    WHERE id = ?
                    FOR UPDATE
                ");

                $stmtUpdate = mysqli_prepare($conn, "
                    UPDATE products
                    SET stok = stok - ?
                    WHERE id = ? AND stok >= ?
                ");

                $stmtStok = mysqli_prepare($conn, "
                    INSERT INTO stock_movements
                    (produk_id, user_id, jenis, jumlah, keterangan)
                    VALUES (?, ?, 'penjualan', ?, ?)
                ");

                foreach ($details as $detail) {

                    $produk_id = (int) $detail['produk_id'];
                    $jumlah = (int) $detail['jumlah'];

                    if ($produk_id <= 0) {
                        throw new Exception(
                            "Produk " . $detail['nama_produk'] .
                            " tidak memiliki data produk yang valid."
                        );
                    }

                    mysqli_stmt_bind_param(
                        $stmtProduk,
                        "i",
                        $produk_id
                    );

                    mysqli_stmt_execute($stmtProduk);

                    $produk = mysqli_fetch_assoc(
                        mysqli_stmt_get_result($stmtProduk)
                    );

                    if (!$produk) {
                        throw new Exception(
                            "Produk " . $detail['nama_produk'] .
                            " tidak ditemukan."
                        );
                    }

                    if ($jumlah > (int) $produk['stok']) {
                        throw new Exception(
                            "Stok " . $produk['nama_barang'] .
                            " tidak mencukupi. Stok tersedia: " .
                            $produk['stok']
                        );
                    }

                    mysqli_stmt_bind_param(
                        $stmtUpdate,
                        "iii",
                        $jumlah,
                        $produk_id,
                        $jumlah
                    );

                    mysqli_stmt_execute($stmtUpdate);

                    if (mysqli_stmt_affected_rows($stmtUpdate) !== 1) {
                        throw new Exception(
                            "Gagal mengurangi stok " . $produk['nama_barang']
                        );
                    }

                    $keterangan = "Pesanan siswa ID " . $id;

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

                mysqli_stmt_close($stmtProduk);
                mysqli_stmt_close($stmtUpdate);
                mysqli_stmt_close($stmtStok);

                $stmtFlag = mysqli_prepare($conn, "
                    UPDATE student_orders
                    SET stok_dikurangi = 1
                    WHERE id = ?
                ");

                mysqli_stmt_bind_param($stmtFlag, "i", $id);
                mysqli_stmt_execute($stmtFlag);
                mysqli_stmt_close($stmtFlag);
            }

            $stmtUpdateStatus = mysqli_prepare($conn, "
                UPDATE student_orders
                SET status = ?
                WHERE id = ?
            ");

            mysqli_stmt_bind_param(
                $stmtUpdateStatus,
                "si",
                $status_baru,
                $id
            );

            mysqli_stmt_execute($stmtUpdateStatus);
            mysqli_stmt_close($stmtUpdateStatus);

        } else {

            // Transaksi kasir: stok sudah dipotong saat pembayaran
            $stmt = mysqli_prepare($conn, "
                SELECT id, status
                FROM transactions
                WHERE id = ?
                FOR UPDATE
            ");

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            $transaksi = mysqli_fetch_assoc(
                mysqli_stmt_get_result($stmt)
            );

            mysqli_stmt_close($stmt);

            if (!$transaksi) {
                throw new Exception("Transaksi kasir tidak ditemukan.");
            }

            $status_lama = $transaksi['status'];

            $urutan = [
                'menunggu' => 'diproses',
                'diproses' => 'siap_diambil',
                'siap_diambil' => 'selesai'
            ];

            $boleh_batal = (
                $status_lama === 'menunggu' &&
                $status_baru === 'dibatalkan'
            );

            if (
                !isset($urutan[$status_lama]) ||
                $urutan[$status_lama] !== $status_baru
            ) {
                if (!$boleh_batal) {
                    throw new Exception(
                        "Status tidak bisa diubah. Ikuti urutan Menunggu, Diproses, Siap Diambil, lalu Selesai."
                    );
                }
            }

            $stmtUpdateStatus = mysqli_prepare($conn, "
                UPDATE transactions
                SET status = ?
                WHERE id = ?
            ");

            mysqli_stmt_bind_param(
                $stmtUpdateStatus,
                "si",
                $status_baru,
                $id
            );

            mysqli_stmt_execute($stmtUpdateStatus);
            mysqli_stmt_close($stmtUpdateStatus);
        }

        mysqli_commit($conn);

        header("Location: antrian.php?berhasil=1");
        exit;

    } catch (Throwable $e) {

        // Batalkan transaksi database jika terjadi kesalahan
        try {
            mysqli_rollback($conn);
        } catch (Throwable $rollbackError) {
            // Tidak perlu tindakan tambahan
        }

        $error = $e->getMessage();
    }
}

// Pesan berhasil
if (isset($_GET['berhasil'])) {
    if ($_GET['berhasil'] == '2') {
        $pesan = "Pembayaran berhasil dikonfirmasi. Status sekarang Lunas.";
    } else {
        $pesan = "Status pesanan berhasil diperbarui.";
    }
}

// Ambil antrean transaksi kasir
$queryKasir = mysqli_query($conn, "
    SELECT
        t.id,
        t.kode_transaksi,
        t.nomor_antrean,
        t.total,
        t.status,
        t.tanggal,
        u.nama AS nama_kasir
    FROM transactions t
    LEFT JOIN users u ON t.user_id = u.id
    WHERE t.status NOT IN ('selesai', 'dibatalkan')
    ORDER BY t.id ASC
");

// Ambil antrean pesanan siswa
$querySiswa = mysqli_query($conn, "
    SELECT *
    FROM student_orders
    WHERE status NOT IN ('selesai', 'dibatalkan')
    ORDER BY id ASC
");

// Tampilkan status pesanan
function tampilkanStatus($status)
{
    $daftar = [
        'menunggu' => 'Menunggu',
        'diproses' => 'Diproses',
        'siap_diambil' => 'Siap Diambil',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan'
    ];

    return $daftar[$status] ?? $status;
}

// Tampilkan status pembayaran
function tampilkanStatusPembayaran($status)
{
    $daftar = [
        'belum_bayar' => 'Belum Dibayar',
        'menunggu_pembayaran' => 'Menunggu Konfirmasi',
        'lunas' => 'Lunas'
    ];

    return $daftar[$status] ?? $status;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Antrean Pesanan</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            padding: 25px;
            background: #f1f5f9;
            color: #1e293b;
        }

        .container {
            max-width: 1200px;
            margin: auto;
        }

        .header,
        .panel {
            background: white;
            padding: 22px;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        a {
            color: #2563eb;
            text-decoration: none;
        }

        .pesan {
            padding: 13px;
            background: #dcfce7;
            color: #166534;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .error {
            padding: 13px;
            background: #fee2e2;
            color: #991b1b;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }

        th {
            background: #eff6ff;
        }

        select,
        button {
            padding: 9px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 14px;
        }

        button {
            background: #2563eb;
            color: white;
            border: none;
            cursor: pointer;
        }

        button:hover {
            background: #1d4ed8;
        }

        .tombol-lunas {
            background: #16a34a;
            margin-top: 8px;
            width: 100%;
        }

        .tombol-lunas:hover {
            background: #15803d;
        }

        .nomor {
            font-weight: bold;
            color: #1d4ed8;
            font-size: 17px;
        }

        .kosong {
            text-align: center;
            color: #64748b;
            padding: 25px;
        }

        .monitor {
            display: inline-block;
            background: #0f172a;
            color: white;
            padding: 10px 15px;
            border-radius: 7px;
        }

        .lunas {
            color: #15803d;
            font-weight: bold;
        }

        .belum-lunas {
            color: #b45309;
            font-weight: bold;
        }

        @media(max-width: 650px) {
            body {
                padding: 12px;
            }

            .header {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

    <div class="container">

        <div class="header">
            <div>
                <h2>Antrean Pesanan Kantin</h2>
                <p>Kelola pesanan langsung dan pesanan siswa.</p>
            </div>

            <div>
                <a href="../dashboard/index.php">Dashboard</a>
                |
                <a href="monitor.php" target="_blank" class="monitor">
                    Buka Monitor
                </a>
            </div>
        </div>

        <?php if ($pesan): ?>
            <div class="pesan"><?= aman($pesan) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error"><?= aman($error) ?></div>
        <?php endif; ?>

        <!-- ANTREAN PEMBELIAN LANGSUNG -->
        <div class="panel">
            <h3>Antrean Pembelian Langsung</h3>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nomor Antrean</th>
                            <th>Kode Transaksi</th>
                            <th>Kasir</th>
                            <th>Total</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Perbarui</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (mysqli_num_rows($queryKasir) === 0): ?>
                            <tr>
                                <td colspan="7" class="kosong">
                                    Tidak ada antrean pembelian langsung.
                                </td>
                            </tr>
                        <?php endif; ?>

                        <?php while ($row = mysqli_fetch_assoc($queryKasir)): ?>
                            <tr>
                                <td class="nomor">
                                    <?= aman($row['nomor_antrean']) ?>
                                </td>

                                <td><?= aman($row['kode_transaksi']) ?></td>
                                <td><?= aman($row['nama_kasir'] ?? '-') ?></td>

                                <td>
                                    Rp <?= number_format($row['total'], 0, ',', '.') ?>
                                </td>

                                <td><?= aman($row['tanggal']) ?></td>

                                <td><?= aman(tampilkanStatus($row['status'])) ?></td>

                                <td>
                                    <form method="POST">
                                        <input type="hidden" name="sumber" value="kasir">
                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">

                                        <select name="status" required>
                                            <?php if ($row['status'] === 'menunggu'): ?>
                                                <option value="diproses">Diproses</option>
                                                <option value="dibatalkan">Batalkan</option>
                                            <?php elseif ($row['status'] === 'diproses'): ?>
                                                <option value="siap_diambil">Siap Diambil</option>
                                            <?php elseif ($row['status'] === 'siap_diambil'): ?>
                                                <option value="selesai">Selesai</option>
                                            <?php endif; ?>
                                        </select>

                                        <button type="submit">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ANTREAN PESANAN SISWA -->
        <div class="panel">
            <h3>Antrean Pesanan Siswa dari Web</h3>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nomor Antrean</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th>Total</th>
                            <th>Tanggal</th>
                            <th>Status Pesanan</th>
                            <th>Metode Pembayaran</th>
                            <th>Status Pembayaran</th>
                            <th>Perbarui</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (mysqli_num_rows($querySiswa) === 0): ?>
                            <tr>
                                <td colspan="9" class="kosong">
                                    Tidak ada antrean pesanan siswa.
                                </td>
                            </tr>
                        <?php endif; ?>

                        <?php while ($row = mysqli_fetch_assoc($querySiswa)): ?>
                            <tr>
                                <td class="nomor">
                                    <?= aman($row['nomor_antrean']) ?>
                                </td>

                                <td><?= aman($row['nama_siswa']) ?></td>
                                <td><?= aman($row['kelas']) ?></td>

                                <td>
                                    Rp <?= number_format($row['total'], 0, ',', '.') ?>
                                </td>

                                <td><?= aman($row['tanggal']) ?></td>

                                <td>
                                    <?= aman(tampilkanStatus($row['status'])) ?>
                                </td>

                                <td>
                                    <?= $row['metode_pembayaran'] === 'transfer_ewallet'
                                        ? 'Transfer / E-Wallet'
                                        : 'Cash' ?>
                                </td>

                                <td>
                                    <?php if ($row['status_pembayaran'] === 'lunas'): ?>

                                        <span class="lunas">✓ Lunas</span>

                                    <?php else: ?>

                                        <span class="belum-lunas">
                                            <?= aman(tampilkanStatusPembayaran($row['status_pembayaran'])) ?>
                                        </span>

                                        <form method="POST"
                                            onsubmit="return confirm('Pastikan uang sudah diterima atau bukti transfer sudah diperiksa. Konfirmasi pembayaran ini?');">
                                            <input type="hidden" name="aksi" value="konfirmasi_pembayaran">

                                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">

                                            <button type="submit" class="tombol-lunas">
                                                Konfirmasi Pembayaran
                                            </button>
                                        </form>

                                    <?php endif; ?>
                                </td>

                                <td>
                                    <form method="POST">
                                        <input type="hidden" name="sumber" value="siswa">

                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">

                                        <select name="status" required>
                                            <?php if ($row['status'] === 'menunggu'): ?>
                                                <option value="diproses">Diproses</option>
                                                <option value="dibatalkan">Batalkan</option>
                                            <?php elseif ($row['status'] === 'diproses'): ?>
                                                <option value="siap_diambil">Siap Diambil</option>
                                            <?php elseif ($row['status'] === 'siap_diambil'): ?>
                                                <option value="selesai">Selesai</option>
                                            <?php endif; ?>
                                        </select>

                                        <button type="submit">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</body>

</html>