<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Hanya Owner yang boleh menambah pengguna
if (($_SESSION['role'] ?? '') !== 'owner') {
    die("Akses ditolak. Halaman ini hanya untuk Owner.");
}

require_once "../config/database.php";

$error = "";
$nama = "";
$username = "";
$role = "kasir";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'kasir';

    if ($nama === "" || $username === "" || $password === "") {
        $error = "Semua kolom wajib diisi.";
    } elseif (!in_array($role, ['owner', 'kasir'], true)) {
        $error = "Role tidak valid.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } else {
        // Periksa username agar tidak duplikat
        $cek = mysqli_prepare($conn, "
            SELECT id FROM users WHERE username = ?
        ");

        mysqli_stmt_bind_param($cek, "s", $username);
        mysqli_stmt_execute($cek);

        $hasil = mysqli_stmt_get_result($cek);
        $sudahAda = mysqli_num_rows($hasil) > 0;

        mysqli_stmt_close($cek);

        if ($sudahAda) {
            $error = "Username sudah digunakan.";
        } else {
            // Amankan password dengan hash
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = mysqli_prepare($conn, "
                INSERT INTO users (nama, username, password, role)
                VALUES (?, ?, ?, ?)
            ");

            mysqli_stmt_bind_param(
                $stmt,
                "ssss",
                $nama,
                $username,
                $passwordHash,
                $role
            );

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);

                header("Location: index.php");
                exit;
            } else {
                $error = "Gagal menambahkan pengguna.";
            }

            mysqli_stmt_close($stmt);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Pengguna</title>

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
            background: white;
            padding: 25px;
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
    </style>
</head>

<body>

    <div class="container">

        <h2>Tambah Pengguna</h2>

        <?php if ($error !== ""): ?>
            <p class="error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST">

            <label>Nama Lengkap</label>
            <input type="text" name="nama" value="<?= htmlspecialchars($nama) ?>" required>

            <label>Username</label>
            <input type="text" name="username" value="<?= htmlspecialchars($username) ?>" required>

            <label>Password</label>
            <input type="password" name="password" required>

            <label>Role</label>
            <select name="role" required>
                <option value="kasir" <?= $role === 'kasir' ? 'selected' : '' ?>>
                    Kasir
                </option>

                <option value="owner" <?= $role === 'owner' ? 'selected' : '' ?>>
                    Owner
                </option>
            </select>

            <button type="submit">Simpan Pengguna</button>

            <a href="index.php" class="kembali">Kembali</a>

        </form>

    </div>

</body>

</html>