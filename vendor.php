<?php
require_once 'config.php';
$sess = pageAuthCheck('vendor');
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AgroLink — Vendor Dashboard</title>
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
    <span class="text-xl font-extrabold text-orange-600">🧺 AgroLink <span class="text-sm font-medium text-gray-400 ml-1">Vendor</span></span>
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
    <p class="text-gray-500">Your vendor account is being reviewed. You'll have full access once approved by the admin.</p>
  </div>
</div>
<?php else: ?>

<div class="container mx-auto px-6 py-8">
  <h1 class="text-3xl font-extrabold text-gray-900 mb-2">Vendor Dashboard</h1>
  <p class="text-gray-500 mb-8">Manage your store, products, and orders.</p>

  <!-- Low balance warning -->
  <div id="low-balance-warn" class="hidden mb-6 bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm font-medium">
    ⚠️ Your wallet balance is low. You must maintain a balance to cover the 2% platform commission. Please add funds.
  </div>

  <!-- Stats -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm">
      <p class="text-xs font-semibold text-gray-400 mb-1 uppercase">Wallet Balance</p>
      <p id="wallet-bal" class="text-3xl font-extrabold text-orange-600">— FCFA</p>
      <button onclick="openFundModal()" class="mt-3 bg-orange-500 hover:bg-orange-600 text-white text-xs font-semibold px-4 py-2 rounded-lg transition-colors">+ Add Funds</button>
      <button onclick="openWithdrawModal()" class="mt-2 bg-red-500 hover:bg-red-600 text-white text-xs font-semibold px-4 py-2 rounded-lg transition-colors">- Withdraw</button>
    </div>
    <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm">
      <p class="text-xs font-semibold text-gray-400 mb-1 uppercase">Active Products</p>
      <p id="prod-count" class="text-3xl font-extrabold text-blue-600">—</p>
    </div>
    <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm">
      <p class="text-xs font-semibold text-gray-400 mb-1 uppercase">Total Orders</p>
      <p id="order-count" class="text-3xl font-extrabold text-green-600">—</p>
    </div>
  </div>

  <!-- Tabs -->
  <div class="flex gap-2 mb-6">
    <button class="tab-btn active px-5 py-2 rounded-xl text-sm font-semibold border border-gray-200 transition-colors" data-tab="products">My Products</button>
    <button class="tab-btn px-5 py-2 rounded-xl text-sm font-semibold border border-gray-200 bg-white transition-colors" data-tab="orders">Orders</button>
  </div>

  <div id="tab-content" class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden min-h-48"></div>
</div>

<!-- Product Modal -->
<div id="prod-modal" class="modal-bg hidden">
  <div class="modal-box">
    <h2 id="modal-title" class="text-xl font-bold mb-5">Add Product</h2>
    <div id="prod-err" class="hidden bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg px-4 py-3 mb-4"></div>
    <form id="prod-form" class="space-y-4">
      <input type="hidden" id="prod-id" value="">
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Product Name</label>
        <input id="prod-name" type="text" required class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
      </div>
      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Price (FCFA)</label>
          <input id="prod-price" type="number" min="1" required class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Stock</label>
          <input id="prod-qty" type="number" min="0" required class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
        </div>
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Product Image (optional)</label>
        <div id="img-drop" onclick="document.getElementById('img-input').click()"
          class="border-2 border-dashed border-gray-200 rounded-xl p-5 flex flex-col items-center justify-center cursor-pointer hover:border-orange-400 hover:bg-orange-50/30 transition-colors min-h-28">
          <div id="img-placeholder"><span class="text-3xl block mb-2">📦</span><p class="text-sm text-gray-400 text-center">Click to upload a photo<br><span class="text-xs">JPG, PNG, WEBP — max 10MB</span></p></div>
          <img id="img-preview" class="hidden w-full max-h-40 object-cover rounded-lg" src="" alt="preview">
        </div>
        <input type="file" id="img-input" accept="image/*" class="hidden">
        <button type="button" id="img-remove" onclick="removeImg()" class="hidden mt-2 text-xs text-red-500 hover:underline w-full text-center">Remove image</button>
        <input type="hidden" id="prod-img" value="">
      </div>
      <div class="flex gap-3 pt-2">
        <button type="button" onclick="closeProdModal()" class="flex-1 border border-gray-200 text-gray-600 font-semibold py-3 rounded-xl hover:bg-gray-50 transition-colors">Cancel</button>
        <button type="submit" id="prod-save-btn" class="flex-1 bg-orange-500 hover:bg-orange-600 text-white font-semibold py-3 rounded-xl transition-colors">Save Product</button>
      </div>
    </form>
  </div>
</div>

<!-- Fund Wallet Modal -->
<div id="fund-modal" class="modal-bg hidden">
  <div class="modal-box">
    <h2 class="text-xl font-bold mb-5">Fund Wallet via Mobile Money</h2>
    <div id="fund-err" class="hidden bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg px-4 py-3 mb-4"></div>
    <form id="fund-form" class="space-y-4">
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Amount (FCFA)</label>
        <input id="fund-amount" type="number" min="500" value="1000" required class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Mobile Money Number</label>
        <input id="fund-phone" type="tel" placeholder="+237..." required class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
      </div>
      <div class="flex gap-3 pt-2">
        <button type="button" onclick="closeFundModal()" class="flex-1 border border-gray-200 text-gray-600 font-semibold py-3 rounded-xl hover:bg-gray-50 transition-colors">Cancel</button>
        <button type="submit" id="fund-btn" class="flex-1 bg-orange-500 hover:bg-orange-600 text-white font-semibold py-3 rounded-xl transition-colors">Pay Now</button>
      </div>
    </form>
  </div>
</div>

<!-- Withdraw Wallet Modal -->
<div id="withdraw-modal" class="modal-bg hidden">
  <div class="modal-box">
    <h2 class="text-xl font-bold mb-5">Withdraw Funds via Mobile Money</h2>
    <div id="withdraw-err" class="hidden bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg px-4 py-3 mb-4"></div>
    <form id="withdraw-form" class="space-y-4">
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Amount (FCFA)</label>
        <input id="withdraw-amount" type="number" min="500" value="1000" required class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-red-400">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Mobile Money Number</label>
        <input id="withdraw-phone" type="tel" placeholder="+237..." required class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-red-400">
      </div>
      <div class="flex gap-3 pt-2">
        <button type="button" onclick="closeWithdrawModal()" class="flex-1 border border-gray-200 text-gray-600 font-semibold py-3 rounded-xl hover:bg-gray-50 transition-colors">Cancel</button>
        <button type="submit" id="withdraw-btn" class="flex-1 bg-red-500 hover:bg-red-600 text-white font-semibold py-3 rounded-xl transition-colors">Withdraw Now</button>
      </div>
    </form>
  </div>
</div>

<!-- Driver Assign Modal -->
<div id="driver-modal" class="modal-bg hidden">
  <div class="modal-box">
    <h2 class="text-xl font-bold mb-2">Assign Delivery Driver</h2>
    <p id="driver-order-info" class="text-sm text-gray-500 mb-5"></p>
    <div id="driver-err" class="hidden bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg px-4 py-3 mb-4"></div>
    <div id="drivers-list" class="space-y-2 mb-5"></div>
    <div class="flex gap-3">
      <button onclick="closeDriverModal()" class="flex-1 border border-gray-200 text-gray-600 font-semibold py-3 rounded-xl hover:bg-gray-50 transition-colors">Cancel</button>
    </div>
  </div>
</div>

<div id="toast" class="hidden fixed bottom-6 right-6 text-white text-sm font-medium px-5 py-3 rounded-xl shadow-lg z-50"></div>

<?php endif; ?>

<script>
const toast = (msg, ok=true) => { const el=document.getElementById('toast'); el.textContent=msg; el.className=`fixed bottom-6 right-6 text-white text-sm font-medium px-5 py-3 rounded-xl shadow-lg z-50 ${ok?'bg-green-600':'bg-red-600'}`; setTimeout(()=>el.classList.add('hidden'),3500); };
const esc = s => { const d=document.createElement('div'); d.textContent=s; return d.innerHTML; };
const statusBadge = s => { const map={pending:'bg-yellow-100 text-yellow-700',driver_assigned:'bg-blue-100 text-blue-700',on_transit:'bg-orange-100 text-orange-700',delivered:'bg-green-100 text-green-700'}; return `<span class="px-2 py-0.5 text-xs font-semibold rounded-full ${map[s]||'bg-gray-100 text-gray-600'}">${s.replace('_',' ')}</span>`; };

let currentTab = 'products', walletBalance = 0, currentOrderId = null;

async function loadWallet() {
  const res = await fetch('api/wallet.php'); const data = await res.json();
  walletBalance = parseFloat(data.balance)||0;
  document.getElementById('wallet-bal').textContent = walletBalance.toLocaleString()+' FCFA';
  document.getElementById('low-balance-warn').classList.toggle('hidden', walletBalance >= 500);
}

async function loadProducts() {
  const res  = await fetch('api/products.php?vendorId=<?= $sess['user_id'] ?>');
  const data = await res.json();
  document.getElementById('prod-count').textContent = data.length || 0;
  const tc = document.getElementById('tab-content');
  tc.innerHTML = `
    <div class="px-6 py-4 flex items-center justify-between border-b border-gray-50">
      <h3 class="font-bold text-gray-900">Products Inventory</h3>
      <button onclick="openAddProd()" class="bg-green-500 hover:bg-green-600 text-white text-sm font-semibold px-4 py-2 rounded-xl transition-colors">+ Add Product</button>
    </div>
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-gray-50"><tr>
        <th class="px-5 py-3 text-left font-semibold text-gray-600">Product</th>
        <th class="px-5 py-3 text-left font-semibold text-gray-600">Price</th>
        <th class="px-5 py-3 text-left font-semibold text-gray-600">Stock</th>
        <th class="px-5 py-3 text-right font-semibold text-gray-600">Actions</th>
      </tr></thead>
      <tbody class="divide-y divide-gray-50">
        ${data.length ? data.map(p=>`
          <tr class="hover:bg-gray-50">
            <td class="px-5 py-3 flex items-center gap-3 font-medium text-gray-900">
              ${p.image ? `<img src="${p.image}" class="w-10 h-10 rounded-lg object-cover border border-gray-100 flex-shrink-0">` : '<div class="w-10 h-10 rounded-lg bg-gray-100 flex items-center justify-center text-lg flex-shrink-0">📦</div>'}
              ${esc(p.product_name)}
            </td>
            <td class="px-5 py-3 font-semibold text-gray-900">${Number(p.price).toLocaleString()} FCFA</td>
            <td class="px-5 py-3 text-gray-600">${p.quantity}</td>
            <td class="px-5 py-3 text-right">
              <button onclick='openEditProd(${JSON.stringify(p)})' class="text-blue-500 hover:bg-blue-50 px-3 py-1.5 rounded-lg text-xs font-medium mr-1">Edit</button>
              <button onclick="delProd(${p.id})" class="text-red-500 hover:bg-red-50 px-3 py-1.5 rounded-lg text-xs font-medium">Delete</button>
            </td>
          </tr>`).join('') : '<tr><td colspan="4" class="px-5 py-10 text-center text-gray-400">No products yet. Click Add Product to get started.</td></tr>'}
      </tbody>
    </table></div>`;
}

async function loadOrders() {
  const res  = await fetch('api/orders.php'); const data = await res.json();
  document.getElementById('order-count').textContent = data.length || 0;
  const tc = document.getElementById('tab-content');
  tc.innerHTML = `
    <div class="px-6 py-4 border-b border-gray-50"><h3 class="font-bold text-gray-900">Customer Orders</h3></div>
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-gray-50"><tr>
        <th class="px-5 py-3 text-left font-semibold text-gray-600">Order #</th>
        <th class="px-5 py-3 text-left font-semibold text-gray-600">Product</th>
        <th class="px-5 py-3 text-left font-semibold text-gray-600">Customer</th>
        <th class="px-5 py-3 text-left font-semibold text-gray-600">Total</th>
        <th class="px-5 py-3 text-left font-semibold text-gray-600">Status</th>
        <th class="px-5 py-3 text-right font-semibold text-gray-600">Action</th>
      </tr></thead>
      <tbody class="divide-y divide-gray-50">
        ${data.length ? data.map(o=>`
          <tr class="hover:bg-gray-50">
            <td class="px-5 py-3 font-medium">#${o.id}</td>
            <td class="px-5 py-3 text-gray-600">${esc(o.product_name)} x${o.quantity}</td>
            <td class="px-5 py-3 text-gray-600">${esc(o.customer_name)}</td>
            <td class="px-5 py-3 font-semibold">${Number(o.total_amount).toLocaleString()} FCFA</td>
            <td class="px-5 py-3">${statusBadge(o.status)}</td>
            <td class="px-5 py-3 text-right">
              ${o.status==='pending' ? `<button onclick="openDriverModal(${o.id})" class="border border-blue-200 text-blue-600 text-xs font-medium px-3 py-1.5 rounded-lg hover:bg-blue-50">Assign Driver</button>` : `<span class="text-xs text-gray-400">${esc(o.driver_name||'Assigned')}</span>`}
            </td>
          </tr>`).join('') : '<tr><td colspan="6" class="px-5 py-10 text-center text-gray-400">No orders received yet.</td></tr>'}
      </tbody>
    </table></div>`;
}

// Tab switching
document.querySelectorAll('.tab-btn').forEach(b => b.addEventListener('click', () => {
  currentTab = b.dataset.tab;
  document.querySelectorAll('.tab-btn').forEach(x=>x.classList.toggle('active', x===b));
  if (currentTab==='products') loadProducts(); else loadOrders();
}));

// Product modal
function openAddProd() {
  document.getElementById('modal-title').textContent='Add Product';
  document.getElementById('prod-id').value=''; document.getElementById('prod-name').value='';
  document.getElementById('prod-price').value=''; document.getElementById('prod-qty').value='';
  document.getElementById('prod-img').value=''; setImgPreview('');
  document.getElementById('prod-modal').classList.remove('hidden');
}
function openEditProd(p) {
  document.getElementById('modal-title').textContent='Edit Product';
  document.getElementById('prod-id').value=p.id; document.getElementById('prod-name').value=p.product_name;
  document.getElementById('prod-price').value=p.price; document.getElementById('prod-qty').value=p.quantity;
  document.getElementById('prod-img').value=p.image||''; setImgPreview(p.image||'');
  document.getElementById('prod-modal').classList.remove('hidden');
}
function closeProdModal(){ document.getElementById('prod-modal').classList.add('hidden'); }
function setImgPreview(src) {
  const prev = document.getElementById('img-preview'), ph = document.getElementById('img-placeholder'), rm = document.getElementById('img-remove');
  if (src) { prev.src=src; prev.classList.remove('hidden'); ph.classList.add('hidden'); rm.classList.remove('hidden'); }
  else { prev.src=''; prev.classList.add('hidden'); ph.classList.remove('hidden'); rm.classList.add('hidden'); }
}
function removeImg(){ document.getElementById('prod-img').value=''; setImgPreview(''); document.getElementById('img-input').value=''; }
document.getElementById('img-input').addEventListener('change', e => {
  const file = e.target.files[0]; if (!file) return;
  if (file.size > 10*1024*1024) { toast('Image must be under 10MB', false); return; }
  const reader = new FileReader();
  reader.onload = ev => { document.getElementById('prod-img').value=ev.target.result; setImgPreview(ev.target.result); };
  reader.readAsDataURL(file);
});

document.getElementById('prod-form').addEventListener('submit', async e => {
  e.preventDefault();
  const btn = document.getElementById('prod-save-btn');
  const err = document.getElementById('prod-err');
  const id  = document.getElementById('prod-id').value;
  btn.textContent='Saving...'; btn.disabled=true; err.classList.add('hidden');
  const body = { productName: document.getElementById('prod-name').value, price: +document.getElementById('prod-price').value, quantity: +document.getElementById('prod-qty').value, image: document.getElementById('prod-img').value||null };
  try {
    const url  = id ? `api/products.php?id=${id}` : 'api/products.php';
    const res  = await fetch(url, { method: id?'PUT':'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(body) });
    const data = await res.json();
    if (!res.ok) { err.textContent=data.error; err.classList.remove('hidden'); return; }
    toast(data.message||'Saved!'); closeProdModal(); loadProducts();
  } catch(ex){ err.textContent='Network error'; err.classList.remove('hidden'); }
  finally { btn.textContent='Save Product'; btn.disabled=false; }
});

async function delProd(id) {
  if (!confirm('Delete this product?')) return;
  const res = await fetch(`api/products.php?id=${id}`, { method:'DELETE' });
  const data = await res.json();
  if (res.ok) { toast('Product deleted'); loadProducts(); } else toast(data.error||'Error', false);
}

// Fund modal
function openFundModal(){ document.getElementById('fund-modal').classList.remove('hidden'); }
function closeFundModal(){ document.getElementById('fund-modal').classList.add('hidden'); }
document.getElementById('fund-form').addEventListener('submit', async e => {
  e.preventDefault();
  const btn=document.getElementById('fund-btn'); const err=document.getElementById('fund-err');
  btn.textContent='Processing...'; btn.disabled=true; err.classList.add('hidden');
  try {
    const res = await fetch('api/wallet.php', { method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({ amount: +document.getElementById('fund-amount').value, phoneNumber: document.getElementById('fund-phone').value }) });
    const data = await res.json();
    if (!res.ok) { err.textContent=data.error; err.classList.remove('hidden'); return; }
    toast(data.message); closeFundModal(); loadWallet();
  } catch(ex){ err.textContent='Network error'; err.classList.remove('hidden'); }
  finally { btn.textContent='Pay Now'; btn.disabled=false; }
});

// Withdraw modal
function openWithdrawModal(){ document.getElementById('withdraw-modal').classList.remove('hidden'); }
function closeWithdrawModal(){ document.getElementById('withdraw-modal').classList.add('hidden'); }
document.getElementById('withdraw-form').addEventListener('submit', async e => {
  e.preventDefault();
  const btn=document.getElementById('withdraw-btn'); const err=document.getElementById('withdraw-err');
  btn.textContent='Processing...'; btn.disabled=true; err.classList.add('hidden');
  try {
    const res = await fetch('api/wallet.php', { method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({ amount: +document.getElementById('withdraw-amount').value, phoneNumber: document.getElementById('withdraw-phone').value, type: 'withdraw' }) });
    const data = await res.json();
    if (!res.ok) { err.textContent=data.error; err.classList.remove('hidden'); return; }
    toast(data.message); closeWithdrawModal(); loadWallet();
  } catch(ex){ err.textContent='Network error'; err.classList.remove('hidden'); }
  finally { btn.textContent='Withdraw Now'; btn.disabled=false; }
});

// Driver modal
async function openDriverModal(orderId) {
  currentOrderId = orderId;
  document.getElementById('driver-order-info').textContent = `Assign a driver for Order #${orderId}`;
  document.getElementById('driver-err').classList.add('hidden');
  document.getElementById('driver-modal').classList.remove('hidden');
  document.getElementById('drivers-list').innerHTML = '<p class="text-sm text-gray-400">Loading drivers...</p>';
  try {
    const res = await fetch('api/drivers.php'); const drivers = await res.json();
    document.getElementById('drivers-list').innerHTML = drivers.length
      ? drivers.map(d=>`<button onclick="assignDriver(${d.id})" class="w-full flex items-center gap-3 p-3 border border-gray-200 rounded-xl hover:border-orange-400 hover:bg-orange-50 transition-colors text-left"><span class="text-2xl">🚴</span><div><p class="font-semibold text-sm text-gray-900">${esc(d.name)}</p><p class="text-xs text-gray-400">${esc(d.email)}</p></div></button>`).join('')
      : '<p class="text-sm text-red-500 font-medium">No drivers available at the moment.</p>';
  } catch(e){ document.getElementById('drivers-list').innerHTML='<p class="text-sm text-red-500">Could not load drivers.</p>'; }
}
function closeDriverModal(){ document.getElementById('driver-modal').classList.add('hidden'); }
async function assignDriver(driverId) {
  const err = document.getElementById('driver-err');
  try {
    const res = await fetch(`api/orders.php?id=${currentOrderId}&action=assign`, { method:'PUT', headers:{'Content-Type':'application/json'}, body: JSON.stringify({driverId}) });
    const data = await res.json();
    if (!res.ok) { err.textContent=data.error; err.classList.remove('hidden'); return; }
    toast('Driver assigned!'); closeDriverModal(); loadOrders(); loadWallet();
  } catch(e){ err.textContent='Network error'; err.classList.remove('hidden'); }
}

// Init
loadWallet(); loadProducts(); loadOrders();
</script>
</body></html>
