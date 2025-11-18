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
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style> body { font-family: 'Poppins', sans-serif; } </style>
</head>
<body class="bg-gray-50 flex min-h-screen">
<?php include 'sidebar.php'; ?>
<main class="flex-1 bg-gray-100 min-h-screen">
  <div class="p-5 bg-white border-b border-gray-200">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-green-700">Manage Returns</h1>
        <p class="text-gray-600 text-sm mt-1">Showing equipment with active borrowed bookings. Use Overdue to review late returns.</p>
      </div>
      <div class="flex items-center gap-2">
        <input id="equipmentSearch" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="Search equipment by name..." />
        <div class="flex items-center gap-2">
          <button id="typeFilterAll" class="px-4 py-2 rounded-lg bg-green-700 text-white text-sm font-semibold transition hover:bg-green-800">All Types</button>
          <button id="typeFilterBasic" class="px-4 py-2 rounded-lg bg-gray-200 text-gray-700 text-sm font-semibold transition hover:bg-gray-300">Basic</button>
          <button id="typeFilterAdvanced" class="px-4 py-2 rounded-lg bg-gray-200 text-gray-700 text-sm font-semibold transition hover:bg-gray-300">Advanced</button>
        </div>
      </div>
    </div>
    <div class="mt-3 flex items-center gap-2">
      <button id="tabAll" class="px-4 py-2 rounded-lg bg-green-700 text-white text-sm font-semibold transition hover:bg-green-800">All</button>
      <button id="tabOverdue" class="px-4 py-2 rounded-lg bg-gray-200 text-gray-700 text-sm font-semibold transition hover:bg-gray-300">Overdue</button>
      <span class="text-gray-500 text-sm" title="Overdue means approved & borrowed beyond due date, not yet returned.">?</span>
    </div>
  </div>
  <div class="p-5 bg-gray-100">
    <div id="list"></div>
  </div>
</main>
<script>
let sortBy = 'name';
let sortDir = 'asc';

function sortItems(items){
  const dir = sortDir === 'asc' ? 1 : -1;
  return items.slice().sort((a,b)=>{
    const va = (a[sortBy] ?? '').toString().toLowerCase();
    const vb = (b[sortBy] ?? '').toString().toLowerCase();
    if (!isNaN(va) && !isNaN(vb)) return (Number(va) - Number(vb)) * dir;
    if (va < vb) return -1 * dir; if (va > vb) return 1 * dir; return 0;
  });
}

async function renderList(items){
  const c = document.getElementById('list');
  const sItems = sortItems(items);
  const headerCell = (key, label) => `
    <th class="px-4 py-3 text-left text-sm font-semibold text-white cursor-pointer select-none hover:text-green-200" data-key="${key}">
      ${label}
      ${sortBy===key ? (sortDir==='asc'?'\u25B2':'\u25BC') : ''}
    </th>`;
  
  if (sItems.length === 0) {
    c.innerHTML = `
      <div class="overflow-x-auto bg-white rounded-2xl shadow-lg h-[650px] flex items-center justify-center">
        <div class="text-center text-gray-500">
          <p class="text-lg font-semibold">No equipment found</p>
          <p class="text-sm mt-2">${currentTab === 'overdue' ? 'No overdue items at this time.' : 'No active borrowed bookings.'}</p>
        </div>
      </div>`;
    return;
  }
  
  c.innerHTML = `
    <div class="overflow-x-auto bg-white rounded-2xl shadow-lg h-[650px]">
      <table class="min-w-full border-collapse" title="Click column headers to sort">
        <thead class="bg-green-700">
          <tr>
            ${headerCell('name','Equipment')}
            ${headerCell('type','Type')}
            ${headerCell('active_bookings','Borrowed')}
            <th class="px-4 py-3 text-left text-sm font-semibold text-white">Overdue</th>
            ${headerCell('damaged_count','Damaged')}
            ${headerCell('lost_count','Lost')}
            ${headerCell('quantity','Qty')}
            <th class="px-4 py-3 text-left text-sm font-semibold text-white">Actions</th>
          </tr>
        </thead>
        <tbody>
          ${sItems.map(it => `
            <tr class="border-t hover:bg-gray-50">
              <td class="px-4 py-3">
                <div class="flex items-center gap-3">
                  <img src="uploads/${it.image}" class="w-10 h-10 object-cover rounded" />
                  <div class="text-gray-800 font-medium">${it.name}</div>
                </div>
              </td>
              <td class="px-4 py-3 text-sm text-gray-600">${it.type}</td>
              <td class="px-4 py-3"><span class="px-2 py-1 rounded-full text-xs font-semibold" style="background:#E9F7EF;color:#28A745" title="Total borrowed items">Borrowed: ${it.active_bookings}</span></td>
              <td class="px-4 py-3"><span class="px-2 py-1 rounded-full text-xs font-semibold ${it.overdue_count>0? 'bg-red-100 text-red-700':'bg-green-100 text-green-700'}" title="Overdue borrowed items">${it.overdue_count>0? ('Overdue: '+it.overdue_count) : 'None'}</span></td>
              <td class="px-4 py-3"><span class="px-2 py-1 rounded-full text-xs font-semibold" style="background:#FDECEA;color:#DC3545" title="Total damaged items">Damaged: ${it.damaged_count}</span></td>
              <td class="px-4 py-3"><span class="px-2 py-1 rounded-full text-xs font-semibold" style="background:#FFF8E1;color:#856404" title="Total lost items">Lost: ${it.lost_count}</span></td>
              <td class="px-4 py-3"><span class="px-2 py-1 rounded-full text-xs font-semibold" style="background:#F8F9FA;color:#343A40" title="Inventory quantity">Qty: ${it.quantity}</span></td>
              <td class="px-4 py-3">
                <button class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700 transition-colors" title="Manage returns" data-manage-id="${it.id}" data-manage-name="${it.name}">Manage</button>
              </td>
            </tr>
          `).join('')}
        </tbody>
      </table>
    </div>`;

  // wire sorting
  c.querySelectorAll('th[data-key]').forEach(th=>{
    th.addEventListener('click', ()=>{
      const key = th.getAttribute('data-key');
      if (sortBy === key) { sortDir = sortDir === 'asc' ? 'desc' : 'asc'; } else { sortBy = key; sortDir = 'asc'; }
      renderList(items);
    });
  });

  // wire manage buttons (avoid inline string issues)
  c.querySelectorAll('[data-manage-id]').forEach(btn=>{
    btn.addEventListener('click', ()=>{
      const id = btn.getAttribute('data-manage-id');
      const nm = btn.getAttribute('data-manage-name');
      openManage(id, nm);
    });
  });
}

let currentTab = 'all';
let currentType = '';

function updateTabButtons(){
  const tabAll = document.getElementById('tabAll');
  const tabOverdue = document.getElementById('tabOverdue');
  if(tabAll && tabOverdue){
    if(currentTab === 'all'){
      tabAll.className = 'px-4 py-2 rounded-lg bg-green-700 text-white text-sm font-semibold transition hover:bg-green-800';
      tabOverdue.className = 'px-4 py-2 rounded-lg bg-gray-200 text-gray-700 text-sm font-semibold transition hover:bg-gray-300';
    } else {
      tabAll.className = 'px-4 py-2 rounded-lg bg-gray-200 text-gray-700 text-sm font-semibold transition hover:bg-gray-300';
      tabOverdue.className = 'px-4 py-2 rounded-lg bg-green-700 text-white text-sm font-semibold transition hover:bg-green-800';
    }
  }
}

function updateTypeButtons(){
  const btnAll = document.getElementById('typeFilterAll');
  const btnBasic = document.getElementById('typeFilterBasic');
  const btnAdvanced = document.getElementById('typeFilterAdvanced');
  if(btnAll && btnBasic && btnAdvanced){
    if(currentType === ''){
      btnAll.className = 'px-4 py-2 rounded-lg bg-green-700 text-white text-sm font-semibold transition hover:bg-green-800';
      btnBasic.className = 'px-4 py-2 rounded-lg bg-gray-200 text-gray-700 text-sm font-semibold transition hover:bg-gray-300';
      btnAdvanced.className = 'px-4 py-2 rounded-lg bg-gray-200 text-gray-700 text-sm font-semibold transition hover:bg-gray-300';
    } else if(currentType === 'Basic'){
      btnAll.className = 'px-4 py-2 rounded-lg bg-gray-200 text-gray-700 text-sm font-semibold transition hover:bg-gray-300';
      btnBasic.className = 'px-4 py-2 rounded-lg bg-green-700 text-white text-sm font-semibold transition hover:bg-green-800';
      btnAdvanced.className = 'px-4 py-2 rounded-lg bg-gray-200 text-gray-700 text-sm font-semibold transition hover:bg-gray-300';
    } else if(currentType === 'Advanced'){
      btnAll.className = 'px-4 py-2 rounded-lg bg-gray-200 text-gray-700 text-sm font-semibold transition hover:bg-gray-300';
      btnBasic.className = 'px-4 py-2 rounded-lg bg-gray-200 text-gray-700 text-sm font-semibold transition hover:bg-gray-300';
      btnAdvanced.className = 'px-4 py-2 rounded-lg bg-green-700 text-white text-sm font-semibold transition hover:bg-green-800';
    }
  }
}

async function loadList(){
  const q = encodeURIComponent(document.getElementById('equipmentSearch').value||'');
  const type = encodeURIComponent(currentType);
  const res = await fetch(`list_active_equipment.php?q=${q}&type=${type}&tab=${currentTab}`);
  const data = await res.json();
  if(!data.success){ Swal.fire('Error', data.message || 'Failed to load', 'error'); return; }
  renderList(data.items||[]);
}

loadList();
document.getElementById('equipmentSearch').addEventListener('input', loadList);
document.getElementById('typeFilterAll').addEventListener('click', ()=>{ currentType=''; updateTypeButtons(); loadList(); });
document.getElementById('typeFilterBasic').addEventListener('click', ()=>{ currentType='Basic'; updateTypeButtons(); loadList(); });
document.getElementById('typeFilterAdvanced').addEventListener('click', ()=>{ currentType='Advanced'; updateTypeButtons(); loadList(); });
document.getElementById('tabAll').addEventListener('click', ()=>{ currentTab='all'; updateTabButtons(); loadList(); });
document.getElementById('tabOverdue').addEventListener('click', ()=>{ currentTab='overdue'; updateTabButtons(); loadList(); });
updateTabButtons();
updateTypeButtons();

async function openManage(equipmentId, name){
  // Validate equipment ID
  const id = parseInt(equipmentId, 10);
  if(!id || id <= 0){
    Swal.fire('Error', 'Invalid equipment ID', 'error');
    return;
  }
  // Reuse bookings modal similar to maintenance
  const res = await fetch(`get_active_bookings.php?equipment_id=${id}`);
  const data = await res.json();
  if(!data.success){ Swal.fire('Error', data.message || 'Failed to load bookings', 'error'); return; }
  const rows = data.bookings || [];
  if(rows.length === 0){ Swal.fire('Info','No active borrowed bookings.','info'); return; }
  const list = rows.map(r => `
    <div class=\"flex items-center justify-between border-b py-3\">\n      <div class=\"min-w-0\">\n        <label class=\"flex items-center gap-2\">\n          <input type=\"checkbox\" class=\"ret-check\" data-id=\"${r.id}\" data-source=\"${r.booking_source ?? 'regular'}\" />\n          <div>\n            <div class=\"text-sm font-semibold text-gray-800 truncate\">Booking #${r.id} • ${r.fname ?? ''} ${r.lname ?? ''} ${r.booking_source === 'walkin' ? '<span class="px-1.5 py-0.5 rounded text-[10px] bg-blue-100 text-blue-700">Walk-in</span>' : ''}</div>\n            <div class=\"mt-1 flex items-center gap-2 text-[11px]\">\n              <span class=\"px-2 py-0.5 rounded-full\" style=\"background:#E9F7EF;color:#28A745\" title=\"Quantity in this booking\">Qty: ${r.quantity}</span>\n              <span class=\"px-2 py-0.5 rounded-full\" style=\"background:#E3F2FD;color:#0D47A1\" title=\"Borrowed from date\">From: ${r.from_date}</span>\n              <span class=\"text-gray-500 truncate\" title=\"Username\">${r.username ?? ''}</span>\n            </div>\n          </div>\n        </label>\n      </div>\n      <div class=\"flex items-center gap-2\">\n        <input type=\"number\" id=\"retq_${r.id}\" min=\"1\" max=\"${r.quantity}\" value=\"${r.quantity}\" class=\"w-20 border rounded-lg p-1 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500\" title=\"Quantity to apply\" data-source=\"${r.booking_source ?? 'regular'}\" />\n        <select id=\"rets_${r.id}\" class=\"border rounded-lg p-1 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500\" title=\"Mark booking as\">\n          <option value=\"Returned\">Returned</option>\n          <option value=\"Lost\">Lost</option>\n          <option value=\"Damaged\">Damaged</option>\n        </select>\n        <button class="px-3 py-1 text-white rounded-lg transition hover:opacity-90" style="background:#28A745" onclick="submitReturn(${r.id}, '${r.booking_source ?? 'regular'}')" title="Apply to this booking">Apply</button>\n      </div>\n    </div>`).join('');
  const toolbar = `\n    <div class=\"flex items-center justify-between mb-2\">\n      <label class=\"flex items-center gap-2 text-sm\"><input id=\"ret-select-all\" type=\"checkbox\" /> Select All</label>\n      <div class=\"flex items-center gap-2\">\n        <button id=\"ret-apply-selected\" class=\"px-3 py-1 text-white rounded-lg\" style=\"background:#007BFF\">Apply Selected</button>\n      </div>\n    </div>`;
  Swal.fire({ title: `Manage Returns — ${name}`, html: toolbar + `<div class=\"text-left max-h-80 overflow-y-auto\">${list}</div>`, showCancelButton: true, cancelButtonText: 'Cancel', showConfirmButton: false, width: 700, customClass: { popup: 'rounded-xl' } });
  setTimeout(()=>{ // bind toolbar actions after render
    const toggleAll = document.getElementById('ret-select-all');
    if (toggleAll) {
      toggleAll.addEventListener('change', (e)=>{
        document.querySelectorAll('.ret-check').forEach(cb=>{ cb.checked = e.target.checked; });
      });
    }
    const applySel = document.getElementById('ret-apply-selected');
    if (applySel) {
      applySel.addEventListener('click', async ()=>{
        const selected = Array.from(document.querySelectorAll('.ret-check:checked')).map(cb=>({id: cb.getAttribute('data-id'), source: cb.getAttribute('data-source')}));
        if (selected.length===0) { Swal.fire('Select bookings', 'Choose at least one booking to apply.', 'info'); return; }
        let ok=0, fail=0; let messages=[];
          for (const item of selected){
          const qtyEl = document.getElementById(`retq_${item.id}`);
          const stEl = document.getElementById(`rets_${item.id}`);
          const qty = Math.max(1, parseInt(qtyEl.value||'1',10));
          const maxQty = parseInt(qtyEl.getAttribute('max')||'0',10);
          if (qty>maxQty){ fail++; messages.push(`#${item.id}: qty>${maxQty}`); continue; }
          const body = new URLSearchParams(); body.append('booking_id', item.id); body.append('return_qty', qty); body.append('mark_status', stEl.value); body.append('booking_source', item.source || 'regular');
          try{ const res = await fetch('process_return.php', { method:'POST', body }); const data = await res.json(); if(data.success){ ok++; } else { fail++; messages.push(`#${item.id}: ${data.message||'Failed'}`); } } catch(e){ fail++; messages.push(`#${item.id}: network`); }
        }
        Swal.fire('Applied', `Success: ${ok}, Failed: ${fail}${messages.length?`\n${messages.join('\n')}`:''}`, fail? 'warning':'success');
        loadList();
      });
    }
    // Insert View buttons next to Apply buttons inside the Swal popup list
    try{
      const popup = document.querySelector('.swal2-popup');
      if (popup) {
        const applyButtons = popup.querySelectorAll('button[onclick^="submitReturn("]');
        applyButtons.forEach(btn => {
          // avoid inserting twice
          if (btn.previousElementSibling && btn.previousElementSibling.classList && btn.previousElementSibling.classList.contains('view-return-btn')) return;
          const onclick = btn.getAttribute('onclick') || '';
          const m = onclick.match(/submitReturn\((\d+),/);
          const id = m ? m[1] : null;
          const viewBtn = document.createElement('button');
          viewBtn.className = 'px-3 py-1 bg-gray-600 text-white rounded-lg hover:bg-gray-700 text-sm font-medium transition-colors view-return-btn';
          viewBtn.type = 'button';
          viewBtn.textContent = 'View';
          viewBtn.title = 'View booking details';
          if (id) viewBtn.addEventListener('click', ()=> viewReturnBooking(id));
          btn.parentNode.insertBefore(viewBtn, btn);
        });
      }
    }catch(e){ console.debug('Failed to inject view buttons', e); }
  }, 0);
}

async function submitReturn(bookingId, bookingSource){
  const qtyEl = document.getElementById(`retq_${bookingId}`);
  const stEl = document.getElementById(`rets_${bookingId}`);
  const qty = Math.max(1, parseInt(qtyEl.value||'1',10));
  const status = stEl.value;
  const maxQty = parseInt(qtyEl.getAttribute('max')||'0',10);
  const source = bookingSource || qtyEl.getAttribute('data-source') || 'regular';
  if (qty > maxQty) {
    Swal.fire('Quantity too high', `You can return at most ${maxQty}.`, 'warning');
    return;
  }
  const body = new URLSearchParams();
  body.append('booking_id', bookingId);
  body.append('return_qty', qty);
  body.append('mark_status', status);
  body.append('booking_source', source);
  const res = await fetch('process_return.php', { method:'POST', body });
  const data = await res.json();
  if(data.success){
    if (data.forced) {
      Swal.fire('Done', 'Return processed (forced cleanup applied)', 'info');
    } else {
      Swal.fire('Done', 'Return processed', 'success');
    }
    loadList();
  } else {
    // If the response contains diagnostic JSON (prefixed with 'Return not allowed: booking current state: '), parse it and offer force option
    const msg = data.message || 'Failed to process return';
    let diag = null;
    try {
      const m = msg.match(/Return not allowed: booking current state: (\\{.*\\})/);
      if (m && m[1]) diag = JSON.parse(m[1]);
    } catch(e) { diag = null; }

    if (diag) {
      const forceRes = await Swal.fire({
        title: 'Return blocked',
        html: `Return blocked by booking state:<pre style="text-align:left">${JSON.stringify(diag, null, 2)}</pre>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Force return',
        cancelButtonText: 'Cancel'
      });
      if (forceRes.isConfirmed) {
        const body2 = new URLSearchParams(); body2.append('booking_id', bookingId); body2.append('return_qty', qty); body2.append('mark_status', status); body2.append('booking_source', source); body2.append('admin_force', '1');
        const r2 = await fetch('process_return.php', { method: 'POST', body: body2 });
        const d2 = await r2.json();
        if (d2.success) { Swal.fire('Done', 'Forced return applied', 'success'); loadList(); } else { Swal.fire('Error', d2.message || 'Forced return failed', 'error'); }
      }
    } else {
      Swal.fire('Error', msg, 'error');
    }
  }
}

// Show booking details modal for a specific booking id (reuses server endpoint)
function viewReturnBooking(id) {
  // Prefer equipment booking endpoint; fallback to walkin booking endpoint
  const eqUrl = `functions/get_equipment_booking.php?id=${id}`;
  const walkUrl = `functions/get_walkin_booking.php?id=${id}`;
  fetch(eqUrl)
    .then(r => r.json())
    .then(data => {
      if (!data || !data.success) {
        // try walkin endpoint
        return fetch(walkUrl).then(r2 => r2.json()).then(d2 => ({ fallback: true, data: d2 }));
      }
      return { fallback: false, data };
    })
    .then(res => {
      const payload = res.fallback ? res.data : res.data;
      if (!payload || !payload.success) { Swal.fire('Error','Failed to load booking details','error'); return; }
      const booking = payload.booking;

      // Format date/time
      let dateDisplay = '';
      if (booking.from_date && booking.from_date !== '0000-00-00') {
        dateDisplay = new Date(booking.from_date).toLocaleDateString();
        if (booking.to_date && booking.to_date !== '0000-00-00' && booking.to_date !== booking.from_date) {
          dateDisplay += ' - ' + new Date(booking.to_date).toLocaleDateString();
        }
      }
      let timeDisplay = '';
      if (booking.start_time && booking.start_time !== '00:00:00') {
        timeDisplay = booking.start_time.substring(0,5);
        if (booking.end_time && booking.end_time !== '00:00:00') timeDisplay += ' - ' + booking.end_time.substring(0,5);
      }

      // Compute condition / return info similar to walk-in modal
      const historyStatuses = ['completed','deleted','canceled','cancelled','returned'];
      const statusNorm = (booking.status||'').toString().trim().toLowerCase();
      const isHistory = historyStatuses.includes(statusNorm);
      let condition = booking.equipment_status || 'Good';
      let returnTimeDisplay = 'N/A';
      let parsedReturnTime = null;
      const rawReturn = (booking.return_time || booking.returned_at || '').toString().trim();
      if (rawReturn && rawReturn !== '0000-00-00 00:00:00') {
        const timeOnly = /^\d{1,2}:\d{2}(:\d{2})?$/.test(rawReturn);
        let parseString = rawReturn;
        if (timeOnly) {
          const datePart = (booking.to_date && booking.to_date !== '0000-00-00') ? booking.to_date : ((booking.from_date && booking.from_date !== '0000-00-00') ? booking.from_date : new Date().toISOString().slice(0,10));
          parseString = datePart + ' ' + rawReturn;
        }
        const iso = parseString.replace(' ', 'T');
        const rtms = Date.parse(iso);
        if (!isNaN(rtms)) { parsedReturnTime = new Date(rtms); returnTimeDisplay = parsedReturnTime.toLocaleString(); }
      }
      let dueDateTime = null;
      if (booking.to_date && booking.to_date !== '0000-00-00') {
        const t = (booking.end_time && booking.end_time !== '00:00:00') ? booking.end_time.substring(0,5) : '23:59';
        dueDateTime = new Date(booking.to_date + 'T' + t + ':00');
      } else if (booking.from_date) {
        const t = (booking.end_time && booking.end_time !== '00:00:00') ? booking.end_time.substring(0,5) : '23:59';
        dueDateTime = new Date(booking.from_date + 'T' + t + ':00');
      }
      let returnStatusLabel = 'Not Returned';
      if (parsedReturnTime && dueDateTime) {
        returnStatusLabel = parsedReturnTime.getTime() <= dueDateTime.getTime() ? 'On Time' : 'Overdue';
      } else if (parsedReturnTime) { returnStatusLabel = 'Returned'; }

      // Build HTML same as Equipment Booking Details
      let content = `
        <div class="text-left space-y-6">
          <div class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg p-4 border border-green-200">
            <h3 class="text-xl font-bold text-green-800 mb-2">${(booking.booking_type && booking.booking_type.toString().toLowerCase()==='facility') ? 'Facility' : 'Equipment'} Booking #${booking.id}</h3>
            <p class="text-green-700 text-sm">${(booking.booking_type && booking.booking_type.toString().toLowerCase()==='facility') ? 'Facility Reservation' : 'Equipment Reservation'}</p>
          </div>
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-lg border border-gray-200 p-4">
              <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">Booking Information</h4>
              <div class="space-y-3 text-sm">
                <div class="flex justify-between"><span class="font-medium text-gray-600">Booking ID:</span><span class="text-gray-900">#${booking.id}</span></div>
                <div class="flex justify-between"><span class="font-medium text-gray-600">Date:</span><span class="text-gray-900">${dateDisplay || 'Not specified'}</span></div>
                <div class="flex justify-between"><span class="font-medium text-gray-600">Time:</span><span class="text-gray-900">${timeDisplay || 'Not specified'}</span></div>
                <div class="flex justify-between"><span class="font-medium text-gray-600">Type:</span><span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${booking.booking_type && booking.booking_type.toString().toLowerCase()==='facility' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700'}">${booking.booking_type || 'Not specified'}</span></div>
                <div class="flex justify-between"><span class="font-medium text-gray-600">Status:</span><span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${booking.status === 'Approved' ? 'bg-green-100 text-green-700' : booking.status === 'Pending' ? 'bg-yellow-100 text-yellow-800' : booking.status === 'Rejected' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-700'}">${booking.status || 'Not specified'}</span></div>
              </div>
            </div>
            <div class="bg-white rounded-lg border border-gray-200 p-4">
              <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">Requester Information</h4>
              <div class="space-y-3 text-sm">
                <div class="flex justify-between"><span class="font-medium text-gray-600">Name:</span><span class="text-gray-900">${booking.requester || booking.fname+' '+(booking.lname||'') || 'Not specified'}</span></div>
                <div class="flex justify-between"><span class="font-medium text-gray-600">Role:</span><span class="text-gray-900">${booking.role || 'Not specified'}</span></div>
                <div class="flex justify-between"><span class="font-medium text-gray-600">Department:</span><span class="text-gray-900">${booking.department || 'Not specified'}</span></div>
              </div>
            </div>
          </div>
          <div class="bg-white rounded-lg border border-gray-200 p-4">
            <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">${(booking.booking_type && booking.booking_type.toString().toLowerCase()==='facility') ? 'Facility Details' : 'Equipment Details'}</h4>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div class="flex justify-between"><span class="font-medium text-gray-600">Item:</span><span class="text-gray-900">${booking.item_name || booking.name || 'Not specified'}</span></div>
              <div class="flex justify-between"><span class="font-medium text-gray-600">Type:</span><span class="text-gray-900">${booking.equipment_type || booking.type || 'Not specified'}</span></div>
              <div class="flex justify-between"><span class="font-medium text-gray-600">Quantity:</span><span class="text-gray-900">${booking.quantity || '1'}</span></div>
              ${( (booking.return_time || booking.returned_at) || isHistory) ? `
                <div class="flex justify-between"><span class="font-medium text-gray-600">Condition:</span><span class="text-gray-900">${condition}</span></div>
                <div class="flex justify-between"><span class="font-medium text-gray-600">Return Time:</span><span class="text-gray-900">${returnTimeDisplay} • ${returnStatusLabel}</span></div>
              ` : ''}
              ${booking.purpose ? `
                <div class="flex justify-between"><span class="font-medium text-gray-600">Purpose:</span><span class="text-gray-900">${booking.purpose}</span></div>
              ` : ''}
            </div>
          </div>
        </div>
      `;

      // Wider modal so texts fit
      Swal.fire({ title: 'Booking Details', html: content, width: '1000px', showCloseButton: true, showConfirmButton: false, customClass: { popup: 'text-left' } });
    })
    .catch(err => { console.error('Failed to load booking', err); Swal.fire('Error','Failed to load booking details','error'); });
}
</script>
</body>
</html>



