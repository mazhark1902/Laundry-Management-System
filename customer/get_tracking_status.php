<?php
session_name('customer_session');
session_start();
require '../db_connection.php';  // Pastikan koneksi database sudah diimpor

// Waktu timeout dalam detik (misalnya 15 menit = 900 detik)
$timeout_duration =  1800;


// Cek apakah pengguna sudah login dan peran pengguna adalah 'customer'
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    header("Location: ../login_customer.php");
    exit();
}

// Ambil data pengguna dari session
$username = $_SESSION['username'];

// Query untuk mendapatkan data pengguna (misalnya, untuk menampilkan pesanan)
$query = $db->prepare("SELECT * FROM Users WHERE username = ?");
$query->execute([$username]);
$user = $query->fetch();

// Cek apakah session telah kedaluwarsa
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout_duration) {
  // Jika timeout, hapus session dan arahkan ke halaman login
  session_unset();
  session_destroy();
  header("Location: ../login_customer.php");
  exit();
}

// Update waktu aktivitas terakhir jika session masih valid
$_SESSION['last_activity'] = time();

$order_id = $_GET['order_id'] ?? null;

if (!$order_id) {
    echo json_encode(['error' => 'Order ID is required']);
    exit;
}

$query = $db->prepare("SELECT * FROM DeliveryHistory WHERE order_id = ?");
$query->execute([$order_id]);
$history = $query->fetchAll(PDO::FETCH_ASSOC);

if ($history) {
    $steps = [];
    foreach ($history as $event) {
        $steps[] = [
            'status' => $event['status'],
            'created_at' => $event['created_at']
        ];
    }
    echo json_encode(['steps' => $steps]);
} else {
    echo json_encode(['error' => 'No history found for this order']);
}
?>
