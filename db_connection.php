<?php
// db_connection.php
try {
    $db = new PDO('mysql:host=localhost;dbname=d_laundry;charset=utf8', 'root', '');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die('Error : ' . $e->getMessage());
}
?>
