<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/database.php";

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    die("ID produk tidak valid.");
}

// Ambil data produk
$stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$produk = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$produk) {
    die("Produk tidak ditemukan.");
}

// Ambil kategori
$kategori = mysqli_query($conn, "
    SELECT * FROM categories ORDER BY nama_kategori
");

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $kode = trim($_POST['kode_barang'] ?? '');
    $nama = trim($_POST['nama_barang'] ?? '');
    $kategori_id = (int) ($_POST['kategori_id'] ?? 0);
    $harga_beli = (float) ($_POST['harga_beli'] ?? 0);
    $harga_jual = (float) ($_POST['harga_jual'] ?? 0);
    $stok = (int) ($_POST['stok'] ?? 0);
    $stok_minimum = (int) ($_POST['stok_minimum'] ?? 0);

    $gambarLama = $produk['gambar'] ?? '';
    $gambarBaru = $gambarLama;
    $fileBaru = "";
    $folderUpload = dirname(__DIR__) . "/uploads/produk/";

    if (
        $kode === '' ||
        $nama === '' ||
        $kategori_id <= 0 ||
        $harga_beli < 0 ||
        $harga_jual < 0 ||
        $stok < 0 ||
        $stok_minimum < 0
    ) {
        $error = "Periksa kembali data produk. Semua nilai harus valid.";
    }

    // Proses upload foto jika pengguna memilih foto baru
    if (
        $error === '' && isset($_FILES['gambar']) &&
        $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
            $error = "Foto gagal diunggah. Silakan coba lagi.";
        } elseif ($_FILES['gambar']['size'] > 5 * 1024 * 1024) {
            $error = "Ukuran foto maksimal 5 MB.";
        } else {
            $jenisFile = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $_FILES['gambar']['tmp_name']);
            finfo_close($finfo);

            if (!isset($jenisFile[$mime])) {
                $error = "Format foto harus JPG, PNG, atau WEBP.";
            } else {
                if (!is_dir($folderUpload)) {
                    if (
                        !@mkdir($folderUpload, 0777, true) &&
                        !is_dir($folderUpload)
                    ) {
                        $error = "Folder uploads/produk gagal dibuat.";
                    }
                }

                if ($error === '' && !is_writable($folderUpload)) {
                    $error = "Folder uploads/produk tidak dapat digunakan.";
                }

                if ($error === '') {
                    $namaFile = bin2hex(random_bytes(16)) . "." . $jenisFile[$mime];
                    $fileBaru = $folderUpload . $namaFile;

                    if (move_uploaded_file($_FILES['gambar']['tmp_name'], $fileBaru)) {
                        $gambarBaru = $namaFile;
                    } else {
                        $fileBaru = "";
                        $error = "Gagal menyimpan foto produk.";
                    }
                }
            }
        }
    }

    if ($error === '') {
        mysqli_begin_transaction($conn);

        try {
            // Kunci dan ambil stok terbaru
            $stmt = mysqli_prepare($conn, "
                SELECT stok FROM products
                WHERE id = ?
                FOR UPDATE
            ");

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $stokLama = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);

            if (!$stokLama) {
                throw new Exception("Produk tidak ditemukan.");
            }

            $stokSebelumnya = (int) $stokLama['stok'];
            $selisihStok = $stok - $stokSebelumnya;

            // Update data produk termasuk foto
            $sql = "UPDATE products SET
                    kode_barang = ?,
                    nama_barang = ?,
                    kategori_id = ?,
                    harga_beli = ?,
                    harga_jual = ?,
                    stok = ?,
                    stok_minimum = ?,
                    gambar = ?
                    WHERE id = ?";

            $stmt = mysqli_prepare($conn, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "ssiddiisi",
                $kode,
                $nama,
                $kategori_id,
                $harga_beli,
                $harga_jual,
                $stok,
                $stok_minimum,
                $gambarBaru,
                $id
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(mysqli_stmt_error($stmt));
            }

            mysqli_stmt_close($stmt);

            // Catat perubahan stok jika jumlahnya berubah
            if ($selisihStok != 0) {
                if ($selisihStok > 0) {
                    $jenis = "masuk";
                    $jumlah = $selisihStok;
                    $keterangan = "Penambahan stok melalui edit produk";
                } else {
                    $jenis = "keluar";
                    $jumlah = abs($selisihStok);
                    $keterangan = "Pengurangan stok melalui edit produk";
                }

                $user_id = (int) $_SESSION['user_id'];

                $stmt = mysqli_prepare($conn, "
                    INSERT INTO stock_movements
                    (produk_id, user_id, jenis, jumlah, keterangan)
                    VALUES (?, ?, ?, ?, ?)
                ");

                mysqli_stmt_bind_param(
                    $stmt,
                    "iisis",
                    $id,
                    $user_id,
                    $jenis,
                    $jumlah,
                    $keterangan
                );

                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception(mysqli_stmt_error($stmt));
                }

                mysqli_stmt_close($stmt);
            }

            mysqli_commit($conn);

            // Hapus foto lama setelah foto baru berhasil disimpan
            if ($fileBaru !== "" && $gambarLama !== "") {
                $fotoLama = $folderUpload . basename($gambarLama);

                if (is_file($fotoLama)) {
                    @unlink($fotoLama);
                }
            }

            header("Location: index.php");
            exit;

        } catch (Exception $e) {
            mysqli_rollback($conn);

            // Hapus foto baru jika proses database gagal
            if ($fileBaru !== "" && is_file($fileBaru)) {
                @unlink($fileBaru);
            }

            $error = "Gagal mengubah produk: " . $e->getMessage();
        }
    }

    // Jika validasi gagal, hapus file baru yang sudah terunggah
    if ($error !== '' && $fileBaru !== "" && is_file($fileBaru)) {
        @unlink($fileBaru);
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk - POS Kantin</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            padding: 25px;
        }

        .form-container {
            background: white;
            padding: 25px;
            max-width: 500px;
            border-radius: 8px;
            margin: auto;
        }

        input,
        select {
            width: 100%;
            padding: 10px;
            margin: 7px 0 15px;
            box-sizing: border-box;
        }

        button {
            background: #2563eb;
            color: white;
            border: none;
            padding: 11px 18px;
            cursor: pointer;
            border-radius: 5px;
        }

        .error {
            color: red;
        }

        .preview {
            width: 150px;
            height: 120px;
            object-fit: cover;
            border-radius: 8px;
            display: block;
            margin: 10px 0 15px;
            border: 1px solid #ddd;
        }

        .info {
            color: #64748b;
            font-size: 13px;
        }
    </style>
</head>

<body>

    <div class="form-container">
        <h2>Edit Produk</h2>

        <?php if ($error !== ""): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <label>Kode Barang</label>
            <input type="text" name="kode_barang" value="<?= htmlspecialchars($produk['kode_barang']) ?>" required>

            <label>Nama Barang</label>
            <input type="text" name="nama_barang" value="<?= htmlspecialchars($produk['nama_barang']) ?>" required>

            <label>Kategori</label>
            <select name="kategori_id" required>
                <option value="">-- Pilih Kategori --</option>

                <?php while ($k = mysqli_fetch_assoc($kategori)): ?>
                    <option value="<?= $k['id'] ?>" <?= $produk['kategori_id'] == $k['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($k['nama_kategori']) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label>Harga Beli</label>
            <input type="number" name="harga_beli" value="<?= htmlspecialchars($produk['harga_beli']) ?>" min="0">

            <label>Harga Jual</label>
            <input type="number" name="harga_jual" value="<?= htmlspecialchars($produk['harga_jual']) ?>" min="0"
                required>

            <label>Stok</label>
            <input type="number" name="stok" value="<?= htmlspecialchars($produk['stok']) ?>" min="0">

            <label>Stok Minimum</label>
            <input type="number" name="stok_minimum" value="<?= htmlspecialchars($produk['stok_minimum']) ?>" min="0">

            <hr>

            <label>Foto Produk</label>

            <?php if (
                !empty($produk['gambar']) &&
                file_exists(dirname(__DIR__) . "/uploads/produk/" . $produk['gambar'])
            ): ?>

                <img class="preview" src="../uploads/produk/<?= htmlspecialchars(rawurlencode($produk['gambar'])) ?>"
                    alt="Foto produk">

            <?php else: ?>
                <p class="info">Belum ada foto produk.</p>
            <?php endif; ?>

            <input type="file" name="gambar" accept="image/jpeg,image/png,image/webp">

            <p class="info">Pilih foto baru jika ingin mengganti foto lama. Maksimal 5 MB.</p>

            <button type="submit">Simpan Perubahan</button>
            <a href="index.php">Batal</a>

        </form>
    </div>

</body>

</html>