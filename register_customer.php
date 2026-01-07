<?php
require 'db_connection.php'; // File untuk koneksi database

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $email = $_POST['email'];
    $no_phone = $_POST['no_phone'];
    $address = $_POST['address'];

    // Memasukkan data ke tabel Users, termasuk no_phone dan address
    $query = $db->prepare("INSERT INTO Users (username, password, email, no_phone, address) VALUES (?, ?, ?, ?, ?)");
    $query->execute([$username, $password, $email, $no_phone, $address]);

    header("Location: login_customer.php"); // Setelah berhasil register, arahkan ke halaman login
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Customer Register</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet" />
  </head>
  <body>
    <div class="bg-gray-50 font-[sans-serif]">
      <div class="min-h-screen flex flex-col items-center justify-center py-6 px-4">
        <div class="max-w-md w-full">
          <div class="p-8 rounded-2xl bg-white shadow">
            <h2 class="text-gray-800 text-center text-2xl font-bold">Register as Customer</h2>
            <form class="mt-8 space-y-4" method="POST">
              <!-- Username -->
              <div>
                <label class="text-gray-800 text-sm mb-2 block">User name</label>
                <div class="relative flex items-center">
                  <input name="username" type="text" required class="w-full text-gray-800 text-sm border border-gray-300 px-4 py-3 rounded-md outline-blue-600" placeholder="Enter user name" />
                </div>
              </div>
              <!-- Password -->
              <div>
                <label class="text-gray-800 text-sm mb-2 block">Password</label>
                <div class="relative flex items-center">
                  <input name="password" type="password" required class="w-full text-gray-800 text-sm border border-gray-300 px-4 py-3 rounded-md outline-blue-600" placeholder="Enter password" />
                </div>
              </div>
              <!-- Email -->
              <div>
                <label class="text-gray-800 text-sm mb-2 block">Email</label>
                <div class="relative flex items-center">
                  <input name="email" type="email" required class="w-full text-gray-800 text-sm border border-gray-300 px-4 py-3 rounded-md outline-blue-600" placeholder="Enter email" />
                </div>
              </div>
              <!-- Phone Number -->
              <div>
                <label class="text-gray-800 text-sm mb-2 block">Phone Number</label>
                <div class="relative flex items-center">
                  <input name="no_phone" type="text" required class="w-full text-gray-800 text-sm border border-gray-300 px-4 py-3 rounded-md outline-blue-600" placeholder="Enter phone number" />
                </div>
              </div>
              <!-- Address -->
              <div>
                <label class="text-gray-800 text-sm mb-2 block">Address</label>
                <div class="relative flex items-center">
                  <textarea name="address" required class="w-full text-gray-800 text-sm border border-gray-300 px-4 py-3 rounded-md outline-blue-600" placeholder="Enter your address"></textarea>
                </div>
              </div>
              <!-- Submit Button -->
              <div class="!mt-8">
                <button type="submit" class="w-full py-3 px-4 text-sm tracking-wide rounded-lg text-white bg-blue-600 hover:bg-blue-700 focus:outline-none">Register</button>
              </div>
              <p class="text-gray-800 text-sm !mt-8 text-center">Already have an account? <a href="login_customer.php" class="text-blue-600 hover:underline ml-1 whitespace-nowrap font-semibold">Sign in here</a></p>
            </form>
          </div>
        </div>
      </div>
    </div>
  </body>
</html>
