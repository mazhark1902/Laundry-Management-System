<?php
session_start();
session_unset();  // Menghapus semua session variables
session_destroy(); // Menghancurkan session

// Memeriksa session_name yang sedang aktif
if (session_name() == 'seller_session') {
    // Jika session berasal dari seller, arahkan ke login_seller.php
    header("Location: login_seller.php");
} elseif (session_name() == 'customer_session') {
    // Jika session berasal dari customer, arahkan ke login_customer.php
    header("Location: login_customer.php");
} else {
    // Jika tidak ada session yang aktif, arahkan ke halaman login default (customer, misalnya)
    header("Location: login_customer.php");
}
exit();
?>
