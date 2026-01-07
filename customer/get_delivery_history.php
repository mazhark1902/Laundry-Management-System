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


// Ambil order_id dari URL
$orderId = isset($_GET['order_id']) ? $_GET['order_id'] : die('Order ID tidak ditemukan');

// Query untuk mengambil history pengiriman berdasarkan order_id
$query = $db->prepare("SELECT * FROM DeliveryHistory WHERE order_id = ? ORDER BY created_at DESC");
$query->execute([$orderId]);

// Ambil data pengiriman
$deliveryHistory = $query->fetchAll(PDO::FETCH_ASSOC);

// Menyusun data untuk dikirim kembali ke front-end
$response = [
    'latestStatus' => $deliveryHistory[0]['status'] ?? 'Pending', // Status terbaru
    'timestamps' => [] // Menyimpan waktu untuk setiap langkah
];

// Menambahkan timestamps untuk setiap langkah (opsional)
$steps = [
    "Pending", 
    "dalam pengambilan", 
    "sudah dibayar", 
    "sedang dikerjakan", 
    "dalam pengiriman", 
    "pesanan selesai", 
    "telah dirating"
];

foreach ($steps as $step) {
    $timestamp = null;
    foreach ($deliveryHistory as $history) {
        if ($history['status'] == $step) {
            $timestamp = $history['created_at'];
            break;
        }
    }
    $response['timestamps'][$step] = $timestamp;
}

// Kirimkan data sebagai JSON
header('Content-Type: application/json');
echo json_encode($response);
?>
