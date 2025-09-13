<?php
require_once __DIR__ . '/../includes/db_connect.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>EFMS | FEU Roosevelt</title>
<link rel="icon" type="image/png" href="assets/logo.png">

<!-- Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

<style>
body { font-family: 'Poppins', sans-serif; background: #f2f4f7; scroll-behavior: smooth; }
.feu-green { background-color: #006747; }
.feu-gold { background-color: #f5a623; }
.feu-text-green { color: #006747; }

.navbar-brand img { height: 45px; transition: transform 0.3s; }
.navbar-brand img:hover { transform: rotate(5deg); }

.campus-card {
  border-radius: 1rem; 
  overflow: hidden; 
  position: relative; 
  cursor: pointer;
  transition: transform 0.4s, box-shadow 0.4s;
  background: rgba(255,255,255,0.05);
  backdrop-filter: blur(8px);
}
.campus-card:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0,0,0,0.2); }
.campus-card img { width: 100%; height: 220px; object-fit: cover; transition: transform 0.5s; }
.campus-card:hover img { transform: scale(1.1); filter: brightness(0.8); }

.campus-overlay {
  position: absolute; inset:0; display:flex; flex-direction:column; justify-content:center; align-items:center;
  text-align:center; color:#fff; opacity:0; transition: opacity 0.3s;
}
.campus-card:hover .campus-overlay { opacity:1; }

.event-card {
  border-radius: 1rem; 
  overflow: hidden; 
  background: #fff; 
  box-shadow: 0 10px 25px rgba(0,0,0,0.1); 
  transition: transform 0.3s, box-shadow 0.3s;
}
.event-card:hover { transform: translateY(-8px); box-shadow: 0 20px 40px rgba(0,0,0,0.15); }
.event-date { font-weight:700; color:#fff; background:#006747; border-radius:0.5rem; padding:0.5rem 0.75rem; display:inline-block; }

h2.section-title { font-weight:700; font-size:2.5rem; margin-bottom:1rem; }
p.section-subtitle { color:#6c757d; font-size:1.1rem; margin-bottom:2rem; }

footer { background:#006747; color:#fff; text-align:center; padding:2rem 1rem; }
</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark feu-green sticky-top shadow-sm">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center" href="#">
      <img src="assets/logo.png" class="me-2">
      <span>FEU Roosevelt</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarContent">
      <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
        <li class="nav-item"><a class="nav-link fw-semibold" href="#campuses">Campuses</a></li>
        <li class="nav-item"><a class="nav-link fw-semibold" href="#events">Events</a></li>
        <li class="nav-item"><a class="btn feu-gold text-dark fw-bold ms-lg-3" href="login.php">Login</a></li>
      </ul>
    </div>
  </div>
</nav>

<!-- Campuses -->
<section id="campuses" class="py-5">
  <div class="container">
    <h2 class="text-center section-title feu-text-green">Our Campuses</h2>
    <p class="text-center section-subtitle">Explore our vibrant campuses and academic facilities.</p>
    <div class="row g-4">
      <?php
      $campuses = [
        ['img'=>'assets/marikina.jpg','name'=>'Marikina','web'=>'https://feuroosevelt.edu.ph/feu-roosevelt-marikina/','loc'=>'https://maps.google.com/?q=FEU+Roosevelt+Marikina'],
        ['img'=>'assets/rodriguez.jpg','name'=>'Rodriguez','web'=>'https://feuroosevelt.edu.ph/feu-roosevelt-rodriguez/','loc'=>'https://maps.google.com/?q=FEU+Roosevelt+Rodriguez'],
        ['img'=>'assets/cainta.jpg','name'=>'Cainta','web'=>'https://feuroosevelt.edu.ph/feu-roosevelt-cainta/','loc'=>'https://maps.google.com/?q=FEU+Roosevelt+Cainta']
      ];
      foreach($campuses as $c):
      ?>
      <div class="col-md-6 col-lg-4">
        <div class="campus-card">
          <img src="<?= $c['img'] ?>" alt="<?= $c['name'] ?>">
          <div class="campus-overlay">
            <h3 class="fw-bold mb-2"><?= $c['name'] ?></h3>
            <div class="d-flex gap-2">
              <a href="<?= $c['web'] ?>" target="_blank" class="btn btn-success btn-sm">Website</a>
              <a href="<?= $c['loc'] ?>" target="_blank" class="btn btn-warning btn-sm text-dark">Location</a>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Events -->
<section id="events" class="py-5">
  <div class="container">
    <h2 class="text-center section-title feu-text-green">Upcoming Events</h2>
    <p class="text-center section-subtitle">Don’t miss our latest campus events.</p>
    <div class="row g-4">
      <?php
      $sql = "SELECT id, name, description, date, start_time
              FROM event 
              WHERE event_type = 'Non-academic' AND status = 'Upcoming' 
              ORDER BY date ASC 
              LIMIT 10";
      $result = $conn->query($sql);

      if ($result && $result->num_rows > 0):
        while($row = $result->fetch_assoc()):
          $eventDate = (!empty($row['date']) && $row['date'] != "0000-00-00") ? date("M d, Y", strtotime($row['date'])) : "TBA";
          $eventDay = (!empty($row['date']) && $row['date'] != "0000-00-00") ? date("d", strtotime($row['date'])) : "TBA";
          $eventMonth = (!empty($row['date']) && $row['date'] != "0000-00-00") ? date("M", strtotime($row['date'])) : "";
          $eventTime = !empty($row['start_time']) ? date("h:i A", strtotime($row['start_time'])) : "";
      ?>
      <div class="col-md-6 col-lg-4">
        <div class="event-card p-3 h-100">
          <div class="d-flex align-items-center mb-3">
            <div class="event-date text-center me-3">
              <div><?= $eventDay ?></div>
              <small><?= $eventMonth ?></small>
            </div>
            <div>
              <h5 class="fw-bold mb-0"><?= htmlspecialchars($row['name']) ?></h5>
              <small class="text-muted"><?= $eventDate ?> <?= $eventTime ? "| $eventTime" : "" ?></small>
            </div>
          </div>
          <p class="text-truncate"><?= htmlspecialchars($row['description']) ?></p>
        </div>
      </div>
      <?php endwhile; else: ?>
        <p class="text-center text-muted">No upcoming non-academic events.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Footer -->
<footer>
  <p class="mb-0">© 2025 FEU Roosevelt | All Rights Reserved</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
