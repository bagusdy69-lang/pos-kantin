<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Hanya Owner yang boleh mengedit pengguna
if (($_SESSION['role'] ?? '') !== 'owner') {
    die("Akses ditolak. Halaman ini hanya untuk Owner.");
}

require_once "../config/database.php";

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    die("ID pengguna tidak valid.");
}

// Ambil data pengguna
$stmt = mysqli_prepare($conn, "
    SELECT id, nama, username, role
    FROM users
    WHERE id = ?
");

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$pengguna = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$pengguna) {
    die("Pengguna tidak ditemukan.");
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $role = $_POST['role'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($nama === "" || $username === "") {
        $error = "Nama dan username wajib diisi.";
    } elseif (!in_array($role, ['owner', 'kasir'], true)) {
        $error = "Role tidak valid.";
    } else {
        // Periksa username duplikat
        $cek = mysqli_prepare($conn, "
            SELECT id
            FROM users
            WHERE username = ? AND id != ?
        ");

        mysqli_stmt_bind_param($cek, "si", $username, $id);
        mysqli_stmt_execute($cek);

        $hasil = mysqli_stmt_get_result($cek);
        $duplikat = mysqli_num_rows($hasil) > 0;

        mysqli_stmt_close($cek);

        if ($duplikat) {
            $error = "Username sudah digunakan pengguna lain.";
        } elseif ($password !== "" && strlen($password) < 6) {
            $error = "Password baru minimal 6 karakter.";
        } else {
            if ($password !== "") {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $update = mysqli_prepare($conn, "
                    UPDATE users
                    SET nama = ?, username = ?, password = ?, role = ?
                    WHERE id = ?
                ");

                mysqli_stmt_bind_param(
                    $update,
                    "ssssi",
                    $nama,
                    $username,
                    $passwordHash,
                    $role,
                    $id
                );
            } else {
                $update = mysqli_prepare($conn, "
                    UPDATE users
                    SET nama = ?, username = ?, role = ?
                    WHERE id = ?
                ");

                mysqli_stmt_bind_param(
                    $update,
                    "sssi",
                    $nama,
                    $username,
                    $role,
                    $id
                );
            }

            if (mysqli_stmt_execute($update)) {
                mysqli_stmt_close($update);
                header("Location: index.php");
                exit;
            } else {
                $error = "Gagal memperbarui pengguna.";
                mysqli_stmt_close($update);
            }
        }
    }

    // Pertahankan data yang sudah diketik jika ada kesalahan
    $pengguna['nama'] = $nama;
    $pengguna['username'] = $username;
    $pengguna['role'] = $role;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Pengguna</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            padding: 25px;
            background: #f1f5f9;
        }

        .container {
            max-width: 550px;
            margin: auto;
            padding: 25px;
            background: white;
            border-radius: 10px;
        }

        h2 {
            margin-top: 0;
            color: #1e293b;
        }

        label {
            display: block;
            margin: 15px 0 7px;
            font-weight: bold;
        }

        input,
        select {
            width: 100%;
            padding: 11px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
        }

        button,
        .kembali {
            display: inline-block;
            margin-top: 20px;
            padding: 11px 16px;
            border: none;
            border-radius: 6px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            cursor: pointer;
        }

        .kembali {
            background: #64748b;
        }

        .error {
            padding: 10px;
            background: #fee2e2;
            color: #b91c1c;
            border-radius: 6px;
        }

        .catatan {
            color: #64748b;
            font-size: 13px;
        }
    </style>
</head>

<body>

    <div class="container">

        <h2>Edit Pengguna</h2>

        <?php if ($error !== ""): ?>
            <p class="error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST">

            <label>Nama Lengkap</label>
            <input type="text" name="nama" value="<?= htmlspecialchars($pengguna['nama']) ?>" required>

            <label>Username</label>
            <input type="text" name="username" value="<?= htmlspecialchars($pengguna['username']) ?>" required>

            <label>Password Baru</label>
            <input type="password" name="password" placeholder="Kosongkan jika tidak ingin mengganti">

            <p class="catatan">
                Password minimal 6 karakter jika ingin diganti.
            </p>

            <label>Role</label>
            <select name="role" required>
                <option value="kasir" <?= $pengguna['role'] === 'kasir' ? 'selected' : '' ?>>
                    Kasir
                </option>

                <option value="owner" <?= $pengguna['role'] === 'owner' ? 'selected' : '' ?>>
                    Owner
                </option>
            </select>

            <button type="submit">Simpan Perubahan</button>

            <a href="index.php" class="kembali">Kembali</a>

        </form>

    </div>

</body>

</html>