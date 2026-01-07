<?php
session_name('seller_session');
session_start();
require '../db_connection.php';  // Pastikan koneksi database sudah diimpor

// Cek apakah seller sudah login dan memiliki peran yang benar
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'seller') {
    header("Location: ../login_seller.php");
    exit();
}

// Pastikan order_id dan seller_id ada di POST
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['order_id'], $_POST['seller_id'])) {
    $order_id = $_POST['order_id'];
    $seller_id = $_POST['seller_id'];

    // Update status order menjadi 'dalam pengambilan'
    $query = $db->prepare("UPDATE Orders SET status = 'dalam pengambilan', seller_id = ? WHERE id = ?");
    $query->execute([$seller_id, $order_id]);

    // Ambil user_id dari tabel Orders berdasarkan order_id
    $user_query = $db->prepare("SELECT user_id FROM Orders WHERE id = ?");
    $user_query->execute([$order_id]);
    $user = $user_query->fetch();

    // Pastikan user_id ditemukan
    if ($user) {
        $user_id = $user['user_id'];

        // Kirimkan notifikasi ke user
        $message = "Pesanan mu sudah dikonfirmasi, Seller dalam perjalanan penjemputan bajumu";
        
        $notif_query = $db->prepare("INSERT INTO notifications2 (user_id, seller_id, order_id, message, is_read) 
                                     VALUES (?, ?, ?, ?, 0)");  // is_read 0 berarti belum dibaca
        $notif_query->execute([$user_id, $seller_id, $order_id, $message]);
    } else {
        // Jika tidak ditemukan user_id di Orders
        echo "Error: User ID tidak ditemukan!";
        exit();
    }

    // Masukkan status ke dalam tabel DeliveryHistory
    $deliveryHistoryQuery = $db->prepare("INSERT INTO DeliveryHistory (order_id, status) VALUES (?, 'dalam pengambilan')");
    $deliveryHistoryQuery->execute([$order_id]);

    // Redirect ke halaman order setelah sukses
    header("Location: order.php"); // Ganti dengan halaman yang sesuai
    exit();
} else {
    // Jika tidak ada POST data yang diterima, redirect ke halaman sebelumnya
    header("Location: order.php");
    exit();
}
?>
