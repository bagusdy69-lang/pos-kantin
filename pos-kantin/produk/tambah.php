<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/database.php";

// Ambil daftar kategori
$kategori = mysqli_query($conn, "
    SELECT * FROM categories
    ORDER BY nama_kategori
");

$error = "";

// Lokasi folder uploads/produk
$folderUpload = dirname(__DIR__)
    . DIRECTORY_SEPARATOR . "uploads"
    . DIRECTORY_SEPARATOR . "produk"
    . DIRECTORY_SEPARATOR;

// Proses ketika formulir dikirim
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $kode = trim($_POST['kode_barang'] ?? '');
    $nama = trim($_POST['nama_barang'] ?? '');
    $kategori_id = (int) ($_POST['kategori_id'] ?? 0);
    $harga_beli = (float) ($_POST['harga_beli'] ?? 0);
    $harga_jual = (float) ($_POST['harga_jual'] ?? 0);
    $stok = (int) ($_POST['stok'] ?? 0);
    $stok_minimum = (int) ($_POST['stok_minimum'] ?? 5);

    $namaGambar = null;

    if (
        $kode === '' ||
        $nama === '' ||
        $kategori_id <= 0 ||
        $harga_jual <= 0 ||
        $harga_beli < 0 ||
        $stok < 0 ||
        $stok_minimum < 0
    ) {
        $error = "Lengkapi data dengan benar.";
    } else {

        // Proses upload foto jika dipilih
        if (
            isset($_FILES['gambar']) &&
            $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {

                $error = "Gagal mengunggah foto.";

            }
            if ($_FILES['gambar']['size'] > 5 * 1024 * 1024) {
                $error = "Ukuran gambar maksimal 5 MB.";
            } else {

                $tmpFile = $_FILES['gambar']['tmp_name'];

                // Periksa apakah file benar-benar gambar
                $infoGambar = @getimagesize($tmpFile);
                $mime = $infoGambar['mime'] ?? '';

                $formatDiizinkan = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (
                    !$infoGambar ||
                    !isset($formatDiizinkan[$mime])
                ) {

                    $error = "Format foto harus JPG, PNG, atau WEBP.";

                } else {

                    // Buat folder penyimpanan foto jika belum tersedia
                    if (!is_dir($folderUpload)) {

                        if (!@mkdir($folderUpload, 0777, true) && !is_dir($folderUpload)) {
                            $error = "Folder uploads/produk gagal dibuat. Silakan buat folder secara manual.";
                        }
                    }

                    // Pastikan folder dapat ditulisi
                    if (
                        $error === '' &&
                        !is_writable($folderUpload)
                    ) {
                        $error = "Folder uploads/produk tidak dapat digunakan untuk menyimpan foto.";
                    }

                    // Simpan foto
                    if ($error === '') {

                        $namaGambar = bin2hex(random_bytes(16))
                            . "." . $formatDiizinkan[$mime];

                        $tujuanUpload = $folderUpload . $namaGambar;

                        if (!move_uploaded_file($tmpFile, $tujuanUpload)) {

                            $error = "Foto gagal disimpan ke folder uploads/produk.";
                            $namaGambar = null;
                        }
                    }
                }
            }
        }

        // Simpan data produk ke database
        if ($error === '') {

            $sql = "INSERT INTO products
                    (
                        kode_barang,
                        nama_barang,
                        gambar,
                        kategori_id,
                        harga_beli,
                        harga_jual,
                        stok,
                        stok_minimum
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = mysqli_prepare($conn, $sql);

            if ($stmt) {

                mysqli_stmt_bind_param(
                    $stmt,
                    "sssiddii",
                    $kode,
                    $nama,
                    $namaGambar,
                    $kategori_id,
                    $harga_beli,
                    $harga_jual,
                    $stok,
                    $stok_minimum
                );

                if (mysqli_stmt_execute($stmt)) {

                    mysqli_stmt_close($stmt);

                    header("Location: index.php");
                    exit;

                } else {

                    $error = "Gagal menyimpan produk: "
                        . mysqli_stmt_error($stmt);

                    mysqli_stmt_close($stmt);

                    // Hapus foto jika penyimpanan database gagal
                    if ($namaGambar !== null) {

                        $file = $folderUpload . $namaGambar;

                        if (file_exists($file)) {
                            unlink($file);
                        }
                    }
                }

            } else {

                $error = "Gagal menyiapkan penyimpanan produk.";

                // Hapus foto jika query gagal disiapkan
                if ($namaGambar !== null) {

                    $file = $folderUpload . $namaGambar;

                    if (file_exists($file)) {
                        unlink($file);
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Produk</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            padding: 25px;
        }

        .form-box {
            background: white;
            max-width: 500px;
            padding: 25px;
            border-radius: 10px;
        }

        label {
            display: block;
            margin-top: 15px;
        }

        input,
        select {
            width: 100%;
            padding: 10px;
            margin-top: 6px;
            box-sizing: border-box;
        }

        button {
            margin-top: 20px;
            padding: 12px 20px;
            background: #2563eb;
            color: white;
            border: none;
            cursor: pointer;
            border-radius: 5px;
        }

        button:hover {
            background: #1d4ed8;
        }

        .error {
            color: red;
            margin-bottom: 10px;
        }

        .preview {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 8px;
            margin-top: 10px;
            display: none;
        }
    </style>
</head>

<body>

    <div class="form-box">

        <h2>Tambah Produk</h2>

        <?php if ($error !== ''): ?>
            <p class="error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <label>Kode Barang</label>
            <input type="text" name="kode_barang" required value="<?= htmlspecialchars($_POST['kode_barang'] ?? '') ?>">

            <label>Nama Barang</label>
            <input type="text" name="nama_barang" required value="<?= htmlspecialchars($_POST['nama_barang'] ?? '') ?>">

            <label>Kategori</label>

            <select name="kategori_id" required>
                <option value="">-- Pilih Kategori --</option>

                <?php while ($k = mysqli_fetch_assoc($kategori)): ?>

                    <option value="<?= (int) $k['id'] ?>" <?= (($_POST['kategori_id'] ?? '') == $k['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($k['nama_kategori']) ?>
                    </option>

                <?php endwhile; ?>
            </select>

            <label>Foto Makanan</label>

            <input type="file" name="gambar" accept=".jpg,.jpeg,.png,.webp" id="gambar">

            <img id="preview" class="preview" alt="Preview foto makanan">

            <small>Format JPG, PNG, WEBP. Maksimal 5 MB.</small>

            <label>Harga Beli</label>
            <input type="number" name="harga_beli" min="0" value="<?= htmlspecialchars($_POST['harga_beli'] ?? '0') ?>">

            <label>Harga Jual</label>
            <input type="number" name="harga_jual" min="0" required
                value="<?= htmlspecialchars($_POST['harga_jual'] ?? '') ?>">

            <label>Stok</label>
            <input type="number" name="stok" min="0" value="<?= htmlspecialchars($_POST['stok'] ?? '0') ?>">

            <label>Stok Minimum</label>
            <input type="number" name="stok_minimum" min="0"
                value="<?= htmlspecialchars($_POST['stok_minimum'] ?? '5') ?>">

            <button type="submit">Simpan Produk</button>

            <a href="index.php">Kembali</a>

        </form>

    </div>

    <script>
        document.getElementById('gambar').addEventListener('change', function () {

            const preview = document.getElementById('preview');

            if (this.files && this.files[0]) {

                preview.src = URL.createObjectURL(this.files[0]);
                preview.style.display = 'block';

            } else {

                preview.style.display = 'none';
                preview.removeAttribute('src');

            }
        });
    </script>

</body>

</html>