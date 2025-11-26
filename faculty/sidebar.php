<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Sidebar - FEU Roosevelt</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
<div class="flex h-screen bg-gray-50 overflow-hidden">

  <!-- Mobile Overlay -->
  <div id="mobile-menu-overlay" class="fixed inset-0 bg-black bg-opacity-50 hidden z-40 transition-opacity duration-300" onclick="toggleSidebar()"></div>

  <!-- Sidebar -->
  <aside id="sidebar" class="fixed inset-y-0 left-0 w-72 bg-gradient-to-b from-white to-gray-50 shadow-2xl transform -translate-x-full md:translate-x-0 transition-transform duration-300 z-50 flex flex-col overflow-hidden border-r border-gray-200">
    
    <!-- Logo + User Profile with BLUE Gradient Background (Faculty) -->
    <div class="bg-gradient-to-r from-blue-600 via-indigo-600 to-purple-600 p-6 shadow-xl relative overflow-hidden">
      <!-- Decorative background elements -->
      <div class="absolute top-0 right-0 w-32 h-32 bg-white/10 rounded-full -translate-y-16 translate-x-16"></div>
      <div class="absolute bottom-0 left-0 w-24 h-24 bg-indigo-400/20 rounded-full translate-y-12 -translate-x-12"></div>
      
      <div class="flex items-center gap-4 relative z-10">
        <div class="relative">
          <img src="../assets/logo.png" alt="FEU Roosevelt Marikina" class="h-16 w-16 rounded-full shadow-2xl ring-4 ring-white/30 transition-transform hover:scale-105">
          <div class="absolute -bottom-1 -right-1 w-5 h-5 bg-gradient-to-r from-amber-400 to-orange-500 rounded-full border-2 border-white animate-pulse shadow-lg"></div>
        </div>
        <div class="flex-1">
          <?php if(isset($_SESSION['fname'])): ?>
            <div class="text-white font-bold text-xl leading-6 truncate drop-shadow-lg"><?= htmlspecialchars($_SESSION['fname']) ?></div>
            <div class="text-indigo-100 text-sm capitalize truncate flex items-center gap-2 mt-1">
              <div class="flex items-center gap-1">
                <span class="w-2 h-2 bg-amber-400 rounded-full animate-pulse"></span>
                <span class="font-medium"><?= htmlspecialchars($_SESSION['role'] ?? 'Faculty') ?></span>
              </div>
            </div>
          <?php else: ?>
            <div class="text-white font-bold text-xl drop-shadow-lg">EFMS Portal</div>
            <div class="text-indigo-100 text-sm flex items-center gap-2 mt-1">
              <div class="flex items-center gap-1">
                <span class="w-2 h-2 bg-amber-400 rounded-full animate-pulse"></span>
                <span class="font-medium">Faculty Account</span>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Enhanced Navigation with Faculty color scheme -->
    <nav class="flex-1 overflow-y-auto p-6 space-y-3 scrollbar-thin scrollbar-thumb-gray-300 scrollbar-track-transparent flex flex-col bg-gradient-to-b from-white to-gray-50">
      <ul class="space-y-3 flex-1">
        <?php
        $navItems = [
          'dashboard.php'         => ['icon' => 'home', 'label' => 'Dashboard', 'color' => 'blue', 'badge' => null, 'desc' => 'Overview & Analytics'],
          'bookings.php'          => ['icon' => 'calendar-days', 'label' => 'My Bookings', 'color' => 'indigo', 'badge' => null, 'desc' => 'Manage Reservations'],
          'my_tickets.php'        => ['icon' => 'alert-triangle', 'label' => 'Incidents and Restrictions', 'color' => 'rose', 'badge' => null, 'desc' => 'View incidents & restrictions'],
          'approval_requests.php' => ['icon' => 'check-circle-2', 'label' => 'Approval Requests', 'color' => 'amber', 'badge' => null, 'desc' => 'Pending Approvals'],
          'equipment.php'         => ['icon' => 'package', 'label' => 'Equipment', 'color' => 'purple', 'badge' => null, 'desc' => 'Inventory Management'],
          'facilities.php'        => ['icon' => 'building', 'label' => 'Facilities', 'color' => 'orange', 'badge' => null, 'desc' => 'Room & Space Management'],
          'settings.php'          => ['icon' => 'settings', 'label' => 'Settings', 'color' => 'slate', 'badge' => null, 'desc' => 'Account Preferences'],
        ];

        foreach ($navItems as $file => $item) {
          $isActive = ($currentPage === $file);
          
          // Faculty color scheme - Blue/Indigo primary with warm accents
          $colors = [
            'blue'    => ['bg' => 'from-blue-50 to-indigo-50', 'hover' => 'hover:from-blue-100 hover:to-indigo-100', 'icon' => 'text-blue-600', 'border' => 'border-blue-500', 'badge' => 'bg-gradient-to-r from-blue-500 to-indigo-500', 'shadow' => 'shadow-blue-200/50'],
            'indigo'  => ['bg' => 'from-indigo-50 to-purple-50', 'hover' => 'hover:from-indigo-100 hover:to-purple-100', 'icon' => 'text-indigo-600', 'border' => 'border-indigo-500', 'badge' => 'bg-gradient-to-r from-indigo-500 to-purple-500', 'shadow' => 'shadow-indigo-200/50'],
            'amber'   => ['bg' => 'from-amber-50 to-orange-50', 'hover' => 'hover:from-amber-100 hover:to-orange-100', 'icon' => 'text-amber-600', 'border' => 'border-amber-500', 'badge' => 'bg-gradient-to-r from-amber-500 to-orange-500', 'shadow' => 'shadow-amber-200/50'],
            'purple'  => ['bg' => 'from-purple-50 to-pink-50', 'hover' => 'hover:from-purple-100 hover:to-pink-100', 'icon' => 'text-purple-600', 'border' => 'border-purple-500', 'badge' => 'bg-gradient-to-r from-purple-500 to-pink-500', 'shadow' => 'shadow-purple-200/50'],
            'orange'  => ['bg' => 'from-orange-50 to-red-50', 'hover' => 'hover:from-orange-100 hover:to-red-100', 'icon' => 'text-orange-600', 'border' => 'border-orange-500', 'badge' => 'bg-gradient-to-r from-orange-500 to-red-500', 'shadow' => 'shadow-orange-200/50'],
            'rose'    => ['bg' => 'from-rose-50 to-pink-50', 'hover' => 'hover:from-rose-100 hover:to-pink-100', 'icon' => 'text-rose-600', 'border' => 'border-rose-500', 'badge' => 'bg-gradient-to-r from-rose-500 to-pink-500', 'shadow' => 'shadow-rose-200/50'],
            'slate'   => ['bg' => 'from-slate-50 to-gray-50', 'hover' => 'hover:from-slate-100 hover:to-gray-100', 'icon' => 'text-slate-600', 'border' => 'border-slate-500', 'badge' => 'bg-gradient-to-r from-slate-500 to-gray-500', 'shadow' => 'shadow-slate-200/50'],
          ];
          
          // Get color with fallback to 'slate' if color doesn't exist
          $itemColor = $item['color'] ?? 'slate';
          $color = $colors[$itemColor] ?? $colors['slate'];
          
          $activeClass = $isActive 
              ? "bg-gradient-to-r {$color['bg']} shadow-lg {$color['shadow']} scale-[1.02] border-l-4 {$color['border']} ring-2 ring-{$itemColor}-100"
              : "hover:bg-gradient-to-r {$color['hover']} hover:shadow-lg hover:{$color['shadow']} hover:scale-[1.02] border-l-4 border-transparent hover:border-{$itemColor}-200";
          
          echo '<li>
            <a href="'.$file.'" class="flex items-center gap-4 px-4 py-4 rounded-2xl '.$activeClass.' relative group transition-all duration-300 backdrop-blur-sm">
              <div class="relative">
                <div class="p-3 rounded-xl bg-white shadow-md group-hover:shadow-lg transition-all duration-300 ring-1 ring-gray-100">
                  <i data-lucide="'.$item['icon'].'" class="w-5 h-5 '.$color['icon'].' transition-all duration-300 group-hover:scale-110"></i>
                </div>';
                
          // Active indicator - Blue/Indigo for faculty
          if ($isActive) {
            echo '<div class="absolute -top-1 -right-1 w-3 h-3 bg-gradient-to-r from-blue-400 to-indigo-500 rounded-full animate-pulse shadow-lg"></div>';
          }
          
          echo '</div>
              <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between">
                  <span class="text-gray-800 font-semibold group-hover:text-gray-900 transition-colors truncate">'.$item['label'].'</span>';
          
          // Enhanced badge with animation - using warm accent
          if ($item['badge']) {
            echo '<span class="px-2.5 py-1 text-xs font-bold text-white bg-gradient-to-r from-amber-500 to-orange-500 rounded-full shadow-lg animate-bounce">'.$item['badge'].'</span>';
          }
          
          echo '</div>
                <div class="text-xs text-gray-500 group-hover:text-gray-600 transition-colors mt-0.5 truncate">'.$item['desc'].'</div>
              </div>';
          
          // Active pulse indicator - Blue for faculty
          if ($isActive) {
            echo '<div class="absolute right-4 w-2 h-8 bg-gradient-to-b from-blue-400 to-indigo-500 rounded-full animate-pulse shadow-lg"></div>';
          }
          
          echo '</a></li>';
        }
        ?>
      </ul>
      
      <!-- Enhanced Logout Button with warm accent -->
      <div class="pt-4 border-t border-gray-200">
        <a id="logoutLink" href="../auth/logout.php" class="flex items-center justify-center gap-3 px-4 py-4 rounded-2xl bg-gradient-to-r from-orange-500 via-red-500 to-rose-500 hover:from-orange-600 hover:via-red-600 hover:to-rose-600 text-white shadow-xl hover:shadow-2xl transform hover:scale-105 transition-all duration-300 relative overflow-hidden group">
          <!-- Animated background effect -->
          <div class="absolute inset-0 bg-gradient-to-r from-orange-400 to-rose-400 opacity-0 group-hover:opacity-20 transition-opacity duration-300"></div>
          <i data-lucide="log-out" class="w-5 h-5 relative z-10 group-hover:rotate-6 transition-transform duration-300"></i>
          <span class="font-bold relative z-10">Logout</span>
        </a>
      </div>
    </nav>
  </aside>

  <!-- Main Content -->
  <div class="flex-1 md:ml-72 overflow-auto relative bg-gray-50">
    <!-- Enhanced Mobile Top Bar with Blue accents -->
    <div class="flex items-center justify-between p-4 bg-white/95 backdrop-blur-md shadow-lg md:hidden sticky top-0 z-30 border-b border-gray-100">
      <button onclick="toggleSidebar()" class="text-blue-600 hover:text-indigo-700 focus:outline-none transition-all duration-300 hover:scale-110 p-2 rounded-xl hover:bg-blue-50">
        <i data-lucide="menu" class="w-6 h-6"></i>
      </button>
      <div class="flex items-center gap-3">
        <img src="../assets/logo.png" alt="Logo" class="h-8 w-8 rounded-full shadow-md">
        <span class="font-bold text-lg bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">Faculty Portal</span>
      </div>
      <div class="w-10"></div> <!-- Spacer for alignment -->
    </div>
  </div>
</div>

<!-- Enhanced Custom Styles -->
<style>
  /* Enhanced scrollbar for Webkit browsers */
  .scrollbar-thin::-webkit-scrollbar {
    width: 6px;
  }
  .scrollbar-thin::-webkit-scrollbar-track {
    background: transparent;
    border-radius: 3px;
  }
  .scrollbar-thin::-webkit-scrollbar-thumb {
    background: linear-gradient(to bottom, #3b82f6, #6366f1);
    border-radius: 3px;
    transition: all 0.3s ease;
  }
  .scrollbar-thin::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(to bottom, #2563eb, #4f46e5);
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
  
  /* Enhanced ring utilities with blue/indigo tones */
  .ring-blue-100 { --tw-ring-color: rgb(219 234 254 / 0.8); }
  .ring-indigo-100 { --tw-ring-color: rgb(224 231 255 / 0.8); }
  .ring-amber-100 { --tw-ring-color: rgb(254 243 199 / 0.8); }
  .ring-purple-100 { --tw-ring-color: rgb(243 232 255 / 0.8); }
  .ring-orange-100 { --tw-ring-color: rgb(255 237 213 / 0.8); }
  .ring-slate-100 { --tw-ring-color: rgb(241 245 249 / 0.8); }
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

  // Enhanced Lucide icons initialization
  document.addEventListener('DOMContentLoaded', () => {
    lucide.createIcons();
    
    // Add smooth loading animation for icons
    const icons = document.querySelectorAll('[data-lucide]');
    icons.forEach((icon, index) => {
      setTimeout(() => {
        icon.style.opacity = '1';
        icon.style.transform = 'scale(1)';
      }, index * 50);
      icon.style.opacity = '0';
      icon.style.transform = 'scale(0.8)';
      icon.style.transition = 'all 0.3s ease';
    });
  });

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
          html: 'Are you sure you want to <span style="color: #f97316; font-weight: 600;">logout</span>?',
          icon: 'question',
          showCancelButton: true,
          confirmButtonColor: '#f97316',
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

</body>
</html>