  <?php
  session_name('seller_session');
  session_start();
  require '../db_connection.php';  // Pastikan db_connection.php diimpor

  // Waktu timeout dalam detik (misalnya 15 menit = 900 detik)
  $timeout_duration =  1800;

  // Check if user is logged in as customer
  if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'seller') {
      header("Location: ../login_seller.php");
      exit();
  }

  // Ambil nama pengguna dari sesi
  $username = $_SESSION['username'];

  // Query untuk mengambil data user
  $query = $db->prepare("SELECT * FROM Sellers WHERE username = ?");
  $query->execute([$username]);
  $user = $query->fetch();

  // Jika user tidak ditemukan
  if (!$user) {
      echo "User tidak ditemukan.";
      exit();
  }

  // Cek apakah session telah kedaluwarsa
  if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout_duration) {
    // Jika timeout, hapus session dan arahkan ke halaman login
    session_unset();
    session_destroy();
    header("Location: ../login_seller.php");
    exit();
  }

  // Update waktu aktivitas terakhir jika session masih valid
  $_SESSION['last_activity'] = time();

  // Tampilkan dashboard
  // Query untuk mengambil daftar pesanan berdasarkan status
  $statuses = ['Pending', 'dalam pengambilan', 'payment siap dibayar', 'sudah dibayar', 'sedang dikerjakan', 'dalam pengiriman', 'Pesanan Selesai' , 'telah dirating'];
  $orders = [];

  foreach ($statuses as $status) {
      // Query dengan JOIN untuk mengambil data User dan Seller
      $stmt = $db->prepare("
          SELECT 
              o.id, 
              o.status, 
              o.created_at, 
              o.total_fee,
              o.pickup_schedule, 
              u.username AS user_name 
          FROM Orders o
          JOIN Users u ON o.user_id = u.id
          WHERE o.status = ?
      ");
      $stmt->execute([$status]);
      $orders[$status] = $stmt->fetchAll();
      
  }

  
  ?>
  <!DOCTYPE html>
  <html lang="en">
    <head>
      <meta charset="UTF-8" />
      <meta http-equiv="X-UA-Compatible" content="IE=edge" />
      <meta name="viewport" content="width=device-width, initial-scale=1.0" />
      <title>eCommerce Dashboard | TailAdmin - Tailwind CSS Admin Dashboard Template</title>
      <link rel="icon" href="favicon.ico" />
      <link href="../style.css" rel="stylesheet" />
      
      <style>
      /* Menambahkan border bawah yang lebih terlihat */
      .border-b-2 {
          border-bottom-width: 2px;
      }

      .border-purple-600 {
          border-color: #6b46c1;
      }

      /* Gaya tab aktif */
      .text-purple-600 {
          color: #6b46c1;
      }

      .text-gray-400 {
          color: #cbd5e0;
      }
      .order-info {
          display: flex;
          justify-content: space-between;
          padding: 12px;
          margin-bottom: 10px;
      }
      .order-info > div {
          flex: 1;
      }
      .order-info > div:not(:last-child) {
          margin-right: 20px;
      }
      .strikethrough {
        text-decoration: line-through;
    }
    .red-text {
        color: red;
    }
    .green-text {
        color: green;
    }
  </style>


    </head>

    <body
      x-data="{ page: 'ecommerce', 'loaded': true, 'darkMode': true, 'stickyMenu': false, 'sidebarToggle': false, 'scrollTop': false }"
      x-init="
          darkMode = JSON.parse(localStorage.getItem('darkMode'));
          $watch('darkMode', value => localStorage.setItem('darkMode', JSON.stringify(value)))"
      :class="{'dark text-bodydark bg-boxdark-2': darkMode === true}"
    >
      <!-- ===== Preloader Start ===== -->
      <div x-show="loaded" x-init="window.addEventListener('DOMContentLoaded', () => {setTimeout(() => loaded = false, 500)})" class="fixed left-0 top-0 z-999999 flex h-screen w-screen items-center justify-center bg-white dark:bg-black">
        <div class="h-16 w-16 animate-spin rounded-full border-4 border-solid border-primary border-t-transparent"></div>
      </div>

      <!-- ===== Preloader End ===== -->

      <!-- ===== Page Wrapper Start ===== -->
      <div class="flex h-screen overflow-hidden">
        <!-- ===== Sidebar Start ===== -->
        <aside
          :class="sidebarToggle ? 'translate-x-0' : '-translate-x-full'"
          class="absolute left-0 top-0 z-9999 flex h-screen w-72.5 flex-col overflow-y-hidden bg-black duration-300 ease-linear dark:bg-boxdark lg:static lg:translate-x-0"
          @click.outside="sidebarToggle = false"
        >
          <!-- SIDEBAR HEADER -->
          <div class="flex items-center justify-between gap-2 px-6 py-5.5 lg:py-6.5">
            <a href="dashboard.php">
              <img src="../src/images/logo/logo44.png" alt="Logo" /> 
            </a>

            <button class="block lg:hidden" @click.stop="sidebarToggle = !sidebarToggle">
              <svg class="fill-current" width="20" height="18" viewBox="0 0 20 18" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path
                  d="M19 8.175H2.98748L9.36248 1.6875C9.69998 1.35 9.69998 0.825 9.36248 0.4875C9.02498 0.15 8.49998 0.15 8.16248 0.4875L0.399976 8.3625C0.0624756 8.7 0.0624756 9.225 0.399976 9.5625L8.16248 17.4375C8.31248 17.5875 8.53748 17.7 8.76248 17.7C8.98748 17.7 9.17498 17.625 9.36248 17.475C9.69998 17.1375 9.69998 16.6125 9.36248 16.275L3.02498 9.8625H19C19.45 9.8625 19.825 9.4875 19.825 9.0375C19.825 8.55 19.45 8.175 19 8.175Z"
                  fill=""
                />
              </svg>
            </button>
          </div>
          <!-- SIDEBAR HEADER -->

          <div class="no-scrollbar flex flex-col overflow-y-auto duration-300 ease-linear">
            <!-- Sidebar Menu -->
            <nav class="mt-5 px-4 py-4 lg:mt-9 lg:px-6" x-data="{selected: $persist('Dashboard')}">
              <!-- Menu Group -->
              <div>
                <h3 class="mb-4 ml-4 text-sm font-medium text-bodydark2">MENU</h3>

                <ul class="mb-6 flex flex-col gap-1.5">
                  <!-- Menu Item Dashboard -->
                  <li>
                    <a
                      class="group relative flex items-center gap-2.5 rounded-sm px-4 py-2 font-medium text-bodydark1 duration-300 ease-in-out hover:bg-graydark dark:hover:bg-meta-4"
                      href="Dashboard.php"
                      @click="selected = (selected === 'Dashboard' ? '':'Dashboard')"
                      :class="{ 'bg-graydark dark:bg-meta-4': (selected === 'Dashboard') || page === 'analytics' || page === 'stocks') }"
                    >
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-grid" viewBox="0 0 16 16">
                      <path d="M1 2.5A1.5 1.5 0 0 1 2.5 1h3A1.5 1.5 0 0 1 7 2.5v3A1.5 1.5 0 0 1 5.5 7h-3A1.5 1.5 0 0 1 1 5.5zM2.5 2a.5.5 0 0 0-.5.5v3a.5.5 0 0 0 .5.5h3a.5.5 0 0 0 .5-.5v-3a.5.5 0 0 0-.5-.5zm6.5.5A1.5 1.5 0 0 1 10.5 1h3A1.5 1.5 0 0 1 15 2.5v3A1.5 1.5 0 0 1 13.5 7h-3A1.5 1.5 0 0 1 9 5.5zm1.5-.5a.5.5 0 0 0-.5.5v3a.5.5 0 0 0 .5.5h3a.5.5 0 0 0 .5-.5v-3a.5.5 0 0 0-.5-.5zM1 10.5A1.5 1.5 0 0 1 2.5 9h3A1.5 1.5 0 0 1 7 10.5v3A1.5 1.5 0 0 1 5.5 15h-3A1.5 1.5 0 0 1 1 13.5zm1.5-.5a.5.5 0 0 0-.5.5v3a.5.5 0 0 0 .5.5h3a.5.5 0 0 0 .5-.5v-3a.5.5 0 0 0-.5-.5zm6.5.5A1.5 1.5 0 0 1 10.5 9h3a1.5 1.5 0 0 1 1.5 1.5v3a1.5 1.5 0 0 1-1.5 1.5h-3A1.5 1.5 0 0 1 9 13.5zm1.5-.5a.5.5 0 0 0-.5.5v3a.5.5 0 0 0 .5.5h3a.5.5 0 0 0 .5-.5v-3a.5.5 0 0 0-.5-.5z"/>
                      </svg>
                      Dashboard
                    </a>
                    <!-- Dropdown Menu End -->
                  </li>
                  <!-- Menu Item Dashboard -->

                  <!-- Menu Item Calendar -->
                  <li>
                    <a
                      class="group relative flex items-center gap-2.5 rounded-sm px-4 py-2 font-medium text-bodydark1 duration-300 ease-in-out hover:bg-graydark dark:hover:bg-meta-4"
                      href="order.php"
                      @click.prevent="selected = (selected === 'Dashboard' ? '':'Dashboard')"
                      :class="{ 'bg-graydark dark:bg-meta-4': (selected === 'Dashboard') || (page === 'ecommerce' || page === 'analytics' || page === 'stocks') }"
                    >
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-cart-plus" viewBox="0 0 16 16">
                  <path d="M9 5.5a.5.5 0 0 0-1 0V7H6.5a.5.5 0 0 0 0 1H8v1.5a.5.5 0 0 0 1 0V8h1.5a.5.5 0 0 0 0-1H9z"/>
                  <path d="M.5 1a.5.5 0 0 0 0 1h1.11l.401 1.607 1.498 7.985A.5.5 0 0 0 4 12h1a2 2 0 1 0 0 4 2 2 0 0 0 0-4h7a2 2 0 1 0 0 4 2 2 0 0 0 0-4h1a.5.5 0 0 0 .491-.408l1.5-8A.5.5 0 0 0 14.5 3H2.89l-.405-1.621A.5.5 0 0 0 2 1zm3.915 10L3.102 4h10.796l-1.313 7zM6 14a1 1 0 1 1-2 0 1 1 0 0 1 2 0m7 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0"/>
                  </svg>
                      Order
                    </a>
                    <!-- Dropdown Menu End -->
                  </li>
                  <!-- Menu Item Calendar -->
                  <!-- Menu Item Profile -->
                  <!-- Menu Item Tables -->
                  <li>
                    <a
                      class="group relative flex items-center gap-2.5 rounded-sm px-4 py-2 font-medium text-bodydark1 duration-300 ease-in-out hover:bg-graydark dark:hover:bg-meta-4"
                      href="Notification.php"
                      @click="selected = (selected === 'Tables' ? '':'Tables')"
                      :class="{ 'bg-graydark dark:bg-meta-4': (selected === 'Tables') && (page === 'tables') }"
                    >
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-bell" viewBox="0 0 16 16">
                  <path d="M8 16a2 2 0 0 0 2-2H6a2 2 0 0 0 2 2M8 1.918l-.797.161A4 4 0 0 0 4 6c0 .628-.134 2.197-.459 3.742-.16.767-.376 1.566-.663 2.258h10.244c-.287-.692-.502-1.49-.663-2.258C12.134 8.197 12 6.628 12 6a4 4 0 0 0-3.203-3.92zM14.22 12c.223.447.481.801.78 1H1c.299-.199.557-.553.78-1C2.68 10.2 3 6.88 3 6c0-2.42 1.72-4.44 4.005-4.901a1 1 0 1 1 1.99 0A5 5 0 0 1 13 6c0 .88.32 4.2 1.22 6"/>
                  </svg>

                      Notification
                    </a>
                  </li>
                  <li>
                    <a
                      class="group relative flex items-center gap-2.5 rounded-sm px-4 py-2 font-medium text-bodydark1 duration-300 ease-in-out hover:bg-graydark dark:hover:bg-meta-4"
                      href="rating.php"
                      @click="selected = (selected === 'Tables' ? '':'Tables')"
                      :class="{ 'bg-graydark dark:bg-meta-4': (selected === 'Tables') && (page === 'tables') }"
                    >
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-star" viewBox="0 0 16 16">
                  <path d="M2.866 14.85c-.078.444.36.791.746.593l4.39-2.256 4.389 2.256c.386.198.824-.149.746-.592l-.83-4.73 3.522-3.356c.33-.314.16-.888-.282-.95l-4.898-.696L8.465.792a.513.513 0 0 0-.927 0L5.354 5.12l-4.898.696c-.441.062-.612.636-.283.95l3.523 3.356-.83 4.73zm4.905-2.767-3.686 1.894.694-3.957a.56.56 0 0 0-.163-.505L1.71 6.745l4.052-.576a.53.53 0 0 0 .393-.288L8 2.223l1.847 3.658a.53.53 0 0 0 .393.288l4.052.575-2.906 2.77a.56.56 0 0 0-.163.506l.694 3.957-3.686-1.894a.5.5 0 0 0-.461 0z"/>
                  </svg>
                      Rating
                    </a>
                  </li>
                  <!-- Menu Item Tables -->

                  <!-- Menu Item Settings -->
                  <li>
                    <a
                      class="group relative flex items-center gap-2.5 rounded-sm px-4 py-2 font-medium text-bodydark1 duration-300 ease-in-out hover:bg-graydark dark:hover:bg-meta-4"
                      href="setting.php"
                      @click="selected = (selected === 'Settings' ? '':'Settings')"
                      :class="{ 'bg-graydark dark:bg-meta-4': (selected === 'Settings') && (page === 'settings') }"
                      :class="page === 'settings' && 'bg-graydark'"
                    >
                      <svg class="fill-current" width="18" height="19" viewBox="0 0 18 19" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <g clip-path="url(#clip0_130_9763)">
                          <path
                            d="M17.0721 7.30835C16.7909 6.99897 16.3971 6.83022 15.9752 6.83022H15.8909C15.7502 6.83022 15.6377 6.74585 15.6096 6.63335C15.5815 6.52085 15.5252 6.43647 15.4971 6.32397C15.4409 6.21147 15.4971 6.09897 15.5815 6.0146L15.6377 5.95835C15.9471 5.6771 16.1159 5.28335 16.1159 4.86147C16.1159 4.4396 15.9752 4.04585 15.6659 3.73647L14.569 2.61147C13.9784 1.99272 12.9659 1.9646 12.3471 2.58335L12.2627 2.6396C12.1784 2.72397 12.0377 2.7521 11.8971 2.69585C11.7846 2.6396 11.6721 2.58335 11.5315 2.55522C11.3909 2.49897 11.3065 2.38647 11.3065 2.27397V2.13335C11.3065 1.26147 10.6034 0.55835 9.73148 0.55835H8.15648C7.7346 0.55835 7.34085 0.7271 7.0596 1.00835C6.75023 1.31772 6.6096 1.71147 6.6096 2.10522V2.21772C6.6096 2.33022 6.52523 2.44272 6.41273 2.49897C6.35648 2.5271 6.32835 2.5271 6.2721 2.55522C6.1596 2.61147 6.01898 2.58335 5.9346 2.49897L5.87835 2.4146C5.5971 2.10522 5.20335 1.93647 4.78148 1.93647C4.3596 1.93647 3.96585 2.0771 3.65648 2.38647L2.53148 3.48335C1.91273 4.07397 1.8846 5.08647 2.50335 5.70522L2.5596 5.7896C2.64398 5.87397 2.6721 6.0146 2.61585 6.09897C2.5596 6.21147 2.53148 6.29585 2.47523 6.40835C2.41898 6.52085 2.3346 6.5771 2.19398 6.5771H2.1096C1.68773 6.5771 1.29398 6.71772 0.984604 7.0271C0.675229 7.30835 0.506479 7.7021 0.506479 8.12397L0.478354 9.69897C0.450229 10.5708 1.15335 11.274 2.02523 11.3021H2.1096C2.25023 11.3021 2.36273 11.3865 2.39085 11.499C2.4471 11.5833 2.50335 11.6677 2.53148 11.7802C2.5596 11.8927 2.53148 12.0052 2.4471 12.0896L2.39085 12.1458C2.08148 12.4271 1.91273 12.8208 1.91273 13.2427C1.91273 13.6646 2.05335 14.0583 2.36273 14.3677L3.4596 15.4927C4.05023 16.1115 5.06273 16.1396 5.68148 15.5208L5.76585 15.4646C5.85023 15.3802 5.99085 15.3521 6.13148 15.4083C6.24398 15.4646 6.35648 15.5208 6.4971 15.549C6.63773 15.6052 6.7221 15.7177 6.7221 15.8302V15.9427C6.7221 16.8146 7.42523 17.5177 8.2971 17.5177H9.8721C10.744 17.5177 11.4471 16.8146 11.4471 15.9427V15.8302C11.4471 15.7177 11.5315 15.6052 11.644 15.549C11.7002 15.5208 11.7284 15.5208 11.7846 15.4927C11.9252 15.4365 12.0377 15.4646 12.1221 15.549L12.1784 15.6333C12.4596 15.9427 12.8534 16.1115 13.2752 16.1115C13.6971 16.1115 14.0909 15.9708 14.4002 15.6615L15.5252 14.5646C16.144 13.974 16.1721 12.9615 15.5534 12.3427L15.4971 12.2583C15.4127 12.174 15.3846 12.0333 15.4409 11.949C15.4971 11.8365 15.5252 11.7521 15.5815 11.6396C15.6377 11.5271 15.7502 11.4708 15.8627 11.4708H15.9471H15.9752C16.819 11.4708 17.5221 10.7958 17.5502 9.92397L17.5784 8.34897C17.5221 8.01147 17.3534 7.5896 17.0721 7.30835ZM16.2284 9.9521C16.2284 10.1208 16.0877 10.2615 15.919 10.2615H15.8346H15.8065C15.1596 10.2615 14.569 10.6552 14.344 11.2177C14.3159 11.3021 14.2596 11.3865 14.2315 11.4708C13.9784 12.0333 14.0909 12.7365 14.5409 13.1865L14.5971 13.2708C14.7096 13.3833 14.7096 13.5802 14.5971 13.6927L13.4721 14.7896C13.3877 14.874 13.3034 14.874 13.2471 14.874C13.1909 14.874 13.1065 14.874 13.0221 14.7896L12.9659 14.7052C12.5159 14.2271 11.8409 14.0865 11.2221 14.3677L11.1096 14.424C10.4909 14.6771 10.0971 15.2396 10.0971 15.8865V15.999C10.0971 16.1677 9.95648 16.3083 9.78773 16.3083H8.21273C8.04398 16.3083 7.90335 16.1677 7.90335 15.999V15.8865C7.90335 15.2396 7.5096 14.649 6.89085 14.424C6.80648 14.3958 6.69398 14.3396 6.6096 14.3115C6.3846 14.199 6.1596 14.1708 5.9346 14.1708C5.54085 14.1708 5.1471 14.3115 4.83773 14.6208L4.78148 14.649C4.66898 14.7615 4.4721 14.7615 4.3596 14.649L3.26273 13.524C3.17835 13.4396 3.17835 13.3552 3.17835 13.299C3.17835 13.2427 3.17835 13.1583 3.26273 13.074L3.31898 13.0177C3.7971 12.5677 3.93773 11.8646 3.6846 11.3021C3.65648 11.2177 3.62835 11.1333 3.5721 11.049C3.3471 10.4583 2.7846 10.0365 2.13773 10.0365H2.05335C1.8846 10.0365 1.74398 9.89585 1.74398 9.7271L1.7721 8.1521C1.7721 8.0396 1.82835 7.98335 1.85648 7.9271C1.8846 7.89897 1.96898 7.84272 2.08148 7.84272H2.16585C2.81273 7.87085 3.40335 7.4771 3.65648 6.88647C3.6846 6.8021 3.74085 6.71772 3.76898 6.63335C4.0221 6.07085 3.9096 5.36772 3.4596 4.91772L3.40335 4.83335C3.29085 4.72085 3.29085 4.52397 3.40335 4.41147L4.52835 3.3146C4.61273 3.23022 4.6971 3.23022 4.75335 3.23022C4.8096 3.23022 4.89398 3.23022 4.97835 3.3146L5.0346 3.39897C5.4846 3.8771 6.1596 4.01772 6.77835 3.7646L6.89085 3.70835C7.5096 3.45522 7.90335 2.89272 7.90335 2.24585V2.13335C7.90335 2.02085 7.9596 1.9646 7.98773 1.90835C8.01585 1.8521 8.10023 1.82397 8.21273 1.82397H9.78773C9.95648 1.82397 10.0971 1.9646 10.0971 2.13335V2.24585C10.0971 2.89272 10.4909 3.48335 11.1096 3.70835C11.194 3.73647 11.3065 3.79272 11.3909 3.82085C11.9815 4.1021 12.6846 3.9896 13.1627 3.5396L13.2471 3.48335C13.3596 3.37085 13.5565 3.37085 13.669 3.48335L14.7659 4.60835C14.8502 4.69272 14.8502 4.7771 14.8502 4.83335C14.8502 4.8896 14.8221 4.97397 14.7659 5.05835L14.7096 5.1146C14.2034 5.53647 14.0627 6.2396 14.2877 6.8021C14.3159 6.88647 14.344 6.97085 14.4002 7.05522C14.6252 7.64585 15.1877 8.06772 15.8346 8.06772H15.919C16.0315 8.06772 16.0877 8.12397 16.144 8.1521C16.2002 8.18022 16.2284 8.2646 16.2284 8.3771V9.9521Z"
                            fill=""
                          />
                          <path
                            d="M9.00029 5.22705C6.89092 5.22705 5.17529 6.94268 5.17529 9.05205C5.17529 11.1614 6.89092 12.8771 9.00029 12.8771C11.1097 12.8771 12.8253 11.1614 12.8253 9.05205C12.8253 6.94268 11.1097 5.22705 9.00029 5.22705ZM9.00029 11.6114C7.59404 11.6114 6.44092 10.4583 6.44092 9.05205C6.44092 7.6458 7.59404 6.49268 9.00029 6.49268C10.4065 6.49268 11.5597 7.6458 11.5597 9.05205C11.5597 10.4583 10.4065 11.6114 9.00029 11.6114Z"
                            fill=""
                          />
                        </g>
                        <defs>
                          <clipPath id="clip0_130_9763">
                            <rect width="18" height="18" fill="white" transform="translate(0 0.052124)" />
                          </clipPath>
                        </defs>
                      </svg>

                      Settings
                    </a>
                  </li>
                  <!-- Menu Item Settings -->
                </ul>
              </div>

            
            <!-- Sidebar Menu -->


          </div>
        </aside>

        <!-- ===== Sidebar End ===== -->

        <!-- ===== Content Area Start ===== -->
        <div class="relative flex flex-1 flex-col overflow-y-auto overflow-x-hidden">
          <!-- ===== Header Start ===== -->
          <header class="sticky top-0 z-999 flex w-full bg-white drop-shadow-1 dark:bg-boxdark dark:drop-shadow-none">
            <div class="flex flex-grow items-center justify-between px-4 py-4 shadow-2 md:px-6 2xl:px-11">
              <div class="flex items-center gap-2 sm:gap-4 lg:hidden">
                <!-- Hamburger Toggle BTN -->
                <button class="z-99999 block rounded-sm border border-stroke bg-white p-1.5 shadow-sm dark:border-strokedark dark:bg-boxdark lg:hidden" @click.stop="sidebarToggle = !sidebarToggle">
                  <span class="relative block h-5.5 w-5.5 cursor-pointer">
                    <span class="du-block absolute right-0 h-full w-full">
                      <span class="relative left-0 top-0 my-1 block h-0.5 w-0 rounded-sm bg-black delay-[0] duration-200 ease-in-out dark:bg-white" :class="{ '!w-full delay-300': !sidebarToggle }"></span>
                      <span class="relative left-0 top-0 my-1 block h-0.5 w-0 rounded-sm bg-black delay-150 duration-200 ease-in-out dark:bg-white" :class="{ '!w-full delay-400': !sidebarToggle }"></span>
                      <span class="relative left-0 top-0 my-1 block h-0.5 w-0 rounded-sm bg-black delay-200 duration-200 ease-in-out dark:bg-white" :class="{ '!w-full delay-500': !sidebarToggle }"></span>
                    </span>
                    <span class="du-block absolute right-0 h-full w-full rotate-45">
                      <span class="absolute left-2.5 top-0 block h-full w-0.5 rounded-sm bg-black delay-300 duration-200 ease-in-out dark:bg-white" :class="{ '!h-0 delay-[0]': !sidebarToggle }"></span>
                      <span class="delay-400 absolute left-0 top-2.5 block h-0.5 w-full rounded-sm bg-black duration-200 ease-in-out dark:bg-white" :class="{ '!h-0 dealy-200': !sidebarToggle }"></span>
                    </span>
                  </span>
                </button>
                <!-- Hamburger Toggle BTN -->
                <a class="block flex-shrink-0 lg:hidden" href="index.html">
                  <img src="../src/images/logo/logo-icon.svg" alt="Logo" />
                </a>
              </div>
              <div class="hidden sm:block">
              <!-- fitur search -->
                <form action="https://formbold.com/s/unique_form_id" method="POST">
                  <div class="relative">
                    <button class="absolute left-0 top-1/2 -translate-y-1/2">
                      <svg class="fill-body hover:fill-primary dark:fill-bodydark dark:hover:fill-primary" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path
                          fill-rule="evenodd"
                          clip-rule="evenodd"
                          d="M9.16666 3.33332C5.945 3.33332 3.33332 5.945 3.33332 9.16666C3.33332 12.3883 5.945 15 9.16666 15C12.3883 15 15 12.3883 15 9.16666C15 5.945 12.3883 3.33332 9.16666 3.33332ZM1.66666 9.16666C1.66666 5.02452 5.02452 1.66666 9.16666 1.66666C13.3088 1.66666 16.6667 5.02452 16.6667 9.16666C16.6667 13.3088 13.3088 16.6667 9.16666 16.6667C5.02452 16.6667 1.66666 13.3088 1.66666 9.16666Z"
                          fill=""
                        />
                        <path
                          fill-rule="evenodd"
                          clip-rule="evenodd"
                          d="M13.2857 13.2857C13.6112 12.9603 14.1388 12.9603 14.4642 13.2857L18.0892 16.9107C18.4147 17.2362 18.4147 17.7638 18.0892 18.0892C17.7638 18.4147 17.2362 18.4147 16.9107 18.0892L13.2857 14.4642C12.9603 14.1388 12.9603 13.6112 13.2857 13.2857Z"
                          fill=""
                        />
                      </svg>
                    </button>

                    <input type="text" placeholder="Type to search..." class="w-full bg-transparent pl-9 pr-4 focus:outline-none xl:w-125" />
                  </div>
                </form>
              </div>

              <div class="flex items-center gap-3 2xsm:gap-7">
                <ul class="flex items-center gap-2 2xsm:gap-4">
                  <li>
                    <!-- Dark Mode Toggler -->
                    <label :class="darkMode ? 'bg-primary' : 'bg-stroke'" class="relative m-0 block h-7.5 w-14 rounded-full">
                      <input type="checkbox" :value="darkMode" @change="darkMode = !darkMode" class="absolute top-0 z-50 m-0 h-full w-full cursor-pointer opacity-0" />
                      <span
                        :class="darkMode && '!right-1 !translate-x-full'"
                        class="absolute left-1 top-1/2 flex h-6 w-6 -translate-y-1/2 translate-x-0 items-center justify-center rounded-full bg-white shadow-switcher duration-75 ease-linear"
                      >
                        <span class="dark:hidden">
                          <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path
                              d="M7.99992 12.6666C10.5772 12.6666 12.6666 10.5772 12.6666 7.99992C12.6666 5.42259 10.5772 3.33325 7.99992 3.33325C5.42259 3.33325 3.33325 5.42259 3.33325 7.99992C3.33325 10.5772 5.42259 12.6666 7.99992 12.6666Z"
                              fill="#969AA1"
                            />
                            <path
                              d="M8.00008 15.3067C7.63341 15.3067 7.33342 15.0334 7.33342 14.6667V14.6134C7.33342 14.2467 7.63341 13.9467 8.00008 13.9467C8.36675 13.9467 8.66675 14.2467 8.66675 14.6134C8.66675 14.9801 8.36675 15.3067 8.00008 15.3067ZM12.7601 13.4267C12.5867 13.4267 12.4201 13.3601 12.2867 13.2334L12.2001 13.1467C11.9401 12.8867 11.9401 12.4667 12.2001 12.2067C12.4601 11.9467 12.8801 11.9467 13.1401 12.2067L13.2267 12.2934C13.4867 12.5534 13.4867 12.9734 13.2267 13.2334C13.1001 13.3601 12.9334 13.4267 12.7601 13.4267ZM3.24008 13.4267C3.06675 13.4267 2.90008 13.3601 2.76675 13.2334C2.50675 12.9734 2.50675 12.5534 2.76675 12.2934L2.85342 12.2067C3.11342 11.9467 3.53341 11.9467 3.79341 12.2067C4.05341 12.4667 4.05341 12.8867 3.79341 13.1467L3.70675 13.2334C3.58008 13.3601 3.40675 13.4267 3.24008 13.4267ZM14.6667 8.66675H14.6134C14.2467 8.66675 13.9467 8.36675 13.9467 8.00008C13.9467 7.63341 14.2467 7.33342 14.6134 7.33342C14.9801 7.33342 15.3067 7.63341 15.3067 8.00008C15.3067 8.36675 15.0334 8.66675 14.6667 8.66675ZM1.38675 8.66675H1.33341C0.966748 8.66675 0.666748 8.36675 0.666748 8.00008C0.666748 7.63341 0.966748 7.33342 1.33341 7.33342C1.70008 7.33342 2.02675 7.63341 2.02675 8.00008C2.02675 8.36675 1.75341 8.66675 1.38675 8.66675ZM12.6734 3.99341C12.5001 3.99341 12.3334 3.92675 12.2001 3.80008C11.9401 3.54008 11.9401 3.12008 12.2001 2.86008L12.2867 2.77341C12.5467 2.51341 12.9667 2.51341 13.2267 2.77341C13.4867 3.03341 13.4867 3.45341 13.2267 3.71341L13.1401 3.80008C13.0134 3.92675 12.8467 3.99341 12.6734 3.99341ZM3.32675 3.99341C3.15341 3.99341 2.98675 3.92675 2.85342 3.80008L2.76675 3.70675C2.50675 3.44675 2.50675 3.02675 2.76675 2.76675C3.02675 2.50675 3.44675 2.50675 3.70675 2.76675L3.79341 2.85342C4.05341 3.11342 4.05341 3.53341 3.79341 3.79341C3.66675 3.92675 3.49341 3.99341 3.32675 3.99341ZM8.00008 2.02675C7.63341 2.02675 7.33342 1.75341 7.33342 1.38675V1.33341C7.33342 0.966748 7.63341 0.666748 8.00008 0.666748C8.36675 0.666748 8.66675 0.966748 8.66675 1.33341C8.66675 1.70008 8.36675 2.02675 8.00008 2.02675Z"
                              fill="#969AA1"
                            />
                          </svg>
                        </span>
                        <span class="hidden dark:inline-block">
                          <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path
                              d="M14.3533 10.62C14.2466 10.44 13.9466 10.16 13.1999 10.2933C12.7866 10.3667 12.3666 10.4 11.9466 10.38C10.3933 10.3133 8.98659 9.6 8.00659 8.5C7.13993 7.53333 6.60659 6.27333 6.59993 4.91333C6.59993 4.15333 6.74659 3.42 7.04659 2.72666C7.33993 2.05333 7.13326 1.7 6.98659 1.55333C6.83326 1.4 6.47326 1.18666 5.76659 1.48C3.03993 2.62666 1.35326 5.36 1.55326 8.28666C1.75326 11.04 3.68659 13.3933 6.24659 14.28C6.85993 14.4933 7.50659 14.62 8.17326 14.6467C8.27993 14.6533 8.38659 14.66 8.49326 14.66C10.7266 14.66 12.8199 13.6067 14.1399 11.8133C14.5866 11.1933 14.4666 10.8 14.3533 10.62Z"
                              fill="#969AA1"
                            />
                          </svg>
                        </span>
                      </span>
                    </label>
                    <!-- Dark Mode Toggler -->
                  </li>

                  <!-- Notification Menu Area -->
<li class="relative" x-data="{ dropdownOpen: false, notifying: true }" @click.outside="dropdownOpen = false">
  <a class="relative flex h-8.5 w-8.5 items-center justify-center rounded-full border-[0.5px] border-stroke bg-gray hover:text-primary dark:border-strokedark dark:bg-meta-4 dark:text-white"
     href="#"
     @click.prevent="dropdownOpen = ! dropdownOpen; notifying = false">
    <span :class="!notifying && 'hidden'" class="absolute -top-0.5 right-0 z-1 h-2 w-2 rounded-full bg-meta-1">
      <span class="absolute -z-1 inline-flex h-full w-full animate-ping rounded-full bg-meta-1 opacity-75"></span>
    </span>

    <svg class="fill-current duration-300 ease-in-out" width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M16.1999 14.9343L15.6374 14.0624C15.5249 13.8937 15.4687 13.7249 15.4687 13.528V7.67803C15.4687 6.01865 14.7655 4.47178 13.4718 3.31865C12.4312 2.39053 11.0812 1.7999 9.64678 1.6874V1.1249C9.64678 0.787402 9.36553 0.478027 8.9999 0.478027C8.6624 0.478027 8.35303 0.759277 8.35303 1.1249V1.65928C8.29678 1.65928 8.24053 1.65928 8.18428 1.6874C4.92178 2.05303 2.4749 4.66865 2.4749 7.79053V13.528C2.44678 13.8093 2.39053 13.9499 2.33428 14.0343L1.7999 14.9343C1.63115 15.2155 1.63115 15.553 1.7999 15.8343C1.96865 16.0874 2.2499 16.2562 2.55928 16.2562H8.38115V16.8749C8.38115 17.2124 8.6624 17.5218 9.02803 17.5218C9.36553 17.5218 9.6749 17.2405 9.6749 16.8749V16.2562H15.4687C15.778 16.2562 16.0593 16.0874 16.228 15.8343C16.3968 15.553 16.3968 15.2155 16.1999 14.9343ZM3.23428 14.9905L3.43115 14.653C3.5999 14.3718 3.68428 14.0343 3.74053 13.6405V7.79053C3.74053 5.31553 5.70928 3.23428 8.3249 2.95303C9.92803 2.78428 11.503 3.2624 12.6562 4.2749C13.6687 5.1749 14.2312 6.38428 14.2312 7.67803V13.528C14.2312 13.9499 14.3437 14.3437 14.5968 14.7374L14.7655 14.9905H3.23428Z"
            fill="" />
    </svg>
  </a>

  <!-- Dropdown Start -->
  <div x-show="dropdownOpen" class="absolute -right-27 mt-2.5 flex h-90 w-75 flex-col rounded-sm border border-stroke bg-white shadow-default dark:border-strokedark dark:bg-boxdark sm:right-0 sm:w-80">
    <div class="px-4.5 py-3">
      <h5 class="text-sm font-medium text-bodydark2">Notification</h5>
    </div>

    <ul class="flex h-auto flex-col overflow-y-auto">
      <?php
      require '../db_connection.php';
      $stmt = $db->prepare("SELECT * FROM notifications WHERE is_read = 0 ORDER BY created_at DESC");
      $stmt->execute();
      $notifications = $stmt->fetchAll();

      foreach ($notifications as $notification) {
        echo '<li>
                <a class="flex flex-col gap-2.5 border-t border-stroke px-4.5 py-3 hover:bg-gray-2 dark:border-strokedark dark:hover:bg-meta-4"
                   href="notification.php?id=' . $notification['id'] . '">
                  <p class="text-sm">
                    ' . htmlspecialchars($notification['message']) . '
                  </p>
                  <p class="text-xs">' . htmlspecialchars($notification['created_at']) . '</p>
                </a>
              </li>';
      }
      ?>
    </ul>
  </div>
  <!-- Dropdown End -->
</li>
<!-- Notification Menu Area -->


                  <!-- Chat Notification Area -->
                  
                  <!-- Chat Notification Area -->
                </ul>

                <!-- User Area -->
                <div class="relative" x-data="{ dropdownOpen: false }" @click.outside="dropdownOpen = false">
                  <a class="flex items-center gap-4" href="#" @click.prevent="dropdownOpen = ! dropdownOpen">
                    <span class="hidden text-right lg:block">
                      <span class="block text-sm font-medium text-black dark:text-white">Seller</span>
                    </span>

                    <span class="h-12 w-12 rounded-full">
                      <img src="../src/images/user/user-01.png" alt="User" />
                    </span>

                    <svg :class="dropdownOpen && 'rotate-180'" class="hidden fill-current sm:block" width="12" height="8" viewBox="0 0 12 8" fill="none" xmlns="http://www.w3.org/2000/svg">
                      <path
                        fill-rule="evenodd"
                        clip-rule="evenodd"
                        d="M0.410765 0.910734C0.736202 0.585297 1.26384 0.585297 1.58928 0.910734L6.00002 5.32148L10.4108 0.910734C10.7362 0.585297 11.2638 0.585297 11.5893 0.910734C11.9147 1.23617 11.9147 1.76381 11.5893 2.08924L6.58928 7.08924C6.26384 7.41468 5.7362 7.41468 5.41077 7.08924L0.410765 2.08924C0.0853277 1.76381 0.0853277 1.23617 0.410765 0.910734Z"
                        fill=""
                      />
                    </svg>
                  </a>

                  <!-- Dropdown Start -->
                  <div x-show="dropdownOpen" class="absolute right-0 mt-4 flex w-62.5 flex-col rounded-sm border border-stroke bg-white shadow-default dark:border-strokedark dark:bg-boxdark">
                    <button class="flex items-center gap-3.5 px-6 py-4 text-sm font-medium duration-300 ease-in-out hover:text-primary lg:text-base">
                      <svg class="fill-current" width="22" height="22" viewBox="0 0 22 22" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path
                          d="M15.5375 0.618744H11.6531C10.7594 0.618744 10.0031 1.37499 10.0031 2.26874V4.64062C10.0031 5.05312 10.3469 5.39687 10.7594 5.39687C11.1719 5.39687 11.55 5.05312 11.55 4.64062V2.23437C11.55 2.16562 11.5844 2.13124 11.6531 2.13124H15.5375C16.3625 2.13124 17.0156 2.78437 17.0156 3.60937V18.3562C17.0156 19.1812 16.3625 19.8344 15.5375 19.8344H11.6531C11.5844 19.8344 11.55 19.8 11.55 19.7312V17.3594C11.55 16.9469 11.2062 16.6031 10.7594 16.6031C10.3125 16.6031 10.0031 16.9469 10.0031 17.3594V19.7312C10.0031 20.625 10.7594 21.3812 11.6531 21.3812H15.5375C17.2219 21.3812 18.5625 20.0062 18.5625 18.3562V3.64374C18.5625 1.95937 17.1875 0.618744 15.5375 0.618744Z"
                          fill=""
                        />
                        <path
                          d="M6.05001 11.7563H12.2031C12.6156 11.7563 12.9594 11.4125 12.9594 11C12.9594 10.5875 12.6156 10.2438 12.2031 10.2438H6.08439L8.21564 8.07813C8.52501 7.76875 8.52501 7.2875 8.21564 6.97812C7.90626 6.66875 7.42501 6.66875 7.11564 6.97812L3.67814 10.4844C3.36876 10.7938 3.36876 11.275 3.67814 11.5844L7.11564 15.0906C7.25314 15.2281 7.45939 15.3312 7.66564 15.3312C7.87189 15.3312 8.04376 15.2625 8.21564 15.125C8.52501 14.8156 8.52501 14.3344 8.21564 14.025L6.05001 11.7563Z"
                          fill=""
                        />
                      </svg>
                      Log Out
                    </button>
                  </div>
                  <!-- Dropdown End -->
                </div>
                <!-- User Area -->
              </div>
            </div>
          </header>

          <!-- ===== Header End ===== -->


          <!-- ===== Main Content Start ===== -->
          <?php
  // main.php or the file containing the tab and content structure
  ?>

  <main>
      <div class="mx-auto max-w-screen-2xl p-4 md:p-6 2xl:p-10">
          <div class="mx-auto max-w-242.5">
              <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                  <h2 class="text-title-md2 font-bold text-black dark:text-white">Order</h2>
              </div>
          </div>

          <!-- Navigation Tab -->
          <div class="mb-4 border-b border-gray-200 dark:border-gray-700">
              <ul class="flex flex-wrap -mb-px text-sm font-medium text-center" id="default-styled-tab" data-tabs-toggle="#default-styled-tab-content" data-tabs-active-classes="text-purple-600 hover:text-purple-600 dark:text-purple-500 dark:hover:text-purple-500 border-purple-600 dark:border-purple-500" data-tabs-inactive-classes="dark:border-transparent text-gray-100 hover:text-gray-600 dark:text-gray-400 border-gray-100 hover:border-gray-300 dark:border-gray-700 dark:hover:text-gray-300" role="tablist">
                  <!-- All Orders Tab -->
                  <li class="me-2" role="presentation">
                      <button class="inline-block p-4 border-b-2 rounded-t-lg" id="all-orders-tab" data-tabs-target="#all-orders" type="button" role="tab" aria-controls="all-orders" aria-selected="false">Pending</button>
                  </li>
                  <!-- Other Tabs for Status -->
                  <li class="me-2" role="presentation">
                      <button class="inline-block p-4 border-b-2 rounded-t-lg" id="in-pickup-tab" data-tabs-target="#in-pickup" type="button" role="tab" aria-controls="in-pickup" aria-selected="false">Dalam Pengambilan</button>
                  </li>
                  <li class="me-2" role="presentation">
                      <button class="inline-block p-4 border-b-2 rounded-t-lg" id="in-progress-tab" data-tabs-target="#in-progress" type="button" role="tab" aria-controls="in-progress" aria-selected="false">Sedang Dikerjakan</button>
                  </li>
                  <li class="me-2" role="presentation">
                      <button class="inline-block p-4 border-b-2 rounded-t-lg" id="in-delivery-tab" data-tabs-target="#in-delivery" type="button" role="tab" aria-controls="in-delivery" aria-selected="false">Dalam Pengiriman</button>
                  </li>
                  <li class="me-2" role="presentation">
                      <button class="inline-block p-4 border-b-2 rounded-t-lg" id="completed-orders-tab" data-tabs-target="#completed-orders" type="button" role="tab" aria-controls="completed-orders" aria-selected="false">Pesanan Selesai</button>
                  </li>
                  <li class="me-2" role="presentation">
                      <button class="inline-block p-4 border-b-2 rounded-t-lg" id="feedback-rating-tab" data-tabs-target="#feedback-rating" type="button" role="tab" aria-controls="feedback-rating" aria-selected="false">Feedback & Rating</button>
                  </li>
              </ul>
          </div>

          <!-- Tab Content -->
          <div id="default-styled-tab-content">
              <!-- Container for All Orders -->
              <div class="hidden p-4 rounded-lg bg-white dark:bg-gray-800" id="all-orders" role="tabpanel" aria-labelledby="all-orders-tab">
      <?php foreach ($orders['Pending'] as $order): ?>
          <!-- Container untuk setiap order yang terpisah -->
          <div class="order-container p-4 mb-4 border border-secondary bg-gray rounded-lg">
              <!-- Info Pesanan -->
              <div class="order-info flex gap-4">
                  <!-- Column untuk Order ID, Status, dan Order Date -->
                  <div class="flex-1">
                      <div class="font-bold text-black">Order ID:</div>
                      <div class="text-gray-700"><?= $order['id'] ?></div>
                      <div class="font-bold text-black">Status:</div>
                      <div class="<?= ($order['status'] == 'Pending') ? 'text-meta-1' : 'text-gray-700' ?>">
                          <?= $order['status'] ?>
                      </div>
                      <div class="font-bold text-black">Tanggal Order Masuk:</div>
                      <div class="text-gray-700"><?= date('d M Y', strtotime($order['created_at'])) ?></div>
                  </div>

                  <!-- Column untuk Nama Customer & Fee -->
                  <div class="flex-1">
                      <div class="font-bold text-black">Nama Customer:</div>
                      <div class="text-gray-700"><?= $order['user_name'] ?></div>
                      <div class="font-bold text-black">Fee:</div>
                      <div class="text-gray-700"><?= ($order['total_fee'] == 0 || empty($order['total_fee'])) ? 'Belum Ditimbang' : 'Rp ' . number_format($order['total_fee'], 2, ',', '.') ?></div>
                      <div class="font-bold text-black"> Tgl & Waktu Jemput</div>
                      <div class="text-gray-700"><?= $order['pickup_schedule'] ?></div>
                  </div>
              </div>
              <!-- Tombol untuk melihat detail dan mengambil order -->
              <div class="mt-4 flex gap-2">
              <button class="p-2 px-4 bg-white border border-stroke text-black rounded-lg">
                  <a href="order_detail.php?order_id=<?= $order['id'] ?>">View Details</a>
              </button>
                  <!-- Tombol Take Order -->
              <form method="POST" action="take_order.php">
                  <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                  <input type="hidden" name="seller_id" value="<?php echo $_SESSION['user_id']; ?>"> <!-- seller_id diambil dari session -->
                  <button type="submit" class="p-2 px-4 border border-stroke bg-secondary text-black rounded-lg">Take Order</button>
              </form>

                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>



             <!-- Container for Dalam Pengambilan, Payment Siap Dibayar, dan Sudah Dibayar orders -->
<div class="hidden p-4 rounded-lg bg-white dark:bg-gray-800" id="in-pickup" role="tabpanel" aria-labelledby="in-pickup-tab">
    <?php
    // Gabungkan beberapa status dalam satu array
    $statuses = array_merge($orders['dalam pengambilan'], $orders['payment siap dibayar'], $orders['sudah dibayar']);
    ?>

    <?php foreach ($statuses as $order): ?>
    <div class="order-container p-4 mb-4 border border-secondary bg-gray rounded-lg">
        <div class="order-info flex gap-4">
            <!-- Column untuk Order ID, Status, dan Order Date -->
            <div class="flex-1">
                <div class="font-bold text-black">Order ID:</div>
                <div class="text-gray-700"><?= $order['id'] ?></div>
                <div class="font-bold text-black">Status:</div>

                <!-- Status Display Logic -->
                <div>
                    <?php
                    // Status yang mungkin dan masing-masing kondisi
                    $statusClasses = [
                        'dalam pengambilan' => '',
                        'payment siap dibayar' => '',
                        'sudah dibayar' => 'text-green-500', // Hijau untuk "Sudah Dibayar"
                    ];

                    // Cek apakah statusnya sudah mencapai 'Payment Siap Dibayar' atau 'Sudah Dibayar'
                    if ($order['status'] == 'sudah dibayar') {
                        $statusClasses['dalam pengambilan'] = 'strikethrough red-text'; // Tercoret dan merah
                        $statusClasses['payment siap dibayar'] = 'strikethrough red-text'; // Tercoret dan merah
                        $statusClasses['sudah dibayar'] = 'green-text'; // Tercoret dan hijau
                    } elseif ($order['status'] == 'payment siap dibayar') {
                        $statusClasses['dalam pengambilan'] = 'strikethrough red-text'; // Tercoret dan merah
                        $statusClasses['payment siap dibayar'] = 'green-text'; // Tercoret dan merah
                    } elseif ($order['status'] == 'dalam pengambilan') {
                      $statusClasses['dalam pengambilan'] = 'green-text'; // Tercoret dan merah
                  }
                    ?>

                    <!-- Tampilkan status sesuai kondisi -->
                    <div class="<?= $statusClasses['dalam pengambilan'] ?>">Dalam Pengambilan</div>
                    <div class="<?= $statusClasses['payment siap dibayar'] ?>">Payment Siap Dibayar</div>
                    <div class="<?= $statusClasses['sudah dibayar'] ?>">Sudah Dibayar</div>
                    
                </div>
                                      <div class="font-bold text-black">Tanggal Order Masuk:</div>
                      <div class="text-gray-700"><?= date('d M Y', strtotime($order['created_at'])) ?></div>
            </div>

            <!-- Column untuk Nama Customer & Fee -->
            <div class="flex-1">
                <div class="font-bold text-black">Nama Customer:</div>
                <div class="text-gray-700"><?= $order['user_name'] ?></div>
                <div class="font-bold text-black">Fee:</div>
                <div class="text-gray-700"><?= ($order['total_fee'] == 0 || empty($order['total_fee'])) ? 'Belum Ditimbang' : 'Rp ' . number_format($order['total_fee'], 2, ',', '.') ?></div>
                <div class="font-bold text-black"> Tgl & Waktu Jemput</div>
                <div class="text-gray-700"><?= $order['pickup_schedule'] ?></div>
                <!-- Tombol Download Bukti Pembayaran (Hanya Muncul Jika Sudah Dibayar) -->
                <?php if ($order['status'] == 'sudah dibayar'): ?>
                    <div class="mt-6 mr-6 ">
                        <?php
                        // Menyusun path untuk file gambar bukti pembayaran
                        $proof_path = "../customer/proof_customer/customer_" . $order['id'] . ".jpg";
                        if (!file_exists($proof_path)) {
                            $proof_path = "../customer/proof_customer/customer_" . $order['id'] . ".png";
                        }
                        ?>
                        <!-- Tombol Download -->
                        <?php if (file_exists($proof_path)): ?>
                            <a href="<?= $proof_path ?>" download class="p-2 px-10 bg-meta-6 text-black rounded-lg">Download Bukti Pembayaran Customer</a>
                        <?php else: ?>
                            <p>Tidak ada bukti pembayaran.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
            
        </div>

        <!-- Buttons -->
        <div class="mt-4 flex gap-2">
              <button class="p-2 px-4 bg-white border border-stroke text-black rounded-lg">
                  <a href="order_detail.php?order_id=<?= $order['id'] ?>">View Details</a>
              </button>
                  <!-- Tombol Take Order -->
                  <?php if ($order['status'] == 'sudah dibayar'): ?>
              <form method="POST" action="start_order.php">
                  <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                  <input type="hidden" name="seller_id" value="<?php echo $_SESSION['user_id']; ?>"> <!-- seller_id diambil dari session -->
                  <button type="submit" class="p-2 px-4 border border-stroke bg-secondary text-black rounded-lg">Start Work</button>
              </form>
              <?php endif; ?> 

                            </div>

            <!-- Form untuk Fee dan Proof jika status bukan "Sudah Dibayar" -->
            <?php if ($order['status'] != 'sudah dibayar'): ?>
                <form action="update_fee.php" method="POST" enctype="multipart/form-data" class="flex gap-2 mt-4">
                    <input type="number" name="fee" class="p-1 border border-gray-300 rounded" placeholder="..Masukkan Fee Order.." required>
                    <input type="file" name="proof" accept="image/png, image/jpeg" required>
                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>"> <!-- Order ID sebagai parameter -->
                    ---->
                    <button type="submit" name="update_fee" class="p-1 px-4 bg-meta-6 text-black rounded-lg">Send Fee & Proof</button>
                    <----
                </form>
            <?php endif; ?>
                  
    </div>
    <?php endforeach; ?>
</div>



              <!-- Container for Sedang Dikerjakan orders -->
              <div class="hidden p-4 rounded-lg bg-white dark:bg-gray-800" id="in-progress" role="tabpanel" aria-labelledby="in-progress-tab">
                  <?php foreach ($orders['sedang dikerjakan'] as $order): ?>
                  <div class="order-container p-4 mb-4 border border-secondary bg-gray rounded-lg">
                  <div class="order-info flex gap-4">
                  <!-- Column untuk Order ID, Status, dan Order Date -->
                  <div class="flex-1">
                      <div class="font-bold text-black">Order ID:</div>
                      <div class="text-gray-700"><?= $order['id'] ?></div>
                      <div class="font-bold text-black">Status:</div>
                      <div class="<?= ($order['status'] == 'sedang dikerjakan') ? 'text-meta-3' : 'text-gray-700' ?>">
                          <?= $order['status'] ?>
                      </div>
                      <div class="font-bold text-black">Tanggal Order Masuk:</div>
                      <div class="text-gray-700"><?= date('d M Y', strtotime($order['created_at'])) ?></div>
                  </div>

                  <!-- Column untuk Nama Customer & Fee -->
                  <div class="flex-1">
                      <div class="font-bold text-black">Nama Customer:</div>
                      <div class="text-gray-700"><?= $order['user_name'] ?></div>
                      <div class="font-bold text-black">Fee:</div>
                      <div class="text-gray-700"><?= ($order['total_fee'] == 0 || empty($order['total_fee'])) ? 'Belum Ditimbang' : 'Rp ' . number_format($order['total_fee'], 2, ',', '.') ?></div>
                      <div class="font-bold text-black"> Tgl & Waktu Jemput</div>
                      <div class="text-gray-700"><?= $order['pickup_schedule'] ?></div>
                      <?php if ($order['status'] == 'sedang dikerjakan'): ?>
                    <div class="mt-6 mr-6 ">
                        <?php
                        // Menyusun path untuk file gambar bukti pembayaran
                        $proof_path = "../customer/proof_customer/customer_" . $order['id'] . ".jpg";
                        if (!file_exists($proof_path)) {
                            $proof_path = "../customer/proof_customer/customer_" . $order['id'] . ".png";
                        }
                        ?>
                        <!-- Tombol Download -->
                        <?php if (file_exists($proof_path)): ?>
                            <a href="<?= $proof_path ?>" download class="p-2 px-10 bg-meta-6 text-black rounded-lg">Download Bukti Pembayaran Customer</a>
                        <?php else: ?>
                            <p>Tidak ada bukti pembayaran.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                  </div>
              </div>
              <!-- Tombol untuk melihat detail dan mengambil order -->
              <div class="mt-4 flex gap-2">
              <button class="p-2 px-4 bg-white border border-stroke text-black rounded-lg">
                  <a href="order_detail.php?order_id=<?= $order['id'] ?>">View Details</a>
              </button>
                  <!-- Tombol Take Order -->
              <form method="POST" action="ship_order.php">
                  <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                  <input type="hidden" name="seller_id" value="<?php echo $_SESSION['user_id']; ?>"> <!-- seller_id diambil dari session -->
                  <button type="submit" class="p-2 px-4 border border-stroke bg-secondary text-black rounded-lg">Ship Order</button>
              </form>

                            </div>
                  </div>
                  <?php endforeach; ?>
              </div>

              <!-- Container for Dalam Pengiriman orders -->
              <div class="hidden p-4 rounded-lg bg-white dark:bg-gray-800" id="in-delivery" role="tabpanel" aria-labelledby="in-delivery-tab">
                  <?php foreach ($orders['dalam pengiriman'] as $order): ?>
                  <div class="order-container p-4 mb-4 border border-secondary bg-gray rounded-lg">
                  <div class="order-info flex gap-4">
                  <!-- Column untuk Order ID, Status, dan Order Date -->
                  <div class="flex-1">
                      <div class="font-bold text-black">Order ID:</div>
                      <div class="text-gray-700"><?= $order['id'] ?></div>
                      <div class="font-bold text-black">Status:</div>
                      <div class="<?= ($order['status'] == 'dalam pengiriman') ? 'text-meta-3' : 'text-gray-700' ?>">
                          <?= $order['status'] ?>
                      </div>
                      <div class="font-bold text-black">Tanggal Order Masuk:</div>
                      <div class="text-gray-700"><?= date('d M Y', strtotime($order['created_at'])) ?></div>
                  </div>

                  <!-- Column untuk Nama Customer & Fee -->
                  <div class="flex-1">
                      <div class="font-bold text-black">Nama Customer:</div>
                      <div class="text-gray-700"><?= $order['user_name'] ?></div>
                      <div class="font-bold text-black">Fee:</div>
                      <div class="text-gray-700"><?= ($order['total_fee'] == 0 || empty($order['total_fee'])) ? 'Belum Ditimbang' : 'Rp ' . number_format($order['total_fee'], 2, ',', '.') ?></div>
                      <div class="font-bold text-black"> Tgl & Waktu Jemput</div>
                      <div class="text-gray-700"><?= $order['pickup_schedule'] ?></div>
                      <?php if ($order['status'] == 'dalam pengiriman'): ?>
                    <div class="mt-6 mr-6 ">
                        <?php
                        // Menyusun path untuk file gambar bukti pembayaran
                        $proof_path = "../customer/proof_customer/customer_" . $order['id'] . ".jpg";
                        if (!file_exists($proof_path)) {
                            $proof_path = "../customer/proof_customer/customer_" . $order['id'] . ".png";
                        }
                        ?>
                        <!-- Tombol Download -->
                        <?php if (file_exists($proof_path)): ?>
                            <a href="<?= $proof_path ?>" download class="p-2 px-10 bg-meta-6 text-black rounded-lg">Download Bukti Pembayaran Customer</a>
                        <?php else: ?>
                            <p>Tidak ada bukti pembayaran.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                  </div>
              </div>
              <!-- Tombol untuk melihat detail dan mengambil order -->
              <div class="mt-4 flex gap-2">
              <button class="p-2 px-4 bg-white border border-stroke text-black rounded-lg">
                  <a href="order_detail.php?order_id=<?= $order['id'] ?>">View Details</a>
              </button>
                  <!-- Tombol Take Order -->
              <form method="POST" action="complete_order.php">
                  <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                  <input type="hidden" name="seller_id" value="<?php echo $_SESSION['user_id']; ?>"> <!-- seller_id diambil dari session -->
                  <button type="submit" class="p-2 px-4 border border-stroke bg-meta-3 text-black rounded-lg">Mark As Done</button>
              </form>

                            </div>
                  </div>
                  <?php endforeach; ?>
              </div>

              <!-- Container for Pesanan Selesai orders -->
  <div class="hidden p-4 rounded-lg bg-white dark:bg-gray-800" id="completed-orders" role="tabpanel" aria-labelledby="completed-orders-tab">
      <?php foreach ($orders['Pesanan Selesai'] as $order): ?>
      <div class="order-container p-4 mb-4 border border-secondary bg-gray rounded-lg">
      <div class="order-info flex gap-4">
                  <!-- Column untuk Order ID, Status, dan Order Date -->
                  <div class="flex-1">
                      <div class="font-bold text-black">Order ID:</div>
                      <div class="text-gray-700"><?= $order['id'] ?></div>
                      <div class="font-bold text-black">Status:</div>
                      <div class="<?= ($order['status'] == 'pesanan selesai') ? 'text-meta-3' : 'text-gray-700' ?>">
                          <?= $order['status'] ?>
                      </div>
                      <div class="font-bold text-black">Tanggal Order Masuk:</div>
                      <div class="text-gray-700"><?= date('d M Y', strtotime($order['created_at'])) ?></div>
                  </div>

                  <!-- Column untuk Nama Customer & Fee -->
                  <div class="flex-1">
                      <div class="font-bold text-black">Nama Customer:</div>
                      <div class="text-gray-700"><?= $order['user_name'] ?></div>
                      <div class="font-bold text-black">Fee:</div>
                      <div class="text-gray-700"><?= ($order['total_fee'] == 0 || empty($order['total_fee'])) ? 'Belum Ditimbang' : 'Rp ' . number_format($order['total_fee'], 2, ',', '.') ?></div>
                      <div class="font-bold text-black"> Tgl & Waktu Jemput</div>
                      <div class="text-gray-700"><?= $order['pickup_schedule'] ?></div>
                      <?php if ($order['status'] == 'pesanan selesai'): ?>
                    <div class="mt-6 mr-6 ">
                        <?php
                        // Menyusun path untuk file gambar bukti pembayaran
                        $proof_path = "../customer/proof_customer/customer_" . $order['id'] . ".jpg";
                        if (!file_exists($proof_path)) {
                            $proof_path = "../customer/proof_customer/customer_" . $order['id'] . ".png";
                        }
                        ?>
                        <!-- Tombol Download -->
                        <?php if (file_exists($proof_path)): ?>
                            <a href="<?= $proof_path ?>" download class="p-2 px-10 bg-meta-6 text-black rounded-lg">Download Bukti Pembayaran Customer</a>
                        <?php else: ?>
                            <p>Tidak ada bukti pembayaran.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                  </div>
              </div>
              <!-- Tombol untuk melihat detail dan mengambil order -->
              <div class="mt-4 flex gap-2">
              <button class="p-2 px-4 bg-white border border-stroke text-black rounded-lg">
                  <a href="order_detail.php?order_id=<?= $order['id'] ?>">View Details</a>
              </button>
                  <!-- Tombol Take Order -->


                            </div>
      </div>
      <?php endforeach; ?>
  </div>

  <!-- Container for Feedback & Rating -->
  <div class="hidden p-4 rounded-lg bg-white dark:bg-gray-800" id="feedback-rating" role="tabpanel" aria-labelledby="feedback-rating-tab">
      <?php foreach ($orders['telah dirating'] as $order): ?>
      <div class="order-container p-4 mb-4 border border-secondary bg-gray rounded-lg">
      <div class="order-info flex gap-4">
                  <!-- Column untuk Order ID, Status, dan Order Date -->
                  <div class="flex-1">
                      <div class="font-bold text-black">Order ID:</div>
                      <div class="text-gray-700"><?= $order['id'] ?></div>
                      <div class="font-bold text-black">Status:</div>
                      <div class="<?= ($order['status'] == 'telah dirating') ? 'text-warning' : 'text-gray-700' ?>">
                          <?= $order['status'] ?>
                      </div>
                      <div class="font-bold text-black">Tanggal Order Masuk:</div>
                      <div class="text-gray-700"><?= date('d M Y', strtotime($order['created_at'])) ?></div>
                  </div>

                  <!-- Column untuk Nama Customer & Fee -->
                  <div class="flex-1">
                      <div class="font-bold text-black">Nama Customer:</div>
                      <div class="text-gray-700"><?= $order['user_name'] ?></div>
                      <div class="font-bold text-black">Fee:</div>
                      <div class="text-gray-700"><?= ($order['total_fee'] == 0 || empty($order['total_fee'])) ? 'Belum Ditimbang' : 'Rp ' . number_format($order['total_fee'], 2, ',', '.') ?></div>
                      <div class="font-bold text-black"> Tgl & Waktu Jemput</div>
                      <div class="text-gray-700"><?= $order['pickup_schedule'] ?></div>
                  </div>
              </div>
              <!-- Tombol untuk melihat detail dan mengambil order -->
              <div class="mt-4 flex gap-2">
              <button class="p-2 px-4 bg-white border border-stroke text-black rounded-lg">
                  <a href="order_detail.php?order_id=<?= $order['id'] ?>">View Details</a>
              </button>
                  <!-- Tombol Take Order -->
              <form method="POST" action="take_order.php">
                  <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                  <input type="hidden" name="seller_id" value="<?php echo $_SESSION['user_id']; ?>"> <!-- seller_id diambil dari session -->
                  <button type="submit" class="p-2 px-4 border border-stroke bg-meta-6 text-black rounded-lg">Lihat Rating & Feedback</button>
              </form>

                            </div>
      </div>
      <?php endforeach; ?>
  </div>

  </div>
  </main>

  <script>
    // Fungsi untuk mengubah tab yang aktif
    document.querySelectorAll('[role="tab"]').forEach(tab => {
      tab.addEventListener('click', function () {
          // Ambil ID tab yang dipilih
          const targetTab = tab.getAttribute('aria-controls');
          
          // Sembunyikan semua konten tab
          document.querySelectorAll('[role="tabpanel"]').forEach(panel => {
              panel.classList.add('hidden');
          });

          // Hilangkan atribut aria-selected pada semua tab
          document.querySelectorAll('[role="tab"]').forEach(t => {
              t.setAttribute('aria-selected', 'false');
              t.classList.remove('text-purple-600', 'border-purple-600', 'border-b-2'); // Non-aktif
              t.classList.add('text-gray-400', 'border-transparent'); // Non-aktif style (ganti warna jika diperlukan)
          });

          // Tampilkan konten tab yang sesuai
          document.getElementById(targetTab).classList.remove('hidden');

          // Set tab yang dipilih sebagai aktif
          tab.setAttribute('aria-selected', 'true');
          tab.classList.add('text-purple-600', 'border-purple-600', 'border-b-2'); // Aktif dengan garis bawah
          tab.classList.remove('text-gray-400', 'border-transparent'); // Hapus kelas non-aktif
      });
    });

    // Function to show order details
    function openOrderDetails(orderId) {
        alert('View details of order ' + orderId);
    }

    // Function to handle 'Take Order' action
    function takeOrder(orderId) {
        // Make AJAX request to update order status
        alert('Taking order ' + orderId);
    }

    // Function to update fee
    function updateFee(orderId) {
        alert('Updating fee for order ' + orderId);
    }

    // Function to start work on order
    function startWork(orderId) {
        alert('Starting work on order ' + orderId);
    }

    // Function to ship order
    function shipOrder(orderId) {
        alert('Shipping order ' + orderId);
    }
  </script>




        </div>
        <!-- ===== Content Area End ===== -->
          
      </div>
      <!-- ===== Page Wrapper End ===== -->
      <script defer src="../bundle.js"></script>
    </body>
  </html>


