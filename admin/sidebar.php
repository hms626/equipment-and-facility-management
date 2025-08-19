<!-- sidebar.php -->
<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<script src="https://unpkg.com/lucide@latest"></script>

<aside class="bg-green-700 text-white w-64 sm:w-64 md:w-64 lg:w-64 flex flex-col h-screen shadow-lg transition-all duration-300">
    <!-- Logo -->
    <div class="flex flex-col items-center justify-center p-5 border-b border-green-600 h-24">
        <img src="../assets/logo.png" alt="FEU Roosevelt Marikina" class="h-16 w-16 rounded-full shadow-md">
    </div>

    <!-- Navigation + Logout wrapped in flex-col justify-between -->
    <div class="flex flex-col flex-1 justify-between">
        <!-- Navigation -->
        <nav class="p-5 flex flex-col gap-2 overflow-y-auto">
            <?php
            $navItems = [
                'dashboard.php' => ['icon' => 'layout-dashboard', 'label' => 'Dashboard'],
                'booking.php'   => ['icon' => 'calendar-days', 'label' => 'Bookings'],
                'facilities.php'=> ['icon' => 'building-2', 'label' => 'Facilities'],
                'equipment.php' => ['icon' => 'wrench', 'label' => 'Equipment'],
                'event.php'     => ['icon' => 'calendar-1', 'label' => 'Events'],
                'users.php'     => ['icon' => 'users', 'label' => 'Users'],
                'reports.php'   => ['icon' => 'newspaper', 'label' => 'Reports'],
                'logs.php'      => ['icon' => 'history', 'label' => 'Logs'],
            ];

            foreach($navItems as $file => $item):
                $active = ($current_page === $file) 
                          ? 'bg-gradient-to-r from-green-800 to-green-900 shadow-lg scale-105' 
                          : 'hover:bg-green-600 hover:scale-105';
            ?>
                <a href="<?= $file ?>" class="flex items-center gap-4 px-4 py-3 rounded-xl transition-all duration-300 <?= $active ?>">
                    <i data-lucide="<?= $item['icon'] ?>" class="w-6 h-6"></i>
                    <span class="font-medium text-md"><?= $item['label'] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- Logout -->
        <div class="p-5 border-t border-green-600">
            <a href="../logout.php" class="flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-red-600 hover:bg-red-500 hover:scale-105 transition-all duration-300">
                <i data-lucide="log-out" class="w-6 h-6"></i>
                <span class="font-medium text-md">Logout</span>
            </a>
        </div>
    </div>
</aside>

<script>
    lucide.createIcons();
</script>
