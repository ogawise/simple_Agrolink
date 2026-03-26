<?php
require_once 'config.php';
$sess = pageAuthCheck('driver');
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AgroLink — Driver Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>body{font-family:'Inter',sans-serif;}</style>
</head>
<body class="bg-gray-50 min-h-screen">

<nav class="bg-white border-b border-gray-100 sticky top-0 z-50 shadow-sm">
  <div class="container mx-auto px-6 py-4 flex justify-between items-center">
    <span class="text-xl font-extrabold text-orange-600">🧺 AgroLink <span class="text-sm font-medium text-gray-400 ml-1">Driver</span></span>
    <div class="flex items-center gap-4">
      <span class="text-sm text-gray-600">👤 <?= htmlspecialchars($sess['name']) ?></span>
      <a href="api/logout.php" class="text-sm text-red-500 hover:underline font-medium">Logout</a>
    </div>
  </div>
</nav>

<?php if ($sess['status'] !== 'approved'): ?>
<div class="container mx-auto px-6 py-20 max-w-lg text-center">
  <div class="bg-yellow-50 border border-yellow-200 rounded-2xl p-10">
    <div class="text-5xl mb-4">⏳</div>
    <h2 class="text-2xl font-bold mb-2">Account Pending Approval</h2>
    <p class="text-gray-500">Your driver account is being reviewed by the admin. You'll be notified once approved.</p>
  </div>
</div>
<?php else: ?>

<div class="container mx-auto px-6 py-8">
  <h1 class="text-3xl font-extrabold text-gray-900 mb-2">Driver Dashboard</h1>
  <p class="text-gray-500 mb-8">Manage your deliveries and update order statuses.</p>

  <!-- Stats -->
  <div class="grid grid-cols-2 md:grid-cols-4 gap-5 mb-8">
    <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm">
      <p class="text-xs font-semibold text-gray-400 uppercase mb-1">Assigned</p>
      <p id="count-assigned" class="text-3xl font-extrabold text-blue-600">—</p>
    </div>
    <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm">
      <p class="text-xs font-semibold text-gray-400 uppercase mb-1">In Transit</p>
      <p id="count-transit" class="text-3xl font-extrabold text-orange-600">—</p>
    </div>
    <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm">
      <p class="text-xs font-semibold text-gray-400 uppercase mb-1">Delivered</p>
      <p id="count-delivered" class="text-3xl font-extrabold text-green-600">—</p>
    </div>
    <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm">
      <p class="text-xs font-semibold text-gray-400 uppercase mb-1">Total</p>
      <p id="count-total" class="text-3xl font-extrabold text-gray-700">—</p>
    </div>
  </div>

  <div id="orders-list" class="space-y-4">
    <div class="bg-white rounded-2xl border border-gray-100 h-32 animate-pulse shadow-sm"></div>
  </div>
</div>

<div id="toast" class="hidden fixed bottom-6 right-6 text-white text-sm font-medium px-5 py-3 rounded-xl shadow-lg z-50"></div>

<?php endif; ?>

<script>
const toast = (msg, ok=true) => { const el=document.getElementById('toast'); el.textContent=msg; el.className=`fixed bottom-6 right-6 text-white text-sm font-medium px-5 py-3 rounded-xl shadow-lg z-50 ${ok?'bg-green-600':'bg-red-600'}`; setTimeout(()=>el.classList.add('hidden'),3500); };
const esc = s => { const d=document.createElement('div'); d.textContent=s; return d.innerHTML; };

async function updateStatus(orderId, status) {
  const res = await fetch(`api/orders.php?id=${orderId}&action=status`, {
    method:'PUT', headers:{'Content-Type':'application/json'}, body: JSON.stringify({status})
  });
  const data = await res.json();
  if (res.ok) { toast('Status updated!'); loadOrders(); } else toast(data.error||'Error', false);
}

async function loadOrders() {
  const res  = await fetch('api/orders.php'); const orders = await res.json();
  const list = document.getElementById('orders-list');

  const assigned  = orders.filter(o=>o.status==='driver_assigned').length;
  const transit   = orders.filter(o=>o.status==='on_transit').length;
  const delivered = orders.filter(o=>o.status==='delivered').length;
  document.getElementById('count-assigned').textContent  = assigned;
  document.getElementById('count-transit').textContent   = transit;
  document.getElementById('count-delivered').textContent = delivered;
  document.getElementById('count-total').textContent     = orders.length;

  if (!orders.length) { list.innerHTML='<div class="text-center py-20 bg-white rounded-2xl border border-gray-100 text-gray-400">No orders assigned to you yet.</div>'; return; }

  const active  = orders.filter(o=>o.status!=='delivered');
  const done    = orders.filter(o=>o.status==='delivered');
  const render  = (arr, title) => arr.length ? `
    <h3 class="font-bold text-gray-700 text-sm uppercase tracking-wide mb-3">${title}</h3>
    ${arr.map(o => `
      <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 mb-3">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
          <div>
            <p class="font-bold text-gray-900">${esc(o.product_name)} <span class="text-gray-400 font-normal text-sm">x${o.quantity}</span></p>
            <p class="text-sm text-gray-500 mt-0.5">Order <span class="font-semibold">#${o.id}</span> • Customer: ${esc(o.customer_name||'')}</p>
            ${o.delivery_address ? `<p class="text-xs text-gray-400 mt-1">📍 ${esc(o.delivery_address)}</p>` : ''}
            <p class="text-sm font-bold text-orange-600 mt-1">${Number(o.total_amount).toLocaleString()} FCFA</p>
          </div>
          <div class="flex flex-col gap-2 items-end">
            <span class="px-3 py-1 text-xs font-semibold rounded-full ${o.status==='on_transit'?'bg-orange-100 text-orange-700':o.status==='delivered'?'bg-green-100 text-green-700':'bg-blue-100 text-blue-700'}">${o.status.replace(/_/g,' ')}</span>
            ${o.status==='driver_assigned'?`<button onclick="updateStatus(${o.id},'on_transit')" class="bg-orange-500 hover:bg-orange-600 text-white text-sm font-semibold px-5 py-2 rounded-xl transition-colors">Mark In Transit 🚴</button>` : ''}
            ${o.status==='on_transit'?`<button onclick="updateStatus(${o.id},'delivered')" class="bg-green-500 hover:bg-green-600 text-white text-sm font-semibold px-5 py-2 rounded-xl transition-colors">Mark Delivered ✓</button>` : ''}
          </div>
        </div>
      </div>`).join('')}` : '';
  list.innerHTML = render(active,'Active Deliveries') + render(done,'Completed Deliveries');
}

loadOrders();
setInterval(loadOrders, 30000); // auto-refresh every 30s
</script>
</body></html>
