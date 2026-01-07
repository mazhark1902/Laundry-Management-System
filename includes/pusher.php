<?php
require_once '../vendor/autoload.php';  // Pastikan autoload sudah benar

$options = array(
    'cluster' => 'ap1',
    'useTLS' => true
);

$pusher = new Pusher\Pusher(
    'f48f0a3dd9d758543fb1',
    'd3d107f4e323dc4bb4d3',
    '1906167',
    $options
);
?>
