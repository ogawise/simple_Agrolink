<?php
require_once 'config.php';
$sess = pageAuthCheck('customer');
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AgroLink — Shop</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    body{font-family:'Inter',sans-serif;}
    .tab-btn.active{background:#f97316;color:#fff;}
    .modal-bg{position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:100;display:flex;align-items:center;justify-content:center;}
    .modal-box{background:#fff;border-radius:1.25rem;padding:2rem;width:100%;max-width:480px;max-height:90vh;overflow-y:auto;}
  </style>
</head>
<body class="bg-gray-50 min-h-screen">

<nav class="bg-white border-b border-gray-100 sticky top-0 z-50 shadow-sm">
  <div class="container mx-auto px-6 py-4 flex justify-between items-center">
    <span class="text-xl font-extrabold text-orange-600">🧺 AgroLink</span>
    <div class="flex items-center gap-4">
      <span class="text-sm text-gray-600">👤 <?= htmlspecialchars($sess['name']) ?></span>
      <a href="api/logout.php" class="text-sm text-red-500 hover:underline font-medium">Logout</a>
    </div>
  </div>
</nav>

<div class="container mx-auto px-6 py-8">
  <h1 class="text-3xl font-extrabold text-gray-900 mb-2">Welcome, <?= htmlspecialchars($sess['name']) ?>!</h1>
  <p class="text-gray-500 mb-8">Browse fresh products and track your orders.</p>

  <div class="flex gap-2 mb-6">
    <button class="tab-btn active px-5 py-2 rounded-xl text-sm font-semibold border border-gray-200 transition-colors" data-tab="shop">Shop</button>
    <button class="tab-btn px-5 py-2 rounded-xl text-sm font-semibold border border-gray-200 bg-white transition-colors" data-tab="orders">My Orders</button>
  </div>

  <div id="tab-content"></div>
</div>

<!-- Order Modal -->
<div id="order-modal" class="modal-bg hidden">
  <div class="modal-box">
    <h2 class="text-xl font-bold mb-1">Place Order</h2>
    <p id="order-product-info" class="text-sm text-gray-500 mb-5"></p>
    <div id="order-err" class="hidden bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg px-4 py-3 mb-4"></div>
    <form id="order-form" class="space-y-4">
      <input type="hidden" id="order-product-id">
      <input type="hidden" id="order-product-price">
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Quantity</label>
        <input id="order-qty" type="number" min="1" value="1" required class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400" oninput="updateTotal()">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Delivery Address</label>
        <input id="order-address" type="text" required placeholder="e.g. No. 12 Market Road, Douala"
          class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
      </div>
      <div class="bg-orange-50 border border-orange-100 rounded-xl p-4">
        <div class="flex justify-between items-center">
          <span class="text-sm font-medium text-gray-700">Total (Pay on Delivery)</span>
          <span id="order-total" class="text-xl font-extrabold text-orange-600">0 FCFA</span>
        </div>
      </div>
      <div class="flex gap-3 pt-2">
        <button type="button" onclick="document.getElementById('order-modal').classList.add('hidden')" class="flex-1 border border-gray-200 text-gray-600 font-semibold py-3 rounded-xl hover:bg-gray-50 transition-colors">Cancel</button>
        <button type="submit" id="order-btn" class="flex-1 bg-orange-500 hover:bg-orange-600 text-white font-semibold py-3 rounded-xl transition-colors">Confirm Order</button>
      </div>
    </form>
  </div>
</div>

<div id="toast" class="hidden fixed bottom-6 right-6 text-white text-sm font-medium px-5 py-3 rounded-xl shadow-lg z-50"></div>

<script>
const toast = (msg, ok=true) => { const el=document.getElementById('toast'); el.textContent=msg; el.className=`fixed bottom-6 right-6 text-white text-sm font-medium px-5 py-3 rounded-xl shadow-lg z-50 ${ok?'bg-green-600':'bg-red-600'}`; setTimeout(()=>el.classList.add('hidden'),3500); };
const esc = s => { const d=document.createElement('div'); d.textContent=s; return d.innerHTML; };
const statusBadge = s => { const map={pending:'bg-yellow-100 text-yellow-700',driver_assigned:'bg-blue-100 text-blue-700',on_transit:'bg-orange-100 text-orange-700',delivered:'bg-green-100 text-green-700'}; return `<span class="px-2 py-0.5 text-xs font-semibold rounded-full ${map[s]||'bg-gray-100 text-gray-600'}">${s.replace(/_/g,' ')}</span>`; };
const statusSteps = ['pending','driver_assigned','on_transit','delivered'];

function updateTotal() {
  const qty   = parseInt(document.getElementById('order-qty').value)||1;
  const price = parseFloat(document.getElementById('order-product-price').value)||0;
  document.getElementById('order-total').textContent = (qty*price).toLocaleString()+' FCFA';
}

async function loadShop() {
  const res   = await fetch('api/products.php'); const prods = await res.json();
  const tc    = document.getElementById('tab-content');
  if (!prods.length) { tc.innerHTML='<div class="text-center py-20 text-gray-400">No products available yet.</div>'; return; }
  tc.innerHTML = `<div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
    ${prods.map(p=>`
      <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden hover:shadow-md transition-shadow">
        <div class="h-44 bg-gray-100 relative overflow-hidden flex items-center justify-center">
          ${p.image ? `<img src="${p.image}" alt="${esc(p.product_name)}" class="w-full h-full object-cover">` : '<span class="text-4xl">🧺</span>'}
          <span class="absolute top-3 right-3 bg-white/90 text-xs font-semibold px-2 py-1 rounded-full shadow-sm">${esc(p.vendor_name)}</span>
        </div>
        <div class="p-4">
          <h3 class="font-bold text-gray-900 truncate">${esc(p.product_name)}</h3>
          <div class="flex items-center justify-between mt-2">
            <span class="text-orange-600 font-bold text-lg">${Number(p.price).toLocaleString()} FCFA</span>
            <span class="text-xs text-gray-400">${p.quantity} in stock</span>
          </div>
          ${p.quantity > 0
            ? `<button onclick="openOrder(${p.id},${p.price},'${esc(p.product_name)}')" class="w-full mt-3 bg-orange-500 hover:bg-orange-600 text-white font-semibold py-2.5 rounded-xl text-sm transition-colors">Order Now</button>`
            : `<button disabled class="w-full mt-3 bg-gray-100 text-gray-400 font-semibold py-2.5 rounded-xl text-sm cursor-not-allowed">Out of Stock</button>`}
        </div>
      </div>`).join('')}
  </div>`;
}

function openOrder(productId, price, name) {
  document.getElementById('order-product-id').value   = productId;
  document.getElementById('order-product-price').value = price;
  document.getElementById('order-product-info').textContent = name;
  document.getElementById('order-qty').value = 1;
  document.getElementById('order-address').value = '';
  document.getElementById('order-err').classList.add('hidden');
  updateTotal();
  document.getElementById('order-modal').classList.remove('hidden');
}

document.getElementById('order-form').addEventListener('submit', async e => {
  e.preventDefault();
  const btn = document.getElementById('order-btn'); const err = document.getElementById('order-err');
  btn.textContent='Placing...'; btn.disabled=true; err.classList.add('hidden');
  try {
    const res = await fetch('api/orders.php', { method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({ productId: +document.getElementById('order-product-id').value, quantity: +document.getElementById('order-qty').value, deliveryAddress: document.getElementById('order-address').value }) });
    const data = await res.json();
    if (!res.ok) { err.textContent=data.error; err.classList.remove('hidden'); return; }
    toast('Order placed! Pay on delivery.'); document.getElementById('order-modal').classList.add('hidden');
    loadShop();
  } catch(ex){ err.textContent='Network error'; err.classList.remove('hidden'); }
  finally { btn.textContent='Confirm Order'; btn.disabled=false; }
});

async function loadOrders() {
  const res  = await fetch('api/orders.php'); const data = await res.json();
  const tc   = document.getElementById('tab-content');
  if (!data.length) { tc.innerHTML='<div class="text-center py-20 text-gray-400">No orders placed yet.</div>'; return; }
  tc.innerHTML = data.map(o => {
    const step = statusSteps.indexOf(o.status);
    return `<div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 mb-4">
      <div class="flex flex-col md:flex-row md:items-start justify-between gap-4 mb-5">
        <div>
          <p class="font-bold text-gray-900 text-lg">${esc(o.product_name)} <span class="text-gray-400 font-normal text-sm">x${o.quantity}</span></p>
          <p class="text-sm text-gray-500 mt-0.5">from ${esc(o.vendor_name)} • <span class="text-xs text-gray-400">${new Date(o.created_at).toLocaleDateString()}</span></p>
        </div>
        <div class="text-right">
          ${statusBadge(o.status)}
          <p class="text-orange-600 font-bold text-xl mt-1">${Number(o.total_amount).toLocaleString()} FCFA</p>
          <p class="text-xs text-gray-400 mt-0.5">Pay on Delivery</p>
        </div>
      </div>
      <div class="flex items-center gap-1">
        ${statusSteps.map((s,i)=>`
          <div class="flex items-center flex-1">
            <div class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0 ${i<=step?'bg-orange-500 text-white':'bg-gray-200 text-gray-400'}">${i<step?'✓':i+1}</div>
            ${i<3?`<div class="flex-1 h-1 mx-1 rounded ${i<step?'bg-orange-500':'bg-gray-200'}"></div>`:''}
          </div>`).join('')}
      </div>
      <div class="flex justify-between mt-2 text-xs text-gray-400">
        <span>Pending</span><span>Assigned</span><span>In Transit</span><span>Delivered</span>
      </div>
      ${o.delivery_address?`<p class="text-xs text-gray-400 mt-3">📍 ${esc(o.delivery_address)}</p>`:''}
      ${o.driver_name?`<p class="text-xs text-gray-500 mt-1">🚴 Driver: ${esc(o.driver_name)}</p>`:''}
    </div>`;
  }).join('');
}

document.querySelectorAll('.tab-btn').forEach(b=>b.addEventListener('click', ()=>{
  document.querySelectorAll('.tab-btn').forEach(x=>x.classList.toggle('active', x===b));
  if (b.dataset.tab==='shop') loadShop(); else loadOrders();
}));

loadShop();
</script>
</body></html>
