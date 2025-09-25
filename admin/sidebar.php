<?php
$current_page = basename($_SERVER['PHP_SELF']);
$current_type = $_GET['type'] ?? null; // for booking type

// Determine the correct path prefix based on current directory
$current_dir = dirname($_SERVER['PHP_SELF']);
$is_in_bookings = strpos($current_dir, '/bookings') !== false;
$path_prefix = $is_in_bookings ? '../' : '';
?>

<script src="https://unpkg.com/lucide@latest"></script>

<aside class="bg-green-700 text-white w-64 flex flex-col h-screen shadow-lg transition-all duration-300">
    <!-- Logo -->
    <div class="flex flex-col items-center justify-center p-5 border-b border-green-600 h-24">
        <img src="<?= $path_prefix ?>../assets/logo.png" alt="FEU Roosevelt Marikina" class="h-16 w-16 rounded-full shadow-md">
    </div>

    <!-- Navigation + Logout wrapped in flex-col justify-between -->
    <div class="flex flex-col flex-1 justify-between">
        <!-- Navigation -->
        <nav class="p-5 flex flex-col gap-2 overflow-y-auto">
            <?php
            $navItems = [
                $path_prefix . 'dashboard.php' => ['icon' => 'layout-dashboard', 'label' => 'Dashboard'],
                'bookings'   => [
                    'icon'  => 'calendar-days',
                    'label' => 'Bookings',
                    'submenu' => [
                        'Walk-in'   => $path_prefix . 'bookings/walk-in_bookings.php',
                        'Equipment' => $path_prefix . 'bookings/equipment_bookings.php',
                        'Facility'  => $path_prefix . 'bookings/facility_bookings.php',
                    ],
                ],
                $path_prefix . 'facilities.php'=> ['icon' => 'building-2', 'label' => 'Facilities'],
                $path_prefix . 'equipment.php' => ['icon' => 'wrench', 'label' => 'Equipment'],

                // ✅ New Maintenance link
                $path_prefix . 'maintenance.php' => ['icon' => 'settings', 'label' => 'Maintenance'],

                $path_prefix . 'event.php'     => ['icon' => 'calendar-1', 'label' => 'Events'],
                $path_prefix . 'users.php'     => ['icon' => 'users', 'label' => 'Users'],
                $path_prefix . 'reports.php'   => ['icon' => 'newspaper', 'label' => 'Reports'],
                $path_prefix . 'logs.php'      => ['icon' => 'history', 'label' => 'Logs'],
            ];

            foreach($navItems as $file => $item):
                // Check if current page matches the file (without path prefix for comparison)
                $file_basename = basename($file);
                $isActiveMain = ($current_page === $file_basename) || (isset($item['submenu']) && in_array($current_page, array_map('basename', array_values($item['submenu']))));
                $activeMainClass = $isActiveMain ? 'bg-gradient-to-r from-green-800 to-green-900 shadow-lg scale-105' : 'hover:bg-green-600 hover:scale-105';
            ?>
                <?php if(isset($item['submenu'])): ?>
                    <div class="flex flex-col">
                        <button class="flex items-center justify-between w-full gap-4 px-4 py-3 rounded-xl transition-all duration-300 <?= $activeMainClass ?>" onclick="toggleDropdown(this)">
                            <div class="flex items-center gap-4">
                                <i data-lucide="<?= $item['icon'] ?>" class="w-6 h-6"></i>
                                <span class="font-medium text-md"><?= $item['label'] ?></span>
                            </div>
                            <i data-lucide="chevron-down" class="w-4 h-4 transition-transform duration-300"></i>
                        </button>
                        <div class="flex flex-col gap-1 ml-4 mt-1 max-h-0 overflow-hidden transition-all duration-300 <?= $isActiveMain ? 'max-h-40' : '' ?>">
                            <?php foreach($item['submenu'] as $subLabel => $subLink): 
                                $isActiveSub = basename($subLink) === $current_page;
                                $subClass = $isActiveSub ? 'bg-green-800 shadow-lg' : 'hover:bg-green-600';
                            ?>
                                <a href="<?= $subLink ?>" class="px-4 py-2 rounded-lg transition-all duration-200 <?= $subClass ?>"><?= $subLabel ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="<?= $file ?>" class="flex items-center gap-4 px-4 py-3 rounded-xl transition-all duration-300 <?= $activeMainClass ?>">
                        <i data-lucide="<?= $item['icon'] ?>" class="w-6 h-6"></i>
                        <span class="font-medium text-md"><?= $item['label'] ?></span>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>

		<!-- Logout -->
		<div class="p-5 border-t border-green-600">
			<a id="logoutLink" href="<?= $path_prefix ?>../auth/logout.php" class="flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-red-600 hover:bg-red-500 hover:scale-105 transition-all duration-300">
				<i data-lucide="log-out" class="w-6 h-6"></i>
				<span class="font-medium text-md">Logout</span>
			</a>
		</div>
    </div>
</aside>

<!-- SweetAlert2 (for confirmation modal); safe to include multiple times -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>


<script>
    lucide.createIcons();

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
