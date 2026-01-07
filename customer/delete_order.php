<?php
session_name('customer_session');
session_start();
require '../db_connection.php';

// Pastikan hanya customer yang dapat mengakses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    header("Location: ../login_customer.php");
    exit();
}

// Periksa apakah ada order_id yang dikirimkan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $orderId = $_POST['order_id'];

    // Verifikasi apakah order tersebut ada dan statusnya "Pending"
    $query = $db->prepare("SELECT * FROM Orders WHERE id = ? AND user_id = ? AND status = 'Pending'");
    $query->execute([$orderId, $_SESSION['user_id']]);
    $order = $query->fetch(PDO::FETCH_ASSOC);

    if ($order) {
        // Hapus data terkait di tabel Feedback terlebih dahulu
        $deleteFeedbackQuery = $db->prepare("DELETE FROM Feedback WHERE order_id = ?");
        $deleteFeedbackQuery->execute([$orderId]);

        // Hapus data terkait di tabel Notifications
        $deliveryHistoryQuery = $db->prepare("DELETE FROM deliveryhistory WHERE order_id = ?");
        $deliveryHistoryQuery->execute([$orderId]);
    
        // Hapus data terkait di tabel Notifications
        $deleteNotifications2Query = $db->prepare("DELETE FROM Notifications2 WHERE order_id = ?");
        $deleteNotifications2Query->execute([$orderId]);

        // Hapus data terkait di tabel Notifications
        $deleteNotificationsQuery = $db->prepare("DELETE FROM Notifications WHERE order_id = ?");
        $deleteNotificationsQuery->execute([$orderId]);

        // Hapus detail order terlebih dahulu di tabel OrderDetails
        $deleteDetailsQuery = $db->prepare("DELETE FROM OrderDetails WHERE order_id = ?");
        $deleteDetailsQuery->execute([$orderId]);

        // Hapus order dari tabel Orders
        $deleteQuery = $db->prepare("DELETE FROM Orders WHERE id = ?");
        $deleteQuery->execute([$orderId]);

        // Redirect kembali ke halaman orders dengan pesan sukses
        header("Location: order.php?message=Order+Deleted+Successfully");
    } else {
        // Jika order tidak ditemukan atau tidak dalam status Pending
        header("Location: order.php?error=Order+Not+Found+or+Not+Pending");
    }
} else {
    header("Location: order.php");
    exit();
}
?>
