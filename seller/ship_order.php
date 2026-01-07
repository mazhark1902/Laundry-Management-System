<?php
session_name('seller_session');
session_start();
require '../db_connection.php';  // Pastikan db_connection.php diimpor

// Cek apakah user sudah login sebagai seller
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'seller') {
    header("Location: ../login_seller.php");
    exit();
}

// Ambil order_id dan seller_id dari form
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['order_id'], $_POST['seller_id'])) {
    $order_id = $_POST['order_id'];
    $seller_id = $_POST['seller_id'];

    // Query untuk update status order menjadi 'dalam pengiriman'
    $query = $db->prepare("UPDATE orders SET status = 'dalam pengiriman' WHERE id = ? AND seller_id = ?");
    $query->execute([$order_id, $seller_id]);

    // Cek jika update berhasil
    if ($query->rowCount() > 0) {
        // Menambahkan status ke tabel DeliveryHistory
        $deliveryHistoryQuery = $db->prepare("INSERT INTO DeliveryHistory (order_id, status) VALUES (?, 'dalam pengiriman')");
        $deliveryHistoryQuery->execute([$order_id]);

        // Ambil nama seller dari tabel Sellers
        $sellerQuery = $db->prepare("SELECT username FROM Sellers WHERE id = ?");
        $sellerQuery->execute([$seller_id]);
        $seller = $sellerQuery->fetch(PDO::FETCH_ASSOC);

        if ($seller) {
            $seller_name = $seller['username'];

            // Ambil user_id (customer) dari tabel orders
            $orderQuery = $db->prepare("SELECT user_id FROM Orders WHERE id = ?");
            $orderQuery->execute([$order_id]);
            $order = $orderQuery->fetch(PDO::FETCH_ASSOC);

            if ($order) {
                $user_id = $order['user_id'];
                $message = "Pesanan kamu sudah selesai dan akan diantar oleh ibu/bapak: $seller_name";  // Pesan notifikasi

                // Menyimpan notifikasi ke dalam tabel notifications
                $notificationQuery = $db->prepare("INSERT INTO Notifications2 (user_id, seller_id, order_id, message, is_read) VALUES (?, ?, ?, ?, 0)");
                $notificationQuery->execute([$user_id, $seller_id, $order_id, $message]);

                // Redirect ke halaman order setelah sukses
                header("Location: order.php?status=shipped");  // Arahkan ke halaman order dengan status success
                exit();
            } else {
                // Jika order tidak ditemukan
                echo "Order tidak ditemukan.";
            }
        } else {
            // Jika nama seller tidak ditemukan
            echo "Seller tidak ditemukan.";
        }
    } else {
        // Jika update gagal
        echo "Gagal mengupdate status order.";
    }
} else {
    // Jika request tidak valid
    echo "Data tidak valid.";
}
?>
