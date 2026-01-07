<?php
session_name('seller_session'); // Menggunakan session seller
session_start();
require '../db_connection.php';  // Pastikan db_connection.php diimpor

// Pastikan hanya seller yang dapat mengakses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'seller') {
    header("Location: ../login_seller.php");
    exit();
}

// Periksa apakah ada order_id yang dikirimkan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id']) && isset($_POST['seller_id'])) {
    $orderId = $_POST['order_id'];
    $sellerId = $_POST['seller_id'];

    // Verifikasi apakah order tersebut ada dan statusnya "Sudah Dibayar"
    $query = $db->prepare("SELECT * FROM Orders WHERE id = ? AND status = 'sudah dibayar'");
    $query->execute([$orderId]);
    $order = $query->fetch(PDO::FETCH_ASSOC);

    if ($order) {
        // Update status order menjadi "Sedang Dikerjakan" dan isi seller_id
        $updateQuery = $db->prepare("UPDATE Orders SET status = 'sedang dikerjakan', seller_id = ? WHERE id = ?");
        $updateQuery->execute([$sellerId, $orderId]);

        // Menambahkan status ke tabel DeliveryHistory
        $deliveryHistoryQuery = $db->prepare("INSERT INTO DeliveryHistory (order_id, status) VALUES (?, 'sedang dikerjakan')");
        $deliveryHistoryQuery->execute([$orderId]);

        // Setelah order berhasil diupdate, masukkan notifikasi
        $userId = $order['user_id'];  // Ambil user_id (customer) yang ada di order
        $notificationMessage = "Pesanan kamu sedang dikerjakan";  // Pesan notifikasi

        // Menyimpan notifikasi ke dalam tabel notifications
        $notificationQuery = $db->prepare("INSERT INTO Notifications2 (user_id, seller_id, order_id, message, is_read) VALUES (?, ?, ?, ?, 0)");
        $notificationQuery->execute([$userId, $sellerId, $orderId, $notificationMessage]);

        // Redirect kembali ke halaman orders dengan pesan sukses
        header("Location: order.php?message=Order+Taken+Successfully");
        exit();
    } else {
        // Jika order tidak ditemukan atau tidak dalam status "Sudah Dibayar"
        header("Location: order.php?error=Order+Not+Found+or+Not+Paid");
        exit();
    }
}
?>
