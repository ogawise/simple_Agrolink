<?php
require_once 'config.php';
$sess = pageAuthCheck('admin');
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AgroLink — Admin Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>body{font-family:'Inter',sans-serif;} .tab-btn.active{background:#f97316;color:#fff;}</style>
</head>
<body class="bg-gray-50 min-h-screen">

<nav class="bg-white border-b border-gray-100 sticky top-0 z-50 shadow-sm">
  <div class="container mx-auto px-6 py-4 flex justify-between items-center">
    <span class="text-xl font-extrabold text-orange-600">🧺 AgroLink <span class="text-sm font-medium text-gray-400 ml-1">Admin</span></span>
    <div class="flex items-center gap-4">
      <span class="text-sm text-gray-600">👤 <?= htmlspecialchars($sess['name']) ?></span>
      <a href="api/logout.php" class="text-sm text-red-500 hover:underline font-medium">Logout</a>
    </div>
  </div>
</nav>

<div class="container mx-auto px-6 py-8">
  <h1 class="text-3xl font-extrabold text-gray-900 mb-2">Admin Dashboard</h1>
  <p class="text-gray-500 mb-8">Manage the AgroLink marketplace.</p>

  <!-- Stats -->
  <div id="stats" class="grid grid-cols-2 md:grid-cols-4 gap-5 mb-8">
    <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm animate-pulse h-24"></div>
    <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm animate-pulse h-24"></div>
    <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm animate-pulse h-24"></div>
    <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm animate-pulse h-24"></div>
  </div>

  <!-- Tabs -->
  <div class="flex gap-2 mb-6 flex-wrap">
    <button class="tab-btn active px-5 py-2 rounded-xl text-sm font-semibold border border-gray-200 transition-colors" data-tab="vendors">Vendors</button>
    <button class="tab-btn px-5 py-2 rounded-xl text-sm font-semibold border border-gray-200 bg-white transition-colors" data-tab="drivers">Drivers</button>
    <button class="tab-btn px-5 py-2 rounded-xl text-sm font-semibold border border-gray-200 bg-white transition-colors" data-tab="customers">Customers</button>
    <button class="tab-btn px-5 py-2 rounded-xl text-sm font-semibold border border-gray-200 bg-white transition-colors" data-tab="transactions">Transactions</button>
  </div>

  <div id="tab-content" class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="p-8 text-center text-gray-400">Loading...</div>
  </div>
</div>

<!-- Toast -->
<div id="toast" class="hidden fixed bottom-6 right-6 bg-gray-900 text-white text-sm font-medium px-5 py-3 rounded-xl shadow-lg z-50"></div>

<script>
const toast = (msg, ok=true) => {
  const el = document.getElementById('toast');
  el.textContent = msg; el.className = `fixed bottom-6 right-6 text-white text-sm font-medium px-5 py-3 rounded-xl shadow-lg z-50 ${ok?'bg-green-600':'bg-red-600'}`;
  setTimeout(() => el.classList.add('hidden'), 3000);
};
const esc = s => { const d=document.createElement('div'); d.textContent=s; return d.innerHTML; };
const statusBadge = s => {
  const map = {approved:'bg-green-100 text-green-700',pending:'bg-yellow-100 text-yellow-700',rejected:'bg-red-100 text-red-700'};
  return `<span class="px-2 py-0.5 text-xs font-semibold rounded-full ${map[s]||'bg-gray-100 text-gray-600'}">${s}</span>`;
};

// Load stats
async function loadStats() {
  const res  = await fetch('api/admin.php?action=stats');
  const data = await res.json();
  document.getElementById('stats').innerHTML = `
    <div class="bg-orange-50 rounded-2xl p-5 border border-orange-100">
      <p class="text-xs text-orange-600 font-semibold mb-1">PENDING APPROVALS</p>
      <p class="text-3xl font-extrabold text-orange-700">${data.pendingApprovals}</p>
    </div>
    <div class="bg-blue-50 rounded-2xl p-5 border border-blue-100">
      <p class="text-xs text-blue-600 font-semibold mb-1">TOTAL ORDERS</p>
      <p class="text-3xl font-extrabold text-blue-700">${data.totalOrders}</p>
    </div>
    <div class="bg-green-50 rounded-2xl p-5 border border-green-100">
      <p class="text-xs text-green-600 font-semibold mb-1">TOTAL REVENUE</p>
      <p class="text-3xl font-extrabold text-green-700">${Number(data.totalRevenue).toLocaleString()} FCFA</p>
    </div>
    <div class="bg-purple-50 rounded-2xl p-5 border border-purple-100">
      <p class="text-xs text-purple-600 font-semibold mb-1">TOTAL VENDORS</p>
      <p class="text-3xl font-extrabold text-purple-700">${data.totalVendors}</p>
    </div>`;
}

async function loadUsers(role) {
  const res   = await fetch(`api/admin.php?action=users&role=${role}`);
  const users = await res.json();
  const tc    = document.getElementById('tab-content');
  if (!users.length) { tc.innerHTML = '<p class="p-8 text-center text-gray-400">No users found.</p>'; return; }
  tc.innerHTML = `
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-gray-50 border-b border-gray-100">
        <tr><th class="px-5 py-3 text-left font-semibold text-gray-600">Name</th><th class="px-5 py-3 text-left font-semibold text-gray-600">Email</th><th class="px-5 py-3 text-left font-semibold text-gray-600">Status</th><th class="px-5 py-3 text-left font-semibold text-gray-600">Joined</th><th class="px-5 py-3 text-right font-semibold text-gray-600">Actions</th></tr>
      </thead>
      <tbody class="divide-y divide-gray-50">
        ${users.map(u => `
          <tr class="hover:bg-gray-50">
            <td class="px-5 py-3 font-medium text-gray-900">${esc(u.name)}</td>
            <td class="px-5 py-3 text-gray-500">${esc(u.email)}</td>
            <td class="px-5 py-3">${statusBadge(u.status)}</td>
            <td class="px-5 py-3 text-gray-400">${new Date(u.created_at).toLocaleDateString()}</td>
            <td class="px-5 py-3 text-right">
              ${u.status === 'pending' ? `
                <button onclick="verify(${u.id},'approved')" class="bg-green-500 hover:bg-green-600 text-white text-xs px-3 py-1.5 rounded-lg mr-2">Approve</button>
                <button onclick="verify(${u.id},'rejected')" class="bg-red-500 hover:bg-red-600 text-white text-xs px-3 py-1.5 rounded-lg">Reject</button>` :
              u.status === 'approved' ? `<button onclick="verify(${u.id},'rejected')" class="border border-red-200 text-red-500 text-xs px-3 py-1.5 rounded-lg">Suspend</button>` :
              `<button onclick="verify(${u.id},'approved')" class="border border-green-200 text-green-600 text-xs px-3 py-1.5 rounded-lg">Re-approve</button>`}
            </td>
          </tr>`).join('')}
      </tbody>
    </table></div>`;
}

async function loadTransactions() {
  const res  = await fetch('api/admin.php?action=transactions');
  const data = await res.json();
  const tc   = document.getElementById('tab-content');
  if (!data.length) { tc.innerHTML = '<p class="p-8 text-center text-gray-400">No transactions yet.</p>'; return; }
  tc.innerHTML = `
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-gray-50 border-b border-gray-100">
        <tr><th class="px-5 py-3 text-left font-semibold text-gray-600">Order</th><th class="px-5 py-3 text-left font-semibold text-gray-600">Customer</th><th class="px-5 py-3 text-left font-semibold text-gray-600">Product</th><th class="px-5 py-3 text-right font-semibold text-gray-600">Total</th><th class="px-5 py-3 text-right font-semibold text-gray-600">Commission (2%)</th><th class="px-5 py-3 text-right font-semibold text-gray-600">Date</th></tr>
      </thead>
      <tbody class="divide-y divide-gray-50">
        ${data.map(t => `
          <tr class="hover:bg-gray-50">
            <td class="px-5 py-3 font-medium">#${t.order_id}</td>
            <td class="px-5 py-3 text-gray-600">${esc(t.customer_name||'')}</td>
            <td class="px-5 py-3 text-gray-600">${esc(t.product_name||'')}</td>
            <td class="px-5 py-3 text-right font-semibold">${Number(t.amount).toLocaleString()} FCFA</td>
            <td class="px-5 py-3 text-right text-green-600 font-semibold">${Number(t.commission).toLocaleString()} FCFA</td>
            <td class="px-5 py-3 text-right text-gray-400">${new Date(t.created_at).toLocaleDateString()}</td>
          </tr>`).join('')}
      </tbody>
    </table></div>`;
}

async function verify(userId, status) {
  const res = await fetch('api/admin.php?action=verify', {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({userId, status})
  });
  const data = await res.json();
  if (res.ok) { toast(data.message); loadStats(); switchTab(currentTab); }
  else toast(data.error, false);
}

let currentTab = 'vendors';
function switchTab(tab) {
  currentTab = tab;
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.toggle('active', b.dataset.tab === tab));
  document.getElementById('tab-content').innerHTML = '<div class="p-8 text-center text-gray-400">Loading...</div>';
  if (tab === 'vendors') loadUsers('vendor');
  else if (tab === 'drivers') loadUsers('driver');
  else if (tab === 'customers') loadUsers('customer');
  else if (tab === 'transactions') loadTransactions();
}

document.querySelectorAll('.tab-btn').forEach(b => b.addEventListener('click', () => switchTab(b.dataset.tab)));
loadStats();
switchTab('vendors');
</script>
</body></html>
