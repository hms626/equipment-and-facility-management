<?php
// connect to db
require 'db_connect.php'; // adjust path if needed
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EFMS | FEU Roosevelt Campuses</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
  body { font-family: 'Poppins', sans-serif; scroll-behavior: smooth; }
  .feu-green { background-color: #006747; }
  .feu-gold { background-color: #f5a623; }
  .feu-text-green { color: #006747; }
  .campus-card img { transition: transform 0.4s ease, filter 0.4s ease; }
  .campus-card:hover img { transform: scale(1.05); filter: brightness(0.8); }
  .overlay { 
    background: rgba(0,0,0,0.6);
    opacity: 0; 
    transition: opacity 0.3s ease;
  }
  .campus-card:hover .overlay { opacity: 1; }
  nav a { transition: color 0.3s ease; }
</style>
</head>
<body class="bg-gray-50 text-gray-800">

<!-- Navbar -->
<nav class="feu-green text-white py-4 px-6 shadow-md sticky top-0 z-50">
  <div class="max-w-7xl mx-auto flex justify-between items-center">
    <div class="flex items-center space-x-3">
      <img src="assets/logo.png" alt="FEU Roosevelt" class="h-10 sm:h-12 rounded-full">
      <h1 class="text-lg sm:text-xl font-bold">FEU Roosevelt</h1>
    </div>
    <!-- Desktop Menu -->
    <div class="hidden md:flex space-x-6">
      <a href="#campuses" class="hover:text-yellow-200 transition">Campuses</a>
      <a href="#events" class="hover:text-yellow-200 transition">Events</a>
      <a href="login.php" class="feu-gold text-black font-semibold px-4 py-2 rounded-md hover:bg-yellow-400 transition">Login</a>
    </div>
    <!-- Mobile Menu Button -->
    <button class="md:hidden p-2 rounded-md hover:bg-green-800 transition" id="mobile-menu-btn">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
      </svg>
    </button>
  </div>

  <!-- Mobile Menu -->
  <div id="mobile-menu" class="max-h-0 overflow-hidden transition-all duration-500 md:hidden bg-feu-green rounded-b-md">
    <a href="#campuses" class="block px-6 py-3 hover:bg-green-800 transition">Campuses</a>
    <a href="#events" class="block px-6 py-3 hover:bg-green-800 transition">Events</a>
    <a href="login.php" class="block px-6 py-3 bg-feu-gold text-black font-semibold hover:bg-yellow-400 transition">Login</a>
  </div>
</nav>

<!-- Script for Smooth Mobile Menu -->
<script>
const btn = document.getElementById('mobile-menu-btn');
const menu = document.getElementById('mobile-menu');
btn.addEventListener('click', () => {
  if(menu.style.maxHeight && menu.style.maxHeight !== '0px'){
    menu.style.maxHeight = '0';
  } else {
    menu.style.maxHeight = menu.scrollHeight + "px";
  }
});
</script>


<!-- Campuses -->
<section id="campuses" class="py-16 px-6 bg-white">
  <div class="max-w-7xl mx-auto">
    <h2 class="text-3xl font-bold text-center feu-text-green mb-4">Our Campuses</h2>
    <p class="text-center text-gray-600 max-w-2xl mx-auto mb-12">
      Discover the learning environments across our different FEU Roosevelt campuses.
    </p>
    <div class="grid gap-8 sm:grid-cols-1 md:grid-cols-2 lg:grid-cols-3">
      <!-- Campus Card -->
      <div class="relative campus-card rounded-xl overflow-hidden shadow-lg group">
        <img src="assets/marikina.jpg" alt="Marikina Campus" class="w-full h-64 object-cover">
        <div class="overlay absolute inset-0 flex flex-col items-center justify-center text-center px-4">
          <h3 class="text-xl font-bold text-white mb-3">Marikina</h3>
          <div class="flex flex-wrap gap-3 justify-center">
            <a href="https://feuroosevelt.edu.ph/feu-roosevelt-marikina/" target="_blank" class="bg-feu-green text-white px-4 py-2 rounded-lg hover:bg-green-800 transition">Website</a>
            <a href="https://maps.google.com/?q=FEU+Roosevelt+Marikina" target="_blank" class="bg-feu-gold text-black px-4 py-2 rounded-lg hover:bg-yellow-400 transition">Location</a>
          </div>
        </div>
      </div>
      <div class="relative campus-card rounded-xl overflow-hidden shadow-lg group">
        <img src="assets/rodriguez.jpg" alt="Rodriguez Campus" class="w-full h-64 object-cover">
        <div class="overlay absolute inset-0 flex flex-col items-center justify-center text-center px-4">
          <h3 class="text-xl font-bold text-white mb-3">Rodriguez</h3>
          <div class="flex flex-wrap gap-3 justify-center">
            <a href="https://feuroosevelt.edu.ph/feu-roosevelt-rodriguez/" target="_blank" class="bg-feu-green text-white px-4 py-2 rounded-lg hover:bg-green-800 transition">Website</a>
            <a href="https://maps.google.com/?q=FEU+Roosevelt+Rodriguez" target="_blank" class="bg-feu-gold text-black px-4 py-2 rounded-lg hover:bg-yellow-400 transition">Location</a>
          </div>
        </div>
      </div>
      <div class="relative campus-card rounded-xl overflow-hidden shadow-lg group">
        <img src="assets/cainta.jpg" alt="Cainta Campus" class="w-full h-64 object-cover">
        <div class="overlay absolute inset-0 flex flex-col items-center justify-center text-center px-4">
          <h3 class="text-xl font-bold text-white mb-3">Cainta</h3>
          <div class="flex flex-wrap gap-3 justify-center">
            <a href="https://feuroosevelt.edu.ph/feu-roosevelt-cainta/" target="_blank" class="bg-feu-green text-white px-4 py-2 rounded-lg hover:bg-green-800 transition">Website</a>
            <a href="https://maps.google.com/?q=FEU+Roosevelt+Cainta" target="_blank" class="bg-feu-gold text-black px-4 py-2 rounded-lg hover:bg-yellow-400 transition">Location</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Events -->
<section id="events" class="py-16 px-6 bg-gray-100">
  <div class="max-w-7xl mx-auto">
    <h2 class="text-3xl font-bold text-center feu-text-green mb-4">Upcoming Events</h2>
    <p class="text-center text-gray-600 max-w-2xl mx-auto mb-12">
      Stay updated with campus-wide academic and social events.
    </p>

    <!-- Grid for Events -->
    <div class="grid gap-6 sm:grid-cols-1 md:grid-cols-2 lg:grid-cols-3 justify-items-center">
      <?php
        $sql = "SELECT id, name, description, date, start_time
                FROM event 
                WHERE event_type = 'Non-academic' AND status = 'Upcoming' 
                ORDER BY date ASC 
                LIMIT 10";
        $result = $conn->query($sql);

        if ($result && $result->num_rows > 0):
          while($row = $result->fetch_assoc()):
            $eventDate = (!empty($row['date']) && $row['date'] != "0000-00-00")
                        ? date("M d, Y", strtotime($row['date']))
                        : "Date to be announced";
            $eventTime = !empty($row['start_time']) ? date("h:i A", strtotime($row['start_time'])) : null;
      ?>
        <!-- Event Card -->
        <div class="w-full max-w-sm bg-white rounded-xl shadow p-6 hover:shadow-lg transition">
          <!-- Date Box -->
          <div class="flex items-center mb-4">
            <?php if (!empty($row['date']) && $row['date'] != "0000-00-00"): ?>
              <div class="bg-green-600 text-white rounded-xl px-4 py-2 text-center mr-4">
                <div class="text-2xl font-bold">
                  <?= date("d", strtotime($row['date'])) ?>
                </div>
                <div class="uppercase text-sm">
                  <?= date("M", strtotime($row['date'])) ?>
                </div>
              </div>
            <?php else: ?>
              <div class="bg-gray-400 text-white rounded-xl px-4 py-2 text-center mr-4">
                <div class="text-sm">TBA</div>
              </div>
            <?php endif; ?>

            <!-- Title & Time -->
            <div>
              <h3 class="text-lg font-bold feu-text-green">
                <?= htmlspecialchars($row['name']) ?>
              </h3>
              <p class="text-gray-600 text-sm"><?= $eventDate ?> <?= $eventTime ? " | $eventTime" : "" ?></p>
            </div>
          </div>

          <?php if (!empty($row['description'])): ?>
            <p class="text-gray-500 text-sm">
              <?= htmlspecialchars(substr($row['description'], 0, 120)) ?>...
            </p>
          <?php endif; ?>
        </div>
      <?php
          endwhile;
        else:
      ?>
        <p class="text-center text-gray-500 col-span-3">No upcoming non-academic events.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Footer -->
<footer class="feu-green text-white py-10 px-6 text-center">
  <p>© 2025 FEU Roosevelt | All Rights Reserved</p>
</footer>

</body>
</html>
