<?php
session_name('seller_session');
require '../db_connection.php';

// Ambil parameter dari URL
$order_id = $_GET['order_id'];
$status = $_GET['status'];

// Update status pesanan
$query = $db->prepare("UPDATE Orders SET status = :status WHERE id = :order_id");
$query->execute(['status' => $status, 'order_id' => $order_id]);

if ($query) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}
?>
