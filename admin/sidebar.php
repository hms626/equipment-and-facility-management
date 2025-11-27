<?php 
// Get the current page name and directory
$currentPage = basename($_SERVER['PHP_SELF']);
$currentDir = dirname($_SERVER['PHP_SELF']);

// Determine base path - check if we're in a subdirectory
$basePath = '';
if (strpos($currentDir, '/bookings') !== false) {
    $basePath = '../';
} elseif (strpos($currentDir, '/admin') === false) {
    $basePath = 'admin/';
}
?>
<!-- Mobile Overlay -->
<div id="mobile-menu-overlay" class="fixed inset-0 bg-black bg-opacity-50 hidden z-40 transition-opacity duration-300" onclick="toggleSidebar()"></div>

<!-- Sidebar -->
<aside id="sidebar" class="fixed inset-y-0 left-0 w-72 bg-gradient-to-b from-white to-gray-50 shadow-2xl transform -translate-x-full md:translate-x-0 transition-transform duration-300 z-50 flex flex-col overflow-hidden border-r border-gray-200">
    
    <!-- Modern Logo + User Profile with Enhanced Gradient Background -->
    <div class="gradient-bg p-6 shadow-xl relative overflow-hidden">
      <!-- Modern decorative background elements -->
      <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-green-400/20 to-yellow-400/20 rounded-full -translate-y-16 translate-x-16 floating-animation"></div>
       <div class="absolute bottom-0 left-0 w-24 h-24 bg-gradient-to-tr from-emerald-400/20 to-yellow-400/20 rounded-full translate-y-12 -translate-x-12 floating-animation" style="animation-delay: -3s;"></div>
      
      <div class="flex items-center gap-4 relative z-10">
        <div class="relative">
          <!-- Fixed logo path to work from any subdirectory -->
          <img src="<?php echo $basePath; ?>../assets/logo.png" alt="FEU Roosevelt Marikina" class="h-16 w-16 rounded-full shadow-2xl ring-4 ring-white/30 transition-transform hover:scale-105">
           <div class="absolute -bottom-1 -right-1 w-5 h-5 bg-gradient-to-r from-yellow-400 to-yellow-500 rounded-full border-2 border-white animate-pulse shadow-lg"></div>
        </div>
        <div class="flex-1">
          <?php if(isset($_SESSION['fname'])): ?>
            <div class="text-white font-bold text-xl leading-6 truncate drop-shadow-lg"><?= htmlspecialchars($_SESSION['fname']) ?></div>
            <div class="text-green-100 text-sm capitalize truncate flex items-center gap-2 mt-1">
              <div class="flex items-center gap-1">
                 <span class="w-2 h-2 bg-yellow-400 rounded-full animate-pulse"></span>
                <span class="font-medium"><?= htmlspecialchars($_SESSION['role'] ?? 'Administrator') ?></span>
              </div>
            </div>
          <?php else: ?>
            <div class="text-white font-bold text-xl drop-shadow-lg">EFMS Portal</div>
            <div class="text-green-100 text-sm flex items-center gap-2 mt-1">
              <div class="flex items-center gap-1">
                 <span class="w-2 h-2 bg-yellow-400 rounded-full animate-pulse"></span>
                <span class="font-medium">Administrator</span>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Enhanced Navigation (scrollable) -->
    <nav class="flex-1 overflow-y-auto p-6 space-y-3 scrollbar-thin scrollbar-thumb-gray-300 scrollbar-track-transparent flex flex-col bg-gradient-to-b from-white to-gray-50">
      <ul class="space-y-3 flex-1">
        <?php
        // Navigation items with absolute paths from admin directory
        $navItems = [
          'dashboard.php' => ['icon' => 'layout-dashboard', 'label' => 'Dashboard', 'color' => 'green', 'badge' => null, 'desc' => 'Overview & Analytics'],
          'bookings' => [
            'icon' => 'calendar-days',
            'label' => 'Bookings',
            'color' => 'emerald',
            'badge' => null,
            'desc' => 'Manage Reservations',
            'submenu' => [
              'Walk-in' => 'bookings/walk-in_bookings.php',
              'Equipment' => 'bookings/equipment_bookings.php',
              'Facility' => 'bookings/facility_bookings.php',
            ],
          ],
          'facilities.php' => ['icon' => 'building-2', 'label' => 'Facilities', 'color' => 'teal', 'badge' => null, 'desc' => 'Room & Space Management'],
          'equipment' => [
            'icon' => 'package',
            'label' => 'Equipment',
            'color' => 'purple',
            'badge' => null,
            'desc' => 'Inventory Management',
            'submenu' => [
              'Inventory' => 'equipment.php',
              'Manage Returns' => 'manage_returns.php',
            ],
          ],
          'maintenance.php' => ['icon' => 'settings', 'label' => 'Maintenance', 'color' => 'amber', 'badge' => null, 'desc' => 'System Maintenance'],
          'event.php' => ['icon' => 'calendar-plus', 'label' => 'Events', 'color' => 'indigo', 'badge' => null, 'desc' => 'Event Management'],
          'users' => [
            'icon' => 'users',
            'label' => 'Users',
            'color' => 'blue',
            'badge' => null,
            'desc' => 'User Administration',
            'submenu' => [
              'User Management' => 'users.php',
              'Password Reset Requests' => 'password_reset_requests.php',
            ],
          ],
          'reports.php' => ['icon' => 'file-text', 'label' => 'Reports', 'color' => 'orange', 'badge' => null, 'desc' => 'Analytics & Reports'],
          'incidents.php' => ['icon' => 'alert-triangle', 'label' => 'Incidents', 'color' => 'pink', 'badge' => null, 'desc' => 'Damage/Loss & Restrictions'],
          'logs.php' => ['icon' => 'history', 'label' => 'Logs', 'color' => 'pink', 'badge' => null, 'desc' => 'Activity History'],
          'settings.php' => ['icon' => 'settings-2', 'label' => 'Settings', 'color' => 'pink', 'badge' => null, 'desc' => 'System Configuration'],
        ];

        foreach ($navItems as $file => $item) {
          // Enhanced professional color schemes
          $colors = [
            'green'   => ['bg' => 'from-green-50 to-emerald-50', 'hover' => 'hover:from-green-100 hover:to-emerald-100', 'icon' => 'text-green-600', 'border' => 'border-green-500', 'badge' => 'bg-gradient-to-r from-green-500 to-green-600', 'shadow' => 'shadow-green-200/50'],
            'emerald' => ['bg' => 'from-emerald-50 to-teal-50', 'hover' => 'hover:from-emerald-100 hover:to-teal-100', 'icon' => 'text-emerald-600', 'border' => 'border-emerald-500', 'badge' => 'bg-gradient-to-r from-emerald-500 to-emerald-600', 'shadow' => 'shadow-emerald-200/50'],
            'amber'   => ['bg' => 'from-amber-50 to-yellow-50', 'hover' => 'hover:from-amber-100 hover:to-yellow-100', 'icon' => 'text-amber-600', 'border' => 'border-amber-500', 'badge' => 'bg-gradient-to-r from-amber-500 to-orange-500', 'shadow' => 'shadow-amber-200/50'],
            'blue'    => ['bg' => 'from-blue-50 to-indigo-50', 'hover' => 'hover:from-blue-100 hover:to-indigo-100', 'icon' => 'text-blue-600', 'border' => 'border-blue-500', 'badge' => 'bg-gradient-to-r from-blue-500 to-blue-600', 'shadow' => 'shadow-blue-200/50'],
            'purple'  => ['bg' => 'from-purple-50 to-violet-50', 'hover' => 'hover:from-purple-100 hover:to-violet-100', 'icon' => 'text-purple-600', 'border' => 'border-purple-500', 'badge' => 'bg-gradient-to-r from-purple-500 to-purple-600', 'shadow' => 'shadow-purple-200/50'],
            'teal'    => ['bg' => 'from-teal-50 to-cyan-50', 'hover' => 'hover:from-teal-100 hover:to-cyan-100', 'icon' => 'text-teal-600', 'border' => 'border-teal-500', 'badge' => 'bg-gradient-to-r from-teal-500 to-teal-600', 'shadow' => 'shadow-teal-200/50'],
            'indigo'  => ['bg' => 'from-indigo-50 to-blue-50', 'hover' => 'hover:from-indigo-100 hover:to-blue-100', 'icon' => 'text-indigo-600', 'border' => 'border-indigo-500', 'badge' => 'bg-gradient-to-r from-indigo-500 to-indigo-600', 'shadow' => 'shadow-indigo-200/50'],
            'orange'  => ['bg' => 'from-orange-50 to-amber-50', 'hover' => 'hover:from-orange-100 hover:to-amber-100', 'icon' => 'text-orange-600', 'border' => 'border-orange-500', 'badge' => 'bg-gradient-to-r from-orange-500 to-orange-600', 'shadow' => 'shadow-orange-200/50'],
            'pink'    => ['bg' => 'from-pink-50 to-rose-50', 'hover' => 'hover:from-pink-100 hover:to-rose-100', 'icon' => 'text-pink-600', 'border' => 'border-pink-500', 'badge' => 'bg-gradient-to-r from-pink-500 to-pink-600', 'shadow' => 'shadow-pink-200/50'],
            'red'     => ['bg' => 'from-red-50 to-rose-50', 'hover' => 'hover:from-red-100 hover:to-rose-100', 'icon' => 'text-red-600', 'border' => 'border-red-500', 'badge' => 'bg-gradient-to-r from-red-500 to-red-600', 'shadow' => 'shadow-red-200/50'],
            'slate'   => ['bg' => 'from-slate-50 to-gray-50', 'hover' => 'hover:from-slate-100 hover:to-gray-100', 'icon' => 'text-slate-600', 'border' => 'border-slate-500', 'badge' => 'bg-gradient-to-r from-slate-500 to-slate-600', 'shadow' => 'shadow-slate-200/50'],
          ];
          
          $color = $colors[$item['color']];
          
          if (isset($item['submenu'])) {
            // Handle submenu items
            $isActiveMain = false;
            foreach ($item['submenu'] as $subLabel => $subLink) {
              // Check if current page matches submenu item
              $subFile = basename($subLink);
              if ($subFile === $currentPage && (strpos($currentDir, '/bookings') !== false || strpos($currentDir, '/admin') !== false)) {
                $isActiveMain = true;
                break;
              }
            }
            
            $activeMainClass = $isActiveMain 
              ? "bg-gradient-to-r {$color['bg']} shadow-lg {$color['shadow']} scale-[1.02] border-l-4 {$color['border']} ring-2 ring-{$item['color']}-100"
              : "hover:bg-gradient-to-r {$color['hover']} hover:shadow-lg hover:{$color['shadow']} hover:scale-[1.02] border-l-4 border-transparent hover:border-{$item['color']}-200";
            
            echo '<li>
              <div class="flex flex-col">
                <button onclick="toggleDropdown(this)" class="flex items-center gap-4 px-4 py-4 rounded-2xl '.$activeMainClass.' relative group transition-all duration-300 backdrop-blur-sm">
                  <div class="relative">
                    <div class="p-3 rounded-xl bg-white shadow-md group-hover:shadow-lg transition-all duration-300 ring-1 ring-gray-100">
                      <i data-lucide="'.$item['icon'].'" class="w-5 h-5 '.$color['icon'].' transition-all duration-300 group-hover:scale-110"></i>
                    </div>';
            
            if ($isActiveMain) {
              echo '<div class="absolute -top-1 -right-1 w-3 h-3 bg-gradient-to-r from-green-400 to-emerald-500 rounded-full animate-pulse shadow-lg"></div>';
            }
            
            echo '</div>
                  <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between">
                      <span class="text-gray-800 font-semibold group-hover:text-gray-900 transition-colors truncate">'.$item['label'].'</span>';
            
            if ($item['badge']) {
              echo '<span class="px-2.5 py-1 text-xs font-bold text-white '.$color['badge'].' rounded-full shadow-lg animate-bounce">'.$item['badge'].'</span>';
            }
            
            echo '</div>
                    <div class="text-xs text-gray-500 group-hover:text-gray-600 transition-colors mt-0.5 truncate">'.$item['desc'].'</div>
                  </div>
                  <i data-lucide="chevron-down" class="w-4 h-4 text-gray-500 transition-transform duration-300 '.($isActiveMain ? 'rotate-180' : '').'"></i>
                </button>
                <div class="ml-14 mt-2 space-y-1 overflow-hidden transition-all duration-300 '.($isActiveMain ? 'max-h-40' : 'max-h-0').'">';
            
            foreach ($item['submenu'] as $subLabel => $subLink) {
              $subFile = basename($subLink);
              $isActiveSub = ($subFile === $currentPage && (strpos($currentDir, '/bookings') !== false || strpos($currentDir, '/admin') !== false));
              $subClass = $isActiveSub 
                ? 'bg-gradient-to-r '.$color['bg'].' font-medium text-gray-900' 
                : 'hover:bg-gray-100 text-gray-600';
              
              // Build proper URL for submenu items
              $subUrl = $basePath . $subLink;
              echo '<a href="'.$subUrl.'" class="block px-4 py-2 rounded-lg transition-all duration-200 '.$subClass.'">'.$subLabel.'</a>';
            }
            
            echo '</div></div></li>';
          } else {
            // Handle regular menu items
            $isActive = false;
            
            // Check if current page matches the file
            // Only check if we're not in bookings subdirectory
            $isInBookings = strpos($currentDir, '/bookings') !== false;
            
            if (!$isInBookings) {
              $isActive = ($currentPage === $file);
            }
            
            $activeClass = $isActive 
              ? "bg-gradient-to-r {$color['bg']} shadow-lg {$color['shadow']} scale-[1.02] border-l-4 {$color['border']} ring-2 ring-{$item['color']}-100"
              : "hover:bg-gradient-to-r {$color['hover']} hover:shadow-lg hover:{$color['shadow']} hover:scale-[1.02] border-l-4 border-transparent hover:border-{$item['color']}-200";
            
            // Build proper URL for main menu items
            $menuUrl = $basePath . $file;
            // Clean up URL (remove double slashes)
            $menuUrl = str_replace('//', '/', $menuUrl);
            
            echo '<li>
              <a href="'.$menuUrl.'" class="flex items-center gap-4 px-4 py-4 rounded-2xl '.$activeClass.' relative group transition-all duration-300 backdrop-blur-sm">
                <div class="relative">
                  <div class="p-3 rounded-xl bg-white shadow-md group-hover:shadow-lg transition-all duration-300 ring-1 ring-gray-100">
                    <i data-lucide="'.$item['icon'].'" class="w-5 h-5 '.$color['icon'].' transition-all duration-300 group-hover:scale-110"></i>
                  </div>';
            
            // Enhanced active indicator
            if ($isActive) {
              echo '<div class="absolute -top-1 -right-1 w-3 h-3 bg-gradient-to-r from-green-400 to-emerald-500 rounded-full animate-pulse shadow-lg"></div>';
            }
            
            echo '</div>
                <div class="flex-1 min-w-0">
                  <div class="flex items-center justify-between">
                    <span class="text-gray-800 font-semibold group-hover:text-gray-900 transition-colors truncate">'.$item['label'].'</span>';
            
            // Enhanced badge with animation
            if ($item['badge']) {
              echo '<span class="px-2.5 py-1 text-xs font-bold text-white '.$color['badge'].' rounded-full shadow-lg animate-bounce">'.$item['badge'].'</span>';
            }
            
            echo '</div>
                  <div class="text-xs text-gray-500 group-hover:text-gray-600 transition-colors mt-0.5 truncate">'.$item['desc'].'</div>
                </div>';
            
            // Active pulse indicator
            if ($isActive) {
              echo '<div class="absolute right-4 w-2 h-8 bg-gradient-to-b from-green-400 to-emerald-500 rounded-full animate-pulse shadow-lg"></div>';
            }
            
            echo '</a></li>';
          }
        }
        ?>
      </ul>
      
      <!-- Modern Logout Button -->
      <div class="pt-4 border-t border-gray-200">
        <a id="logoutLink" href="<?php echo $basePath; ?>../auth/logout.php" class="flex items-center justify-center gap-3 px-4 py-4 rounded-2xl bg-gradient-to-r from-red-500 via-rose-500 to-red-600 hover:from-red-600 hover:via-rose-600 hover:to-red-700 text-white shadow-xl hover:shadow-2xl transform hover:scale-105 transition-all duration-300 relative overflow-hidden group">
          <!-- Modern animated background effect -->
          <div class="absolute inset-0 bg-gradient-to-r from-red-400 to-rose-400 opacity-0 group-hover:opacity-20 transition-opacity duration-300"></div>
          <i data-lucide="log-out" class="w-5 h-5 relative z-10 group-hover:rotate-6 transition-transform duration-300"></i>
          <span class="font-bold relative z-10">Logout</span>
        </a>
      </div>
    </nav>
  </aside>

<!-- Main Content Wrapper -->
<div class="flex-1 md:ml-72 overflow-auto relative bg-gray-50 min-w-0 admin-main">
  <!-- Enhanced Mobile Top Bar -->
  <div class="flex items-center justify-between p-4 bg-white/95 backdrop-blur-md shadow-lg md:hidden sticky top-0 z-30 border-b border-gray-100">
    <button onclick="toggleSidebar()" class="text-green-600 hover:text-green-700 focus:outline-none transition-all duration-300 hover:scale-110 p-2 rounded-xl hover:bg-green-50">
      <i data-lucide="menu" class="w-6 h-6"></i>
    </button>
    <div class="flex items-center gap-3">
      <img src="<?php echo $basePath; ?>../assets/logo.png" alt="FEU Roosevelt Marikina" class="h-8 w-8 rounded-full shadow-md">
      <span class="font-bold text-lg bg-gradient-to-r from-green-500 to-yellow-500 bg-clip-text text-transparent">EFMS Portal</span>
    </div>
    <div class="w-10"></div> <!-- Spacer for alignment -->
  </div>

  <!-- Page content goes here - each page should close this div (main content) and the outer wrapper div -->


<!-- SweetAlert2 and Lucide - Load early to ensure icons can be initialized -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://unpkg.com/lucide@latest" onload="window.lucideLoaded = true;"></script>
<script>
  // Wait for Lucide to be fully loaded before initializing
  (function() {
    function initIconsWhenReady() {
      if (typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function') {
        try {
          lucide.createIcons();
          return true;
        } catch (e) {
          console.error('Error initializing Lucide icons:', e);
          return false;
        }
      }
      return false;
    }
    
    // Try immediately if already loaded
    if (window.lucideLoaded && initIconsWhenReady()) {
      return;
    }
    
    // Wait for script to load
    let attempts = 0;
    const maxAttempts = 50; // 5 seconds max
    
    const checkAndInit = () => {
      if (initIconsWhenReady()) {
        return;
      }
      
      if (attempts >= maxAttempts) {
        console.warn('Lucide icons failed to initialize after maximum attempts');
        return;
      }
      
      attempts++;
      setTimeout(checkAndInit, 100);
    };
    
    // Start checking
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', checkAndInit);
    } else {
      checkAndInit();
    }
  })();
</script>

<!-- Modern Custom Styles -->
<style>
   :root {
     --primary-gradient: linear-gradient(135deg, #22c55e 0%, #16a34a 25%, #15803d 50%, #166534 75%, #14532d 100%);
     --secondary-gradient: linear-gradient(135deg, #fde047 0%, #facc15 25%, #eab308 50%, #ca8a04 75%, #a16207 100%);
     --accent-gradient: linear-gradient(135deg, #22c55e 0%, #fde047 100%);
     --card-gradient: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
     --shadow-primary: 0 20px 25px -5px rgba(34, 197, 94, 0.1), 0 10px 10px -5px rgba(34, 197, 94, 0.04);
     --shadow-secondary: 0 20px 25px -5px rgba(253, 224, 71, 0.1), 0 10px 10px -5px rgba(253, 224, 71, 0.04);
     --shadow-card: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
     --shadow-hover: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
   }
  
  .gradient-bg {
    background: var(--primary-gradient);
  }
  
  .gradient-accent {
    background: var(--accent-gradient);
  }
  
  @keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-10px); }
  }
  
  .floating-animation {
    animation: float 6s ease-in-out infinite;
  }
  
  /* Enhanced scrollbar for Webkit browsers */
  .scrollbar-thin::-webkit-scrollbar {
    width: 6px;
  }
  .scrollbar-thin::-webkit-scrollbar-track {
    background: transparent;
    border-radius: 3px;
  }
  .scrollbar-thin::-webkit-scrollbar-thumb {
    background: linear-gradient(to bottom, #e5e7eb, #d1d5db);
    border-radius: 3px;
    transition: all 0.3s ease;
  }
  .scrollbar-thin::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(to bottom, #d1d5db, #9ca3af);
  }
  
  /* Smooth animations */
  * {
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
  }
  
  /* Enhanced backdrop blur support */
  .backdrop-blur-sm {
    backdrop-filter: blur(4px);
    -webkit-backdrop-filter: blur(4px);
  }
  
  .backdrop-blur-md {
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
  }
  
  /* Hover effects for better interactivity */
  nav a:hover {
    transform: translateX(4px) scale(1.02);
  }
  
  nav a.active {
    transform: translateX(6px) scale(1.02);
  }
  
  /* Enhanced ring utilities for better contrast */
  .ring-green-100 { --tw-ring-color: rgb(220 252 231 / 0.8); }
  .ring-emerald-100 { --tw-ring-color: rgb(209 250 229 / 0.8); }
  .ring-amber-100 { --tw-ring-color: rgb(254 243 199 / 0.8); }
  .ring-blue-100 { --tw-ring-color: rgb(219 234 254 / 0.8); }
  .ring-purple-100 { --tw-ring-color: rgb(243 232 255 / 0.8); }
  .ring-teal-100 { --tw-ring-color: rgb(204 251 241 / 0.8); }
  .ring-indigo-100 { --tw-ring-color: rgb(224 231 255 / 0.8); }
  .ring-orange-100 { --tw-ring-color: rgb(255 237 213 / 0.8); }
  .ring-pink-100 { --tw-ring-color: rgb(252 231 243 / 0.8); }
  .ring-red-100 { --tw-ring-color: rgb(254 242 242 / 0.8); }
  .ring-slate-100 { --tw-ring-color: rgb(241 245 249 / 0.8); }

  /* Ensure full page layout */
  html, body {
    width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
    overflow-x: hidden !important;
  }
  
  body {
    display: flex !important;
    flex-wrap: nowrap !important;
    min-height: 100vh !important;
  }
  
  /* Sidebar is position fixed, so doesn't affect flex layout */
  aside#sidebar {
    position: fixed !important;
    left: 0 !important;
    top: 0 !important;
    height: 100vh !important;
    width: 18rem !important;
    z-index: 50 !important;
  }
  
  /* Admin-main takes remaining space after fixed sidebar */
  .admin-main {
    margin-left: 18rem !important;
    width: calc(100% - 18rem) !important;
    flex: 0 0 auto !important;
    overflow-y: auto !important;
    overflow-x: hidden !important;
  }
  
  /* Main content fills admin-main */
  .admin-main > main {
    width: 100% !important;
    max-width: 100% !important;
  }
  
  /* Mobile: hide left margin when sidebar is hidden */
  @media (max-width: 768px) {
    .admin-main {
      margin-left: 0 !important;
      width: 100% !important;
    }
  }

  /* Avoid forcing inner max-width/mx-auto utilities to full width; let pages opt-in
     to full-bleed layouts per-page. This preserves original `.container-*` sizes. */
  @media (max-width: 768px) {
    .admin-main {
      margin-left: 0 !important;
      width: 100% !important;
    }
  }
</style>

<script>
  // Enhanced sidebar toggle with smooth animations
  function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('mobile-menu-overlay');
    
    sidebar.classList.toggle('-translate-x-full');
    overlay.classList.toggle('hidden');
    
    // Add smooth animation classes
    if (!sidebar.classList.contains('-translate-x-full')) {
      sidebar.style.animation = 'slideInLeft 0.3s ease-out';
    }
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

  // Enhanced Lucide icons initialization - ensure it runs after Lucide is loaded
  let iconsInitialized = false;
  function initializeIcons() {
    if (typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function') {
      try {
        // Only initialize if not already done to prevent conflicts
        if (!iconsInitialized) {
          // Initialize all icons
          lucide.createIcons();
          iconsInitialized = true;
        }
        
        // Ensure sidebar icons are visible
        const sidebar = document.getElementById('sidebar');
        if (sidebar) {
          const sidebarIcons = sidebar.querySelectorAll('[data-lucide]');
          sidebarIcons.forEach(icon => {
            // Check if icon needs initialization
            if (icon && !icon.querySelector('svg')) {
              const iconName = icon.getAttribute('data-lucide');
              if (iconName && typeof lucide.createIcons === 'function') {
                lucide.createIcons(icon);
              }
            }
            // Ensure icon and its SVG are visible
            const svg = icon.querySelector('svg');
            if (svg) {
              svg.style.opacity = '1';
              svg.style.visibility = 'visible';
              svg.style.display = '';
            }
            icon.style.opacity = '1';
            icon.style.visibility = 'visible';
            icon.style.display = '';
          });
        }
        
        return true;
      } catch (e) {
        console.error('Error initializing Lucide icons:', e);
        return false;
      }
    }
    return false;
  }
  
  function ensureIconsInitialized() {
    let attempts = 0;
    const maxAttempts = 30; // Try for up to 3 seconds
    
    const tryInit = () => {
      if (initializeIcons()) {
        // Successfully initialized, check for any missed icons after a delay
        setTimeout(() => {
          const sidebar = document.getElementById('sidebar');
          if (sidebar) {
            const missedIcons = sidebar.querySelectorAll('[data-lucide]:not(:has(svg))');
            if (missedIcons.length > 0 && typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function') {
              lucide.createIcons();
              // Ensure all icons are visible
              missedIcons.forEach(icon => {
                const svg = icon.querySelector('svg');
                if (svg) {
                  svg.style.opacity = '1';
                  svg.style.visibility = 'visible';
                }
                icon.style.opacity = '1';
                icon.style.visibility = 'visible';
              });
            }
          }
        }, 300);
        return;
      }
      
      if (attempts >= maxAttempts) {
        console.warn('Lucide icons initialization failed after maximum attempts');
        return;
      }
      
      attempts++;
      setTimeout(tryInit, 100);
    };
    
    tryInit();
  }
  
  // Initialize icons when DOM is ready
  function initIconsOnReady() {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', ensureIconsInitialized);
    } else {
      // DOM is already loaded
      ensureIconsInitialized();
    }
  }
  
  // Start initialization after a short delay to ensure Lucide script is processed
  setTimeout(() => {
    initIconsOnReady();
  }, 50);
  
  // Also listen for DOMContentLoaded as a backup
  document.addEventListener('DOMContentLoaded', () => {
    // Wait a bit for Lucide to be ready
    setTimeout(() => {
      ensureIconsInitialized();
      
      // Ensure icons remain visible (don't animate opacity as it causes them to disappear)
      setTimeout(() => {
        const icons = document.querySelectorAll('#sidebar [data-lucide]');
        icons.forEach(icon => {
          const svg = icon.querySelector('svg');
          if (svg) {
            // Ensure SVG is visible
            svg.style.opacity = '1';
            svg.style.visibility = 'visible';
            svg.style.display = '';
          }
          // Also ensure the icon container is visible
          icon.style.opacity = '1';
          icon.style.visibility = 'visible';
          icon.style.display = '';
        });
      }, 100);
      
      // Auto-open active dropdown on page load
      document.querySelectorAll('.max-h-40').forEach(dropdown => {
        if (dropdown && dropdown.classList.contains('max-h-40')) {
          dropdown.style.maxHeight = dropdown.scrollHeight + 'px';
        }
      });
    }, 200);
  });
  
  // Re-initialize icons after window load (in case of late-loading scripts)
  window.addEventListener('load', () => {
    setTimeout(() => {
      if (typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function') {
        // Only initialize missed icons
        const sidebar = document.getElementById('sidebar');
        if (sidebar) {
          const missedIcons = sidebar.querySelectorAll('[data-lucide]:not(:has(svg))');
          if (missedIcons.length > 0) {
            lucide.createIcons();
            // Ensure all icons are visible
            missedIcons.forEach(icon => {
              const svg = icon.querySelector('svg');
              if (svg) {
                svg.style.opacity = '1';
                svg.style.visibility = 'visible';
              }
              icon.style.opacity = '1';
              icon.style.visibility = 'visible';
            });
          }
        }
      }
    }, 300);
  });
  
  // Final check to ensure all icons are visible
  setTimeout(() => {
    const sidebar = document.getElementById('sidebar');
    if (sidebar) {
      const allIcons = sidebar.querySelectorAll('[data-lucide]');
      allIcons.forEach(icon => {
        const svg = icon.querySelector('svg');
        if (svg) {
          svg.style.opacity = '1';
          svg.style.visibility = 'visible';
          svg.style.display = '';
        }
        icon.style.opacity = '1';
        icon.style.visibility = 'visible';
        icon.style.display = '';
      });
    }
  }, 1000);

  // Enhanced logout confirmation with modern styling
  (function(){
    const logoutLink = document.getElementById('logoutLink');
    if(!logoutLink) return;
    
    logoutLink.addEventListener('click', function(e){
      e.preventDefault();
      const href = this.getAttribute('href');
      
      if (window.Swal) {
        Swal.fire({
          title: '<strong>Logout Confirmation</strong>',
          html: 'Are you sure you want to <span style="color: #ef4444; font-weight: 600;">logout</span>?',
          icon: 'question',
          showCancelButton: true,
          confirmButtonColor: '#ef4444',
          cancelButtonColor: '#6b7280',
          confirmButtonText: '<i class="fas fa-sign-out-alt"></i> Yes, logout',
          cancelButtonText: '<i class="fas fa-times"></i> Cancel',
          reverseButtons: true,
          customClass: {
            popup: 'animate__animated animate__fadeInDown',
            confirmButton: 'font-semibold px-6 py-3',
            cancelButton: 'font-semibold px-6 py-3'
          },
          buttonsStyling: true,
          allowOutsideClick: false,
          backdrop: 'rgba(0,0,0,0.7)'
        }).then((result) => {
          if (result.isConfirmed) {
            // Add loading state
            Swal.fire({
              title: 'Logging out...',
              text: 'Please wait',
              allowOutsideClick: false,
              allowEscapeKey: false,
              showConfirmButton: false,
              didOpen: () => {
                Swal.showLoading();
              }
            });
            
            setTimeout(() => {
              window.location.href = href;
            }, 1000);
          }
        });
      } else {
        if (confirm('Are you sure you want to logout?')) {
          window.location.href = href;
        }
      }
    });
  })();
  
  // Add keyboard navigation support
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      const sidebar = document.getElementById('sidebar');
      const overlay = document.getElementById('mobile-menu-overlay');
      if (!sidebar.classList.contains('-translate-x-full')) {
        toggleSidebar();
      }
    }
  });
  
  // Add CSS animations
  const style = document.createElement('style');
  style.textContent = `
    @keyframes slideInLeft {
      from { transform: translateX(-100%); }
      to { transform: translateX(0); }
    }
    
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }
    
    nav li {
      animation: fadeIn 0.6s ease forwards;
      animation-delay: calc(var(--index, 0) * 0.1s);
    }
  `;
  document.head.appendChild(style);
  
  // Apply staggered animation to nav items
  document.addEventListener('DOMContentLoaded', () => {
    const navItems = document.querySelectorAll('nav li');
    navItems.forEach((item, index) => {
      item.style.setProperty('--index', index);
    });
  });
</script>