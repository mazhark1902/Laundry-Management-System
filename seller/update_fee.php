<?php
session_name('seller_session');
session_start();
require '../db_connection.php';  // Pastikan db_connection.php diimpor

// Waktu timeout dalam detik (misalnya 15 menit = 900 detik)
$timeout_duration =  1800;

// Cek apakah user sudah login sebagai seller
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'seller') {
    header("Location: ../login_seller.php");
    exit();
}

// Ambil nama pengguna dari sesi
$username = $_SESSION['username'];

// Query untuk mengambil data user
$query = $db->prepare("SELECT * FROM Sellers WHERE username = ?");
$query->execute([$username]);
$user = $query->fetch();

// Jika user tidak ditemukan
if (!$user) {
    echo "User tidak ditemukan.";
    exit();
}

// Cek apakah session telah kedaluwarsa
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout_duration) {
    // Jika timeout, hapus session dan arahkan ke halaman login
    session_unset();
    session_destroy();
    header("Location: ../login_seller.php");
    exit();
}

// Update waktu aktivitas terakhir jika session masih valid
$_SESSION['last_activity'] = time();

// Pastikan fee dan order_id diterima dari form
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['fee'], $_POST['order_id'], $_FILES['proof'])) {
    // Ambil fee dan order_id dari form
    $fee = $_POST['fee'];
    $order_id = $_POST['order_id'];

    // Menangani file upload
    $proof = $_FILES['proof'];
    $proof_filename = "seller_" . $order_id . "." . pathinfo($proof['name'], PATHINFO_EXTENSION);
    $proof_filepath = "../seller/proof_seller/" . $proof_filename;

    // Validasi file upload (hanya .jpg dan .png)
    if ($proof['type'] != 'image/jpeg' && $proof['type'] != 'image/png') {
        echo "Hanya file JPG atau PNG yang diperbolehkan.";
        exit();
    }

    // Pindahkan file upload ke folder yang sesuai
    if (!move_uploaded_file($proof['tmp_name'], $proof_filepath)) {
        echo "Gagal mengunggah bukti pembayaran.";
        exit();
    }

    // Menyimpan fee dan proof ke dalam tabel orders
    $updateQuery = $db->prepare("UPDATE Orders SET total_fee = ?, proof2 = ?, status = 'payment siap dibayar' WHERE id = ?");
    $updateQuery->execute([$fee, $proof_filepath, $order_id]);

    // Cek apakah query update berhasil
    if ($updateQuery->rowCount() > 0) {
        // Ambil user_id dari tabel Orders berdasarkan order_id
        $userQuery = $db->prepare("SELECT user_id FROM Orders WHERE id = ?");
        $userQuery->execute([$order_id]);
        $user = $userQuery->fetch();
        $user_id = $user['user_id'];

        // Masukkan notifikasi untuk user yang bersangkutan
        $notificationMessage = 'Pesananmu sudah ditimbang dan siap dibayar, mohon untuk bayar sesuai harga yang diberikan';
        $notificationQuery = $db->prepare("INSERT INTO Notifications2 (user_id, seller_id, order_id, message, is_read) VALUES (?, ?, ?, ?, 0)");
        $notificationQuery->execute([$user_id, $_SESSION['user_id'], $order_id, $notificationMessage]);

        // Redirect ke halaman order setelah update sukses
        header("Location: order.php?status=updated&order_id=" . $order_id);
        exit();
    } else {
        echo "Gagal memperbarui data pesanan.";
        exit();
    }
}
?>
