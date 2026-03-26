<?php
require_once 'config.php';
startSession();
// Logged-in users go straight to their dashboard
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . dashboardFor($_SESSION['role'])); exit;
}
$user = null;
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AgroLink — Fresh Local Food Marketplace</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>body{font-family:'Inter',sans-serif;}</style>
</head>
<body class="bg-white min-h-screen">

<!-- Nav -->
<nav class="bg-white border-b border-gray-100 sticky top-0 z-50 shadow-sm">
  <div class="container mx-auto px-6 py-4 flex justify-between items-center">
    <span class="text-2xl font-extrabold text-orange-600">🧺 AgroLink</span>
    <div class="flex items-center gap-4">
      <a href="login.php" class="text-sm text-gray-600 hover:text-orange-600 font-medium">Sign In</a>
      <a href="register.php" class="bg-orange-500 hover:bg-orange-600 text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition-colors">Get Started</a>
    </div>
  </div>
</nav>

<!-- Hero -->
<section class="bg-gray-900 text-white py-28 px-6 text-center relative overflow-hidden">
  <div class="absolute inset-0 bg-gradient-to-br from-orange-900/60 to-green-900/40"></div>
  <div class="relative z-10 max-w-3xl mx-auto">
    <span class="inline-block bg-orange-500/20 text-orange-300 border border-orange-500/30 text-xs font-semibold px-4 py-1.5 rounded-full mb-6">Fresh. Fast. Local.</span>
    <h1 class="text-5xl font-extrabold leading-tight mb-6">The freshest local food,<br>
      <span class="text-transparent bg-clip-text bg-gradient-to-r from-orange-400 to-yellow-400">delivered to your door.</span>
    </h1>
    <p class="text-gray-300 text-lg mb-10">Connect directly with local vendors. Quality produce, artisanal goods, and daily essentials with fast delivery.</p>
    <div class="flex flex-col sm:flex-row gap-4 justify-center">
      <a href="register.php" class="bg-orange-500 hover:bg-orange-600 text-white font-semibold px-8 py-4 rounded-xl text-lg transition-colors">Start Shopping →</a>
      <a href="login.php" class="border border-white/20 hover:bg-white/10 text-white font-semibold px-8 py-4 rounded-xl text-lg transition-colors">Vendor Login</a>
    </div>
  </div>
</section>

<!-- Features -->
<section class="py-20 bg-gray-50">
  <div class="container mx-auto px-6">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-5xl mx-auto">
      <div class="bg-white rounded-2xl p-8 text-center shadow-sm border border-gray-100">
        <div class="w-16 h-16 bg-green-100 rounded-2xl flex items-center justify-center mx-auto mb-5 text-3xl">🌿</div>
        <h3 class="text-lg font-bold mb-2">Fresh Local Produce</h3>
        <p class="text-gray-500 text-sm">Sourced directly from local farmers ensuring highest quality.</p>
      </div>
      <div class="bg-white rounded-2xl p-8 text-center shadow-sm border border-gray-100">
        <div class="w-16 h-16 bg-blue-100 rounded-2xl flex items-center justify-center mx-auto mb-5 text-3xl">🚚</div>
        <h3 class="text-lg font-bold mb-2">Fast Delivery</h3>
        <p class="text-gray-500 text-sm">Dedicated drivers ensure your food arrives fresh and on time.</p>
      </div>
      <div class="bg-white rounded-2xl p-8 text-center shadow-sm border border-gray-100">
        <div class="w-16 h-16 bg-orange-100 rounded-2xl flex items-center justify-center mx-auto mb-5 text-3xl">🔒</div>
        <h3 class="text-lg font-bold mb-2">Pay on Delivery</h3>
        <p class="text-gray-500 text-sm">Pay only when your order arrives at your door. No risk.</p>
      </div>
    </div>
  </div>
</section>

<!-- Products -->
<section class="py-20">
  <div class="container mx-auto px-6">
    <h2 class="text-3xl font-extrabold text-gray-900 mb-2">Featured Products</h2>
    <p class="text-gray-500 mb-10">Discover what's fresh in the marketplace today.</p>
    <div id="products-grid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
      <!-- Loaded via JS -->
      <div class="bg-gray-100 rounded-2xl h-72 animate-pulse"></div>
      <div class="bg-gray-100 rounded-2xl h-72 animate-pulse"></div>
      <div class="bg-gray-100 rounded-2xl h-72 animate-pulse"></div>
      <div class="bg-gray-100 rounded-2xl h-72 animate-pulse"></div>
    </div>
  </div>
</section>

<!-- Footer -->
<footer class="bg-gray-900 text-gray-400 text-center py-8 text-sm">
  <div class="text-2xl font-extrabold text-white mb-2">🧺 AgroLink</div>
  Connecting local vendors with hungry customers.<br>
  <span class="text-xs">© <?= date('Y') ?> AgroLink. All rights reserved.</span>
</footer>

<script>
(async () => {
  try {
    const res  = await fetch('api/products.php');
    const prods = await res.json();
    const grid  = document.getElementById('products-grid');
    if (!Array.isArray(prods) || !prods.length) {
      grid.innerHTML = '<div class="col-span-4 text-center py-16 text-gray-400">No products yet. Check back soon!</div>';
      return;
    }
    grid.innerHTML = prods.slice(0,8).map(p => `
      <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden hover:shadow-md transition-shadow">
        <div class="h-44 bg-gray-100 relative overflow-hidden flex items-center justify-center">
          ${p.image ? `<img src="${p.image}" alt="${esc(p.product_name)}" class="w-full h-full object-cover">` : '<span class="text-4xl">🧺</span>'}
          <span class="absolute top-3 right-3 bg-white/90 text-xs font-semibold px-2 py-1 rounded-full">${esc(p.vendor_name)}</span>
        </div>
        <div class="p-4">
          <h3 class="font-bold text-gray-900 truncate">${esc(p.product_name)}</h3>
          <div class="flex items-center justify-between mt-3">
            <span class="text-orange-600 font-bold text-lg">${Number(p.price).toLocaleString()} FCFA</span>
            <span class="text-xs text-gray-400">${p.quantity} left</span>
          </div>
          <a href="register.php" class="block w-full text-center bg-green-500 hover:bg-green-600 text-white font-semibold py-2.5 rounded-xl mt-3 text-sm transition-colors">Order Now</a>
        </div>
      </div>`).join('');
  } catch(e) {
    document.getElementById('products-grid').innerHTML = '<div class="col-span-4 text-center text-gray-400">Could not load products.</div>';
  }
})();
function esc(s){ const d=document.createElement('div'); d.textContent=s; return d.innerHTML; }
</script>
</body></html>
