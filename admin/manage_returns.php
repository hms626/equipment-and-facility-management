<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EFMS | Manage Returns</title>
<link rel="icon" type="image/png" href="../assets/logo.png">
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gray-50 flex min-h-screen">
<?php include 'sidebar.php'; ?>
<main class="flex-1 bg-white">
  <div class="p-5 border-b flex items-center justify-between">
    <h1 class="text-2xl font-bold text-blue-700">Manage Returns</h1>
    <div class="flex items-center gap-2">
      <input id="equipmentSearch" class="border rounded p-2 text-sm" placeholder="Search equipment by name..." />
      <select id="typeFilter" class="border rounded p-2 text-sm">
        <option value="">All Types</option>
        <option value="Basic">Basic</option>
        <option value="Advanced">Advanced</option>
      </select>
      <button id="applySearch" class="px-3 py-2 bg-green-600 text-white rounded">Apply</button>
    </div>
  </div>
  <div class="p-5">
    <div class="mb-4 text-sm text-gray-600">Showing equipment with active borrowed bookings.</div>
    <div id="list" class="grid gap-3"></div>
  </div>
</main>
<script>
async function renderList(items){
  const c = document.getElementById('list');
  c.innerHTML = items.map(it => `
    <div class="bg-white border rounded p-4 grid grid-cols-1 md:grid-cols-12 md:items-center gap-3">
      <div class="md:col-span-6 flex items-center gap-3">
        <img src="uploads/${it.image}" class="w-12 h-12 object-cover rounded" />
        <div>
          <div class="font-semibold">${it.name}</div>
          <div class="text-xs text-gray-500">Type: ${it.type}</div>
        </div>
      </div>
      <div class="md:col-span-4 grid grid-cols-2 md:grid-cols-4 gap-2 text-xs">
        <div class="bg-green-50 text-green-800 px-2 py-1 rounded text-center">Borrowed ${it.active_bookings}</div>
        <div class="bg-red-50 text-red-800 px-2 py-1 rounded text-center">Damaged ${it.damaged_count}</div>
        <div class="bg-orange-50 text-orange-800 px-2 py-1 rounded text-center">Lost ${it.lost_count}</div>
        <div class="bg-gray-50 text-gray-700 px-2 py-1 rounded text-center">Qty ${it.quantity}</div>
      </div>
      <div class="md:col-span-2 text-right">
        <a href="javascript:void(0)" class="px-3 py-2 bg-blue-600 text-white rounded" onclick="openManage(${it.id}, '${it.name.replace(/'/g,"&#39;")}')">Manage</a>
      </div>
    </div>
  `).join('');
}

async function loadList(){
  const q = encodeURIComponent(document.getElementById('equipmentSearch').value||'');
  const type = encodeURIComponent(document.getElementById('typeFilter').value||'');
  const res = await fetch(`list_active_equipment.php?q=${q}&type=${type}`);
  const data = await res.json();
  if(!data.success){ Swal.fire('Error', data.message || 'Failed to load', 'error'); return; }
  renderList(data.items||[]);
}

loadList();
document.getElementById('applySearch').addEventListener('click', loadList);

async function openManage(equipmentId, name){
  // Reuse bookings modal similar to maintenance
  const res = await fetch(`get_active_bookings.php?equipment_id=${equipmentId}`);
  const data = await res.json();
  if(!data.success){ Swal.fire('Error', data.message || 'Failed to load bookings', 'error'); return; }
  const rows = data.bookings || [];
  if(rows.length === 0){ Swal.fire('Info','No active borrowed bookings.','info'); return; }
  const list = rows.map(r => `
    <div class=\"flex items-center justify-between border-b py-2\">
      <div>
        <div class=\"text-sm font-semibold\">Booking #${r.id} • ${r.fname ?? ''} ${r.lname ?? ''}</div>
        <div class=\"text-xs text-gray-500\">${r.username ?? ''} • Qty: ${r.quantity} • From: ${r.from_date}</div>
      </div>
      <div class=\"flex items-center gap-2\">
        <input type=\"number\" id=\"retq_${r.id}\" min=\"1\" max=\"${r.quantity}\" value=\"${r.quantity}\" class=\"w-20 border rounded p-1 text-sm\" />
        <select id=\"rets_${r.id}\" class=\"border rounded p-1 text-sm\">
          <option value=\"Returned\">Returned</option>
          <option value=\"Lost\">Lost</option>
          <option value=\"Damaged\">Damaged</option>
        </select>
        <button class=\"px-2 py-1 text-white bg-green-600 rounded text-sm\" onclick=\"submitReturn(${r.id})\">Apply</button>
      </div>
    </div>`).join('');
  Swal.fire({ title: `Manage Returns — ${name}`, html: `<div class=\"text-left max-h-80 overflow-y-auto\">${list}</div>`, showCancelButton: true, showConfirmButton: false });
}

async function submitReturn(bookingId){
  const qtyEl = document.getElementById(`retq_${bookingId}`);
  const stEl = document.getElementById(`rets_${bookingId}`);
  const qty = Math.max(1, parseInt(qtyEl.value||'1',10));
  const status = stEl.value;
  const body = new URLSearchParams();
  body.append('booking_id', bookingId);
  body.append('return_qty', qty);
  body.append('mark_status', status);
  const res = await fetch('process_return.php', { method:'POST', body });
  const data = await res.json();
  if(data.success){
    Swal.fire('Done', 'Return processed', 'success');
    loadList();
  } else {
    Swal.fire('Error', data.message || 'Failed to process return', 'error');
  }
}
</script>
</body>
</html>



