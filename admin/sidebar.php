<?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
<div class="flex h-screen bg-gray-50 overflow-hidden">

  <!-- Mobile Overlay -->
  <div id="mobile-menu-overlay" class="fixed inset-0 bg-black bg-opacity-50 hidden z-40 transition-opacity" onclick="toggleSidebar()"></div>

  <!-- Sidebar -->
  <aside id="sidebar" class="fixed inset-y-0 left-0 w-72 bg-gradient-to-b from-gray-50 to-gray-100 shadow-2xl transform -translate-x-full md:translate-x-0 transition-transform z-50 flex flex-col overflow-hidden border-r border-gray-200">
    
    <!-- Logo + User Profile with Red Gradient Background (Admin) -->
    <div class="bg-gradient-to-r from-red-600 to-rose-700 p-6 shadow-lg">
      <div class="flex items-center gap-4">
        <div class="relative">
          <img src="../assets/logo.png" alt="FEU Roosevelt Marikina" class="h-14 w-14 rounded-full shadow-xl ring-4 ring-white/30">
          <div class="absolute -bottom-1 -right-1 w-4 h-4 bg-red-400 rounded-full border-2 border-white animate-pulse"></div>
        </div>
        <div class="flex-1">
          <?php if(isset($_SESSION['fname'])): ?>
            <div class="text-white font-bold text-lg leading-5 truncate drop-shadow-md"><?= htmlspecialchars($_SESSION['fname']) ?></div>
            <div class="text-red-100 text-sm capitalize truncate flex items-center gap-1">
              <span class="w-2 h-2 bg-red-300 rounded-full"></span>
              <?= htmlspecialchars($_SESSION['role'] ?? 'Administrator') ?>
            </div>
          <?php else: ?>
            <div class="text-white font-bold text-lg drop-shadow-md">EFMS Portal</div>
            <div class="text-red-100 text-sm flex items-center gap-1">
              <span class="w-2 h-2 bg-red-300 rounded-full"></span>
              Administrator
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Navigation (scrollable) -->
    <nav class="flex-1 overflow-y-auto p-5 space-y-2 scrollbar-thin scrollbar-thumb-gray-300 scrollbar-track-gray-100 flex flex-col bg-white">
      <ul class="space-y-2 flex-1">
        <?php
        $navItems = [
          'dashboard.php' => ['icon' => 'layout-dashboard', 'label' => 'Dashboard', 'color' => 'red', 'badge' => null],
          'bookings' => [
            'icon' => 'calendar-days',
            'label' => 'Bookings',
            'color' => 'blue',
            'badge' => '5',
            'submenu' => [
              'Walk-in' => 'bookings/walk-in_bookings.php',
              'Equipment' => 'bookings/equipment_bookings.php',
              'Facility' => 'bookings/facility_bookings.php',
            ],
          ],
          'facilities.php' => ['icon' => 'building-2', 'label' => 'Facilities', 'color' => 'purple', 'badge' => null],
          'equipment.php' => ['icon' => 'wrench', 'label' => 'Equipment', 'color' => 'green', 'badge' => null],
          'maintenance.php' => ['icon' => 'settings', 'label' => 'Maintenance', 'color' => 'amber', 'badge' => '2'],
          'event.php' => ['icon' => 'calendar-plus', 'label' => 'Events', 'color' => 'indigo', 'badge' => null],
          'users.php' => ['icon' => 'users', 'label' => 'Users', 'color' => 'teal', 'badge' => null],
          'reports.php' => ['icon' => 'file-text', 'label' => 'Reports', 'color' => 'orange', 'badge' => null],
          'logs.php' => ['icon' => 'history', 'label' => 'Logs', 'color' => 'pink', 'badge' => null],
          'settings.php' => ['icon' => 'settings-2', 'label' => 'Settings', 'color' => 'gray', 'badge' => null],
        ];

        foreach ($navItems as $file => $item) {
          // Professional color schemes for each item
          $colors = [
            'red' => ['bg' => 'from-red-50 to-rose-50', 'hover' => 'hover:from-red-100 hover:to-rose-100', 'icon' => 'text-red-600', 'border' => 'border-red-500', 'badge' => 'bg-red-500'],
            'blue' => ['bg' => 'from-blue-50 to-indigo-50', 'hover' => 'hover:from-blue-100 hover:to-indigo-100', 'icon' => 'text-blue-600', 'border' => 'border-blue-500', 'badge' => 'bg-blue-500'],
            'green' => ['bg' => 'from-green-50 to-emerald-50', 'hover' => 'hover:from-green-100 hover:to-emerald-100', 'icon' => 'text-green-600', 'border' => 'border-green-500', 'badge' => 'bg-green-500'],
            'amber' => ['bg' => 'from-amber-50 to-yellow-50', 'hover' => 'hover:from-amber-100 hover:to-yellow-100', 'icon' => 'text-amber-600', 'border' => 'border-amber-500', 'badge' => 'bg-amber-500'],
            'purple' => ['bg' => 'from-purple-50 to-pink-50', 'hover' => 'hover:from-purple-100 hover:to-pink-100', 'icon' => 'text-purple-600', 'border' => 'border-purple-500', 'badge' => 'bg-purple-500'],
            'teal' => ['bg' => 'from-teal-50 to-cyan-50', 'hover' => 'hover:from-teal-100 hover:to-cyan-100', 'icon' => 'text-teal-600', 'border' => 'border-teal-500', 'badge' => 'bg-teal-500'],
            'gray' => ['bg' => 'from-gray-50 to-slate-50', 'hover' => 'hover:from-gray-100 hover:to-slate-100', 'icon' => 'text-gray-600', 'border' => 'border-gray-500', 'badge' => 'bg-gray-500'],
            'indigo' => ['bg' => 'from-indigo-50 to-blue-50', 'hover' => 'hover:from-indigo-100 hover:to-blue-100', 'icon' => 'text-indigo-600', 'border' => 'border-indigo-500', 'badge' => 'bg-indigo-500'],
            'orange' => ['bg' => 'from-orange-50 to-amber-50', 'hover' => 'hover:from-orange-100 hover:to-amber-100', 'icon' => 'text-orange-600', 'border' => 'border-orange-500', 'badge' => 'bg-orange-500'],
            'pink' => ['bg' => 'from-pink-50 to-rose-50', 'hover' => 'hover:from-pink-100 hover:to-rose-100', 'icon' => 'text-pink-600', 'border' => 'border-pink-500', 'badge' => 'bg-pink-500'],
          ];
          
          $color = $colors[$item['color']];
          
          if (isset($item['submenu'])) {
            // Handle submenu items
            $isActiveMain = false;
            foreach ($item['submenu'] as $subLabel => $subLink) {
              if (basename($subLink) === $currentPage) {
                $isActiveMain = true;
                break;
              }
            }
            
            $activeMainClass = $isActiveMain 
              ? "bg-gradient-to-r {$color['bg']} shadow-lg scale-105 border-l-4 {$color['border']}"
              : "hover:bg-gradient-to-r {$color['hover']} hover:shadow-md hover:scale-105 border-l-4 border-transparent";
            
            echo '<li>
              <div class="flex flex-col">
                <button onclick="toggleDropdown(this)" class="flex items-center gap-4 px-4 py-3 rounded-xl '.$activeMainClass.' relative group transition-all duration-300">
                  <div class="p-2 rounded-lg bg-white shadow-sm group-hover:shadow-md transition-shadow">
                    <i data-lucide="'.$item['icon'].'" class="w-5 h-5 '.$color['icon'].' transition-colors"></i>
                  </div>
                  <span class="text-gray-700 font-medium group-hover:text-gray-900 transition-colors flex-1">'.$item['label'].'</span>';
            
            if ($item['badge']) {
              echo '<span class="px-2 py-1 text-xs font-bold text-white '.$color['badge'].' rounded-full animate-pulse">'.$item['badge'].'</span>';
            }
            
            echo '<i data-lucide="chevron-down" class="w-4 h-4 text-gray-500 transition-transform duration-300 '.($isActiveMain ? 'rotate-180' : '').'"></i>
                </button>
                <div class="ml-14 mt-2 space-y-1 overflow-hidden transition-all duration-300 '.($isActiveMain ? 'max-h-40' : 'max-h-0').'">';
            
            foreach ($item['submenu'] as $subLabel => $subLink) {
              $isActiveSub = basename($subLink) === $currentPage;
              $subClass = $isActiveSub 
                ? 'bg-gradient-to-r '.$color['bg'].' font-medium text-gray-900' 
                : 'hover:bg-gray-100 text-gray-600';
              
              echo '<a href="'.$subLink.'" class="block px-4 py-2 rounded-lg transition-all duration-200 '.$subClass.'">'.$subLabel.'</a>';
            }
            
            echo '</div></div></li>';
          } else {
            // Handle regular menu items
            $isActive = ($currentPage === $file);
            $activeClass = $isActive 
              ? "bg-gradient-to-r {$color['bg']} shadow-lg scale-105 border-l-4 {$color['border']}"
              : "hover:bg-gradient-to-r {$color['hover']} hover:shadow-md hover:scale-105 border-l-4 border-transparent";
            
            echo '<li>
              <a href="'.$file.'" class="flex items-center gap-4 px-4 py-3 rounded-xl '.$activeClass.' relative group transition-all duration-300">
                <div class="p-2 rounded-lg bg-white shadow-sm group-hover:shadow-md transition-shadow">
                  <i data-lucide="'.$item['icon'].'" class="w-5 h-5 '.$color['icon'].' transition-colors"></i>
                </div>
                <span class="text-gray-700 font-medium group-hover:text-gray-900 transition-colors flex-1">'.$item['label'].'</span>';
            
            if ($item['badge']) {
              echo '<span class="px-2 py-1 text-xs font-bold text-white '.$color['badge'].' rounded-full animate-pulse">'.$item['badge'].'</span>';
            }
            
            if ($isActive) {
              echo '<div class="absolute right-3 w-2 h-2 bg-red-500 rounded-full animate-pulse"></div>';
            }
            echo '</a></li>';
          }
        }
        ?>
      </ul>
      
      <!-- Logout Button at Bottom -->
      <div class="pt-4 border-t border-gray-200">
        <a id="logoutLink" href="../auth/logout.php" class="flex items-center justify-center gap-3 px-4 py-3 rounded-xl bg-gradient-to-r from-red-500 to-rose-500 hover:from-red-600 hover:to-rose-600 text-white shadow-lg hover:shadow-xl transform hover:scale-105 transition-all duration-300">
          <i data-lucide="log-out" class="w-5 h-5"></i>
          <span class="font-semibold">Logout</span>
        </a>
      </div>
    </nav>
  </aside>

  <!-- SweetAlert2 and Lucide -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://unpkg.com/lucide@latest"></script>

  <!-- Main Content -->
  <div class="flex-1 md:ml-72 overflow-auto relative">
    <!-- Mobile Top Bar -->
    <div class="flex items-center justify-between p-4 bg-white shadow-sm md:hidden sticky top-0 z-30">
      <button onclick="toggleSidebar()" class="text-red-600 hover:text-red-700 focus:outline-none transition-colors">
        <i data-lucide="menu" class="w-6 h-6"></i>
      </button>
      <span class="font-bold text-lg bg-gradient-to-r from-red-600 to-rose-700 bg-clip-text text-transparent">EFMS Portal</span>
    </div>
  </div>
</div>

<!-- Custom scrollbar styles -->
<style>
  /* Custom scrollbar for Webkit browsers */
  .scrollbar-thin::-webkit-scrollbar {
    width: 6px;
  }
  .scrollbar-thin::-webkit-scrollbar-track {
    background: #f3f4f6;
    border-radius: 3px;
  }
  .scrollbar-thin::-webkit-scrollbar-thumb {
    background: #d1d5db;
    border-radius: 3px;
  }
  .scrollbar-thin::-webkit-scrollbar-thumb:hover {
    background: #9ca3af;
  }
</style>

<script>
  // Toggle sidebar for mobile
  function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('mobile-menu-overlay');
    sidebar.classList.toggle('-translate-x-full');
    overlay.classList.toggle('hidden');
  }

  // Toggle dropdown menu
  function toggleDropdown(button) {
    const dropdown = button.nextElementSibling;
    const chevron = button.querySelector('i[data-lucide="chevron-down"]');
    
    if (dropdown.style.maxHeight && dropdown.style.maxHeight !== '0px') {
      dropdown.style.maxHeight = '0';
      dropdown.classList.remove('max-h-40');
      chevron.classList.remove('rotate-180');
    } else {
      dropdown.style.maxHeight = dropdown.scrollHeight + 'px';
      dropdown.classList.add('max-h-40');
      chevron.classList.add('rotate-180');
    }
  }

  // Ensure Lucide icons load after DOM
  document.addEventListener('DOMContentLoaded', () => {
    lucide.createIcons();
    
    // Auto-open active dropdown on page load
    document.querySelectorAll('.max-h-40').forEach(dropdown => {
      if (dropdown && dropdown.classList.contains('max-h-40')) {
        dropdown.style.maxHeight = dropdown.scrollHeight + 'px';
      }
    });
  });

  // Logout confirmation
  (function(){
    const logoutLink = document.getElementById('logoutLink');
    if(!logoutLink) return;
    logoutLink.addEventListener('click', function(e){
      e.preventDefault();
      const href = this.getAttribute('href');
      if (window.Swal) {
        Swal.fire({
          title: 'Logout Confirmation',
          text: 'Are you sure you want to logout?',
          icon: 'question',
          showCancelButton: true,
          confirmButtonColor: '#ef4444',
          cancelButtonColor: '#6b7280',
          confirmButtonText: 'Yes, logout',
          cancelButtonText: 'Cancel',
          reverseButtons: true
        }).then((result) => {
          if (result.isConfirmed) {
            window.location.href = href;
          }
        });
      } else {
        if (confirm('Are you sure you want to logout?')) {
          window.location.href = href;
        }
      }
    });
  })();
</script>