


<?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
<div class="flex h-screen bg-gray-50">

  <!-- Mobile Menu Overlay -->
  <div id="mobile-menu-overlay" class="fixed inset-0 bg-black bg-opacity-50 hidden z-40 transition-opacity" onclick="toggleSidebar()"></div>

  <!-- Sidebar -->
  <aside id="sidebar" class="fixed inset-y-0 left-0 w-64 bg-white shadow-xl transform -translate-x-full md:translate-x-0 transition-transform z-50 rounded-tr-2xl rounded-br-2xl overflow-hidden">
    
    <!-- Logo -->
    <div class="flex items-center justify-center h-20 border-b bg-green-50">
      <img src="../assets/logo.png" alt="FEU Roosevelt" class="h-12">
      <span class="ml-2 text-xl font-bold text-green-700">FEU Student</span>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 p-5">
      <ul class="space-y-2">
        <?php
        $navItems = [
          'dashboard.php'       => ['icon' => 'home', 'label' => 'Dashboard', 'color' => 'green'],
          'bookings.php'        => ['icon' => 'calendar', 'label' => 'My Bookings', 'color' => 'emerald'],
          'equipment.php'       => ['icon' => 'box', 'label' => 'Equipment', 'color' => 'teal'],
          'facilities.php'      => ['icon' => 'layout', 'label' => 'Facilities', 'color' => 'lime'],
          'settings.php'        => ['icon' => 'user-round-cog', 'label' => 'Settings', 'color' => 'green'],
        ];

        foreach ($navItems as $file => $item) {
          $isActive = ($currentPage === $file);
          $activeClass = $isActive ? "bg-{$item['color']}-100 shadow-md font-semibold" : "hover:bg-{$item['color']}-50 hover:shadow transition";
          echo '<li>
            <a href="'.$file.'" class="flex items-center gap-4 p-3 rounded-lg '.$activeClass.' relative group">
              <i data-lucide="'.$item['icon'].'" class="w-6 h-6 text-'.$item['color'].'-700 group-hover:text-'.$item['color'].'-800 transition"></i>
              <span class="text-gray-700">'.$item['label'].'</span>';
          if ($isActive) {
            echo '<span class="absolute left-0 top-0 bottom-0 w-1 bg-'.$item['color'].'-700 rounded-r-lg"></span>';
          }
          echo '</a></li>';
        }
        ?>
        <li>
            <a id="logoutLink" href="../auth/logout.php" class="flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-red-600 hover:bg-red-500 hover:scale-105 transition-all duration-300">
            <i data-lucide="log-out" class="w-6 h-6"></i>
            <span class="font-medium text-md">Logout</span>
          </a>
        </li>
      </ul>
    </nav>
  </aside>

<!-- SweetAlert2 (for confirmation modal); safe to include multiple times -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://unpkg.com/lucide@latest"></script>

  <!-- Main Content Wrapper -->
  <div class="flex-1 md:ml-64">
    <div class="flex items-center justify-between p-4 bg-white shadow md:hidden">
      <button onclick="toggleSidebar()" class="text-green-700 focus:outline-none">
        <i data-lucide="menu" class="w-6 h-6"></i>
      </button>
    </div>
  </div>
</div>

<script>
  function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('mobile-menu-overlay');
    sidebar.classList.toggle('-translate-x-full');
    overlay.classList.toggle('hidden');
  }

  lucide.createIcons();
  
</script>

<script>
    function toggleDropdown(button) {
        const dropdown = button.nextElementSibling;
        const chevron = button.querySelector('i[data-lucide="chevron-down"]');

        if(dropdown.style.maxHeight && dropdown.style.maxHeight !== '0px'){
            dropdown.style.maxHeight = '0';
            chevron.style.transform = 'rotate(0deg)';
        } else {
            dropdown.style.maxHeight = dropdown.scrollHeight + 'px';
            chevron.style.transform = 'rotate(180deg)';
        }
    }

    // Open active dropdown on page load
    document.querySelectorAll('button').forEach(btn => {
        const dropdown = btn.nextElementSibling;
        if(dropdown && dropdown.classList.contains('max-h-40')){
            dropdown.style.maxHeight = dropdown.scrollHeight + 'px';
        }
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
					title: 'Logout?',
					text: 'Are you sure you want to logout?',
					icon: 'question',
					showCancelButton: true,
					confirmButtonColor: '#dc2626',
					cancelButtonColor: '#6b7280',
					confirmButtonText: 'Yes, logout',
					cancelButtonText: 'Cancel'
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
