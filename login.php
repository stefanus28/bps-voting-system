<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'login') {
    $user = $_POST['username'];
    $password = $_POST['password'];

    // Membuat koneksi ke database
    $open = mysqli_connect("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");

    if (!$open) {
        die("Koneksi ke Database Gagal: " . mysqli_connect_error());
    }

    // Menggunakan prepared statement untuk tabel user
    $sql_user = "SELECT * FROM user WHERE username = ?";
    $stmt_user = mysqli_prepare($open, $sql_user);
    mysqli_stmt_bind_param($stmt_user, "s", $user);
    mysqli_stmt_execute($stmt_user);
    $result_user = mysqli_stmt_get_result($stmt_user);

    // Menggunakan prepared statement untuk tabel admin
    $sql_admin = "SELECT * FROM admin WHERE username = ?";
    $stmt_admin = mysqli_prepare($open, $sql_admin);
    mysqli_stmt_bind_param($stmt_admin, "s", $user);
    mysqli_stmt_execute($stmt_admin);
    $result_admin = mysqli_stmt_get_result($stmt_admin);

    // Cek jika user ditemukan
    if (mysqli_num_rows($result_user) == 1) {
        $row = mysqli_fetch_assoc($result_user);
        if (password_verify($password, $row['password'])) {
            $_SESSION['login'] = 1;
            $_SESSION['user_id'] = $row['ID'];
            $_SESSION['user'] = $user;
            $_SESSION['user_pic'] = $row['pic_url'];
            header("Location: polling_page.php");
            exit();
        } else {
            echo "<script>alert('Username atau Password tidak sesuai!'); window.location='index.php';</script>";
        }
    } elseif (mysqli_num_rows($result_admin) == 1) {
        $row = mysqli_fetch_assoc($result_admin);
        if (password_verify($password, $row['password'])) {
            $_SESSION['login'] = 1;
            $_SESSION['admin'] = true;
            $_SESSION['admin_username'] = $row['username'];
            $_SESSION['admin_id'] = $row['ID'];
            header("Location: admin_page.php");
            exit();
        } else {
            echo "<script>alert('Username atau Password tidak sesuai!'); window.location='index.php';</script>";
        }
    } else {
        echo "<script>alert('Username atau Password tidak sesuai!'); window.location='index.php';</script>";
    }

    // Menutup koneksi
    mysqli_close($open);
}
?>