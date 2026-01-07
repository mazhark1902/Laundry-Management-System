<?php
session_name('seller_session');
session_start();
require '../db_connection.php';  // Pastikan db_connection.php diimpor

// Waktu timeout dalam detik (misalnya 15 menit = 900 detik)
$timeout_duration = 1800;

// Cek jika pengguna tidak login atau bukan seller
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'seller') {
    header("Location: ../login_seller.php");
    exit();
}

// Ambil nama pengguna dari sesi
$username = $_SESSION['username'];

// Query untuk mengambil data seller
$query = $db->prepare("SELECT * FROM Sellers WHERE username = ?");
$query->execute([$username]);
$user = $query->fetch();

// Jika user tidak ditemukan
if (!$user) {
    echo "User tidak ditemukan.";
    exit();
}

// Cek apakah session sudah expired
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout_duration) {
    session_unset();
    session_destroy();
    header("Location: ../login_seller.php");
    exit();
}

// Update waktu aktivitas terakhir
$_SESSION['last_activity'] = time();

// Mendapatkan status dari URL, default 'all' jika tidak ada
$status = isset($_GET['status']) ? $_GET['status'] : 'all';

// Query untuk mengambil orders berdasarkan status
if ($status === 'all') {
    // Jika status 'all', ambil semua data order
    $query = $db->prepare("SELECT * FROM Orders WHERE seller_id = :seller_id");
    $query->execute(['seller_id' => $user['id']]);
} else {
    // Jika ada status tertentu, ambil data dengan status yang sesuai
    $query = $db->prepare("SELECT * FROM Orders WHERE status = :status AND seller_id = :seller_id");
    $query->execute(['status' => $status, 'seller_id' => $user['id']]);
}

// Loop untuk menampilkan data pesanan
while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
    // Menampilkan informasi order
    echo "<div class='bg-white p-4 mb-4 shadow rounded'>
            <div class='flex justify-between'>
                <div><strong>Order ID:</strong> {$row['id']}</div>
                <div><strong>Date:</strong> {$row['created_at']}</div>
            </div>
            <div class='flex justify-between'>
                <div><strong>Status:</strong> {$row['status']}</div>
                <div><strong>Total Fee:</strong> {$row['total_fee']}</div>
            </div>
            <div class='flex justify-between'>
                <div><strong>Service Type:</strong> {$row['service_type_id']}</div>
                <div><strong>Payment Method:</strong> {$row['payment_method_id']}</div>
            </div>";
    
    // Kondisional untuk tombol-tombol aksi
    if ($row['status'] == 'Pending') {
        // Jika status 'Pending', tampilkan tombol untuk mengambil order
        echo "<button onclick='takeOrder({$row['id']})' class='mt-4 px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-700'>
                Take Order
              </button>";
    } elseif ($row['status'] == 'Payment Ready') {
        // Jika status 'Payment Ready', tampilkan tombol untuk memulai pekerjaan
        echo "<button onclick='startWork({$row['id']})' class='mt-4 px-4 py-2 bg-yellow-500 text-white rounded hover:bg-yellow-700'>
                Start Work
              </button>";
    } elseif ($row['status'] == 'In Progress') {
        // Jika status 'In Progress', tampilkan tombol untuk mengirim order
        echo "<button onclick='sendOrder({$row['id']})' class='mt-4 px-4 py-2 bg-green-500 text-white rounded hover:bg-green-700'>
                Send Order
              </button>";
    } elseif ($row['status'] == 'In Delivery') {
        // Jika status 'In Delivery', tampilkan tombol untuk menandai order selesai
        echo "<button onclick='completeOrder({$row['id']})' class='mt-4 px-4 py-2 bg-red-500 text-white rounded hover:bg-red-700'>
                Complete Order
              </button>";
    }

    // Tampilkan tombol untuk melihat detail order
    echo "<button onclick='viewDetail({$row['id']})' class='mt-4 px-4 py-2 bg-gray-500 text-white rounded hover:bg-gray-700'>
            View Details
          </button>
          </div>";
}
?>

?>
